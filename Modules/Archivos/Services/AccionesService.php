<?php

namespace Modules\Archivos\Services;

use App\Support\Sql;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Archivos\Contratos\Archivos;
use Modules\Archivos\Entities\Carpeta;
use Modules\Archivos\Entities\Elemento;
use Modules\Archivos\Entities\Permiso;
use Spatie\Permission\Models\Role;

/**
 * Lo que el usuario hace en el explorador: subir, crear carpetas, renombrar, mover, borrar y compartir.
 * - Solo archivos personales: los de un módulo se cambian desde su módulo (en el explorador solo se ven y descargan).
 * - Editar (subir, renombrar, mover, borrar) pide nivel editar o administrar; compartir pide administrar.
 * - Borrar manda a la papelera (eliminado_at); lo que está dentro de una carpeta borrada también queda en la papelera.
 * Los permisos se validan aquí, en el servidor, en cada acción.
 */
class AccionesService
{
    private const PROHIBIDOS = '/[\x00-\x1F\\\\\/:*?"<>|]/u';

    public function __construct(private Archivos $archivos, private PermisosService $permisos, private ActividadService $actividad)
    {
    }

    // ---------- Subir y carpetas ----------

    /** Sube un archivo a la raíz del usuario o a una carpeta donde puede editar */
    public function subir(int $userId, UploadedFile $archivo, ?string $carpetaUuid): Elemento
    {
        $carpeta = $carpetaUuid ? $this->carpetaEditable($userId, $carpetaUuid) : null;

        $elemento = $this->archivos->subir($archivo, $userId, null, $carpeta);
        $this->actividad->registrar('subir', $userId, $elemento, detalle: 'En ' . $this->ubicacion($carpeta));

        return $elemento;
    }

    public function crearCarpeta(int $userId, string $nombre, ?string $padreUuid): Carpeta
    {
        $padre = $padreUuid ? $this->carpetaEditable($userId, $padreUuid) : null;
        $nombre = $this->validarNombre($nombre);
        $this->validarCarpetaLibre($nombre, $padre, $userId);

        $carpeta = DB::connection('ARCHIVOS')->transaction(function () use ($userId, $nombre, $padre) {
            $carpeta = Carpeta::create(['nombre' => $nombre, 'padre_id' => $padre?->id, 'dueno_id' => $userId]);
            $carpeta->update(['ruta' => ($padre?->ruta ?? '') . "{$carpeta->id}/"]);

            return $carpeta;
        });
        $this->actividad->registrar('crear_carpeta', $userId, $carpeta, detalle: 'En ' . $this->ubicacion($padre));

        return $carpeta;
    }

    // ---------- Renombrar, mover, borrar ----------

    public function renombrar(int $userId, string $tipo, string $uuid, string $nombre): void
    {
        $nombre = $this->validarNombre($nombre);

        if ($tipo === 'carpeta') {
            $carpeta = $this->carpetaEditable($userId, $uuid);
            if (mb_strtolower($carpeta->nombre) !== mb_strtolower($nombre)) {
                $this->validarCarpetaLibre($nombre, $carpeta->padre, $carpeta->dueno_id);
            }
            $antes = $carpeta->nombre;
            $carpeta->update(['nombre' => $nombre]);
            $this->actividad->registrar('renombrar', $userId, $carpeta, detalle: "Antes: {$antes}");

            return;
        }

        $elemento = $this->elementoEditable($userId, $uuid);
        if (mb_strtolower($elemento->nombre) !== mb_strtolower($nombre)) {
            $this->validarArchivoLibre($nombre, $elemento->carpeta, $elemento->dueno_id);
        }
        $antes = $elemento->nombre;
        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        $elemento->update(['nombre' => $nombre, 'extension' => preg_match('/^[a-z0-9]{1,10}$/', $extension) ? $extension : $elemento->extension]);
        $this->actividad->registrar('renombrar', $userId, $elemento, detalle: "Antes: {$antes}");
    }

    /**
     * Mueve carpetas y archivos a otra carpeta (o a la raíz del usuario, solo lo que es suyo).
     *
     * @param  array<int, array{tipo: string, uuid: string}>  $items
     */
    public function mover(int $userId, array $items, ?string $destinoUuid): void
    {
        $destino = $destinoUuid ? $this->carpetaEditable($userId, $destinoUuid) : null;

        $movidos = DB::connection('ARCHIVOS')->transaction(function () use ($userId, $items, $destino) {
            return collect($items)->map(fn ($item) => $item['tipo'] === 'carpeta'
                ? $this->moverCarpeta($userId, $this->carpetaEditable($userId, $item['uuid']), $destino)
                : $this->moverArchivo($userId, $this->elementoEditable($userId, $item['uuid']), $destino))->filter();
        });

        $detalle = 'A ' . $this->ubicacion($destino);
        $movidos->each(fn ($registro) => $this->actividad->registrar('mover', $userId, $registro, detalle: $detalle));
    }

    /**
     * Manda a la papelera. Una carpeta se marca sola: lo de adentro queda en la papelera con ella.
     *
     * @param  array<int, array{tipo: string, uuid: string}>  $items
     */
    public function borrar(int $userId, array $items): void
    {
        $borrados = DB::connection('ARCHIVOS')->transaction(function () use ($userId, $items) {
            return collect($items)->map(function ($item) use ($userId) {
                $registro = $item['tipo'] === 'carpeta' ? $this->carpetaEditable($userId, $item['uuid']) : $this->elementoEditable($userId, $item['uuid']);
                $registro->update(['eliminado_at' => now(), 'eliminado_por' => $userId]);

                return $registro;
            });
        });

        $borrados->each(fn ($registro) => $this->actividad->registrar('borrar', $userId, $registro));
    }

    /**
     * Saca de la papelera (solo el dueño). Vuelve a su carpeta; si esa carpeta ya no está (o también está en la
     * papelera), a la raíz. Si ya hay algo con el mismo nombre, se renombra: "Contrato (2).pdf".
     *
     * @param  array<int, array{tipo: string, uuid: string}>  $items
     */
    /**
     * Vacía la papelera del usuario: lo suyo que está ahí se borra para siempre (no se puede deshacer).
     * Se anota en la actividad antes de borrar, mientras todavía se sabe qué era. Va como acción "borrar" con su
     * detalle: la tabla actividad solo acepta las acciones de su CHECK (ck_actividad_accion).
     *
     * @return array{carpetas: int, archivos: int}
     */
    public function vaciarPapelera(int $userId): array
    {
        Carpeta::whereNotNull('eliminado_at')->where('dueno_id', $userId)->get()
            ->concat(Elemento::whereNotNull('eliminado_at')->whereNull('modulo')->where('dueno_id', $userId)->get())
            ->each(fn ($registro) => $this->actividad->registrar('borrar', $userId, $registro, detalle: 'Borró para siempre (vació la papelera)'));

        return app(LimpiezaService::class)->vaciarPapelera($userId);
    }

    public function restaurar(int $userId, array $items): void
    {
        $restaurados = DB::connection('ARCHIVOS')->transaction(function () use ($userId, $items) {
            return collect($items)->map(function ($item) use ($userId) {
                abort_unless(Str::isUuid($item['uuid']), 404);
                $registro = ($item['tipo'] === 'carpeta' ? Carpeta::query() : Elemento::query()->whereNull('modulo'))
                    ->where('uuid', $item['uuid'])->whereNotNull('eliminado_at')->where('dueno_id', $userId)->firstOrFail();

                return $item['tipo'] === 'carpeta' ? $this->restaurarCarpeta($registro) : $this->restaurarArchivo($registro);
            });
        });

        $restaurados->each(fn ($par) => $this->actividad->registrar('restaurar', $userId, $par[0], detalle: 'A ' . $this->ubicacion($par[1])));
    }

    // ---------- Versiones ----------

    /** Versiones de un archivo que el usuario puede ver, de la actual a la más vieja */
    public function versiones(int $userId, string $uuid): array
    {
        $elemento = $this->elementoVisible($userId, $uuid);
        $versiones = $this->archivos->versiones($elemento);
        $nombres = User::whereIn('id', collect($versiones)->pluck('subido_por')->unique())->pluck('name', 'id');
        $editable = $this->permisos->puedeEditar($userId, $elemento);

        return [
            'editable' => $editable,
            'maximo' => config('archivos.versiones'),
            'versiones' => collect($versiones)->map(fn ($v) => [
                ...collect($v)->except('archivo_id')->all(),
                'subido_por' => $nombres[$v['subido_por']] ?? 'Usuario',
                'url_descargar' => $v['actual'] ? route('archivos.descargar', $elemento->uuid) : route('archivos.versiones.descargar', [$elemento->uuid, $v['numero']]),
            ])->all(),
        ];
    }

    public function subirVersion(int $userId, string $uuid, UploadedFile $archivo): Elemento
    {
        return $this->archivos->nuevaVersion($this->elementoEditable($userId, $uuid), $archivo, $userId);
    }

    public function restaurarVersion(int $userId, string $uuid, int $numero): Elemento
    {
        return $this->archivos->restaurarVersion($this->elementoEditable($userId, $uuid), $numero, $userId);
    }

    public function descargarVersion(int $userId, string $uuid, int $numero)
    {
        $elemento = $this->elementoVisible($userId, $uuid);
        $this->actividad->registrar('descargar', $userId, $elemento, detalle: "Versión {$numero}");

        return $this->archivos->servirVersion($elemento, $numero);
    }

    // ---------- Compartir ----------

    /** Con quién está compartido (solo quien puede compartir lo ve) */
    public function compartidoCon(int $userId, string $tipo, string $uuid): array
    {
        $registro = $this->paraCompartir($userId, $tipo, $uuid);
        $permisos = Permiso::vigentes()->where($tipo === 'carpeta' ? 'carpeta_id' : 'elemento_id', $registro->id)->orderBy('id')->get();

        $usuarios = User::whereIn('id', $permisos->pluck('usuario_id')->filter())->pluck('name', 'id');
        $roles = Role::whereIn('id', $permisos->pluck('rol_id')->filter())->pluck('name', 'id');

        return $permisos->map(fn (Permiso $p) => [
            'id' => $p->id,
            'quien' => $p->usuario_id ? 'usuario' : 'rol',
            'quien_id' => $p->usuario_id ?? $p->rol_id,
            'nombre' => $p->usuario_id ? ($usuarios[$p->usuario_id] ?? 'Usuario') : ($roles[$p->rol_id] ?? 'Rol'),
            'nivel' => $p->nivel,
            'vence' => $p->vence_at?->toDateString(),
        ])->all();
    }

    /** Comparte (o cambia el nivel / vencimiento de lo ya compartido) con un usuario o un rol */
    public function compartir(int $userId, string $tipo, string $uuid, string $quien, int $quienId, string $nivel, ?string $vence): void
    {
        $registro = $this->paraCompartir($userId, $tipo, $uuid);

        if ($quien === 'usuario' && ! User::whereKey($quienId)->where('activo', 1)->exists()) {
            throw ValidationException::withMessages(['quien_id' => 'El usuario no existe o está dado de baja.']);
        }
        if ($quien === 'usuario' && $quienId === $registro->dueno_id) {
            throw ValidationException::withMessages(['quien_id' => 'Es el dueño: ya tiene acceso.']);
        }
        if ($quien === 'rol' && ! Role::whereKey($quienId)->exists()) {
            throw ValidationException::withMessages(['quien_id' => 'El rol no existe.']);
        }

        $datos = [$tipo === 'carpeta' ? 'carpeta_id' : 'elemento_id' => $registro->id, $quien === 'usuario' ? 'usuario_id' : 'rol_id' => $quienId];

        DB::connection('ARCHIVOS')->transaction(function () use ($datos, $userId, $nivel, $vence) {
            // Un solo permiso vigente por persona o rol: el anterior se revoca
            Permiso::whereNull('revocado_at')->where($datos)->update(['revocado_at' => now(), 'revocado_por' => $userId]);
            Permiso::create([...$datos, 'nivel' => $nivel, 'otorgado_por' => $userId, 'vence_at' => $vence ? now()->parse($vence)->endOfDay() : null]);
        });

        $this->actividad->registrar('compartir', $userId, $registro,
            detalle: 'Con ' . $this->nombreDe($quien, $quienId) . " ({$nivel}" . ($vence ? ", hasta el {$vence}" : '') . ')');
    }

    public function dejarDeCompartir(int $userId, int $permisoId): void
    {
        $permiso = Permiso::whereNull('revocado_at')->findOrFail($permisoId);
        $registro = $permiso->carpeta ?? $permiso->elemento;
        $this->paraCompartir($userId, $permiso->carpeta_id ? 'carpeta' : 'archivo', $registro->uuid);

        $permiso->update(['revocado_at' => now(), 'revocado_por' => $userId]);
        $this->actividad->registrar('dejar_compartir', $userId, $registro,
            detalle: 'Con ' . $this->nombreDe($permiso->usuario_id ? 'usuario' : 'rol', $permiso->usuario_id ?? $permiso->rol_id));
    }

    /** Personas y roles para compartir, por nombre */
    public function candidatos(string $texto): array
    {
        $like = '%' . Sql::escaparLike(trim($texto)) . '%';

        return [
            'usuarios' => User::where('activo', 1)->where('name', 'like', $like)->orderBy('name')->limit(15)->get(['id', 'name', 'email'])
                ->map(fn ($u) => ['id' => $u->id, 'nombre' => $u->name, 'detalle' => $u->email])->all(),
            'roles' => Role::where('name', 'like', $like)->orderBy('name')->limit(10)->get(['id', 'name'])
                ->map(fn ($r) => ['id' => $r->id, 'nombre' => $r->name])->all(),
        ];
    }

    // ---------- Internos ----------

    /** Devuelve la carpeta si se movió (null si ya estaba ahí) */
    private function moverCarpeta(int $userId, Carpeta $carpeta, ?Carpeta $destino): ?Carpeta
    {
        if (! $destino && $carpeta->dueno_id !== $userId) {
            throw ValidationException::withMessages(['destino' => "A tu raíz solo puedes mover lo que es tuyo («{$carpeta->nombre}» no lo es)."]);
        }
        if ($destino && str_starts_with($destino->ruta, $carpeta->ruta)) {
            throw ValidationException::withMessages(['destino' => "No se puede mover «{$carpeta->nombre}» dentro de sí misma."]);
        }
        if ($carpeta->padre_id === $destino?->id) {
            return null;
        }
        $this->validarCarpetaLibre($carpeta->nombre, $destino, $carpeta->dueno_id);
        $this->cambiarPadre($carpeta, $destino);

        return $carpeta;
    }

    /** La carpeta y todo lo de adentro cambian de ruta: '1/5/' → '7/5/' */
    private function cambiarPadre(Carpeta $carpeta, ?Carpeta $destino): void
    {
        $anterior = $carpeta->ruta;
        $nueva = ($destino?->ruta ?? '') . "{$carpeta->id}/";
        // La ruta solo lleva ids y "/", así que no hay comodines que escapar en el LIKE (sirve en SQL Server y MySQL)
        DB::connection('ARCHIVOS')->update(
            'UPDATE carpetas SET ruta = CONCAT(?, SUBSTRING(ruta, ?, 900)) WHERE ruta LIKE ?',
            [$nueva, strlen($anterior) + 1, $anterior . '%']
        );
        $carpeta->update(['padre_id' => $destino?->id, 'ruta' => $nueva]);
    }

    /** Devuelve el archivo si se movió (null si ya estaba ahí) */
    private function moverArchivo(int $userId, Elemento $elemento, ?Carpeta $destino): ?Elemento
    {
        if (! $destino && $elemento->dueno_id !== $userId) {
            throw ValidationException::withMessages(['destino' => "A tu raíz solo puedes mover lo que es tuyo («{$elemento->nombre}» no lo es)."]);
        }
        if ($elemento->carpeta_id === $destino?->id) {
            return null;
        }
        $this->validarArchivoLibre($elemento->nombre, $destino, $elemento->dueno_id);
        $elemento->update(['carpeta_id' => $destino?->id]);

        return $elemento;
    }

    /** @return array{0: Carpeta, 1: ?Carpeta} la carpeta restaurada y dónde quedó */
    private function restaurarCarpeta(Carpeta $carpeta): array
    {
        $padre = $carpeta->padre_id ? Carpeta::find($carpeta->padre_id) : null;
        if ($padre && $this->enPapelera($padre)) {
            $padre = null;
        }

        $carpeta->update([
            'eliminado_at' => null,
            'eliminado_por' => null,
            'nombre' => $this->nombreLibre($carpeta->nombre, fn ($n) => $this->carpetaOcupada($n, $padre, $carpeta->dueno_id, $carpeta->id)),
        ]);
        if ($carpeta->padre_id !== $padre?->id) {
            $this->cambiarPadre($carpeta, $padre);
        }

        return [$carpeta, $padre];
    }

    /** @return array{0: Elemento, 1: ?Carpeta} el archivo restaurado y dónde quedó */
    private function restaurarArchivo(Elemento $elemento): array
    {
        $carpeta = $elemento->carpeta_id ? Carpeta::find($elemento->carpeta_id) : null;
        if ($carpeta && $this->enPapelera($carpeta)) {
            $carpeta = null;
        }

        $elemento->update([
            'eliminado_at' => null,
            'eliminado_por' => null,
            'carpeta_id' => $carpeta?->id,
            'nombre' => $this->nombreLibre($elemento->nombre, fn ($n) => $this->archivoOcupado($n, $carpeta, $elemento->dueno_id, $elemento->id)),
        ]);

        return [$elemento, $carpeta];
    }

    /** La carpeta o una que la contiene está en la papelera */
    private function enPapelera(Carpeta $carpeta): bool
    {
        return Carpeta::whereIn('id', $carpeta->idsRuta())->whereNotNull('eliminado_at')->exists();
    }

    /** "Contrato.pdf" → "Contrato (2).pdf" mientras $ocupado diga que ya existe */
    private function nombreLibre(string $nombre, callable $ocupado): string
    {
        $extension = pathinfo($nombre, PATHINFO_EXTENSION);
        $base = $extension === '' ? $nombre : mb_substr($nombre, 0, -mb_strlen($extension) - 1);
        $candidato = $nombre;
        for ($i = 2; $ocupado($candidato); $i++) {
            $candidato = "{$base} ({$i})" . ($extension === '' ? '' : ".{$extension}");
        }

        return $candidato;
    }

    /** "Mis archivos" o el camino de la carpeta, para el registro de actividad */
    private function ubicacion(?Carpeta $carpeta): string
    {
        if (! $carpeta) {
            return 'Mis archivos';
        }
        $ids = $carpeta->idsRuta();
        $nombres = Carpeta::whereIn('id', $ids)->pluck('nombre', 'id');

        return collect($ids)->map(fn ($id) => $nombres[$id] ?? '?')->implode(' / ');
    }

    private function nombreDe(string $quien, int $id): string
    {
        return ($quien === 'usuario' ? User::whereKey($id)->value('name') : Role::whereKey($id)->value('name')) ?? "#{$id}";
    }

    private function carpetaEditable(int $userId, string $uuid): Carpeta
    {
        abort_unless(Str::isUuid($uuid), 404);
        $carpeta = Carpeta::vigentes()->where('uuid', $uuid)->firstOrFail();
        $nivel = $this->permisos->nivelCarpeta($userId, $carpeta);
        abort_unless($nivel, 404);
        abort_unless(in_array($nivel, ['editar', 'administrar'], true), 403, 'Solo puedes ver esta carpeta.');

        return $carpeta;
    }

    private function elementoVisible(int $userId, string $uuid): Elemento
    {
        abort_unless(Str::isUuid($uuid), 404);
        $elemento = Elemento::with('archivo')->vigentes()->where('uuid', $uuid)->firstOrFail();
        abort_unless($this->permisos->puedeVer($userId, $elemento), 404);

        return $elemento;
    }

    private function elementoEditable(int $userId, string $uuid): Elemento
    {
        abort_unless(Str::isUuid($uuid), 404);
        $elemento = Elemento::vigentes()->where('uuid', $uuid)->firstOrFail();
        abort_unless($this->permisos->puedeVer($userId, $elemento), 404);
        abort_unless($elemento->esPersonal(), 403, 'Este archivo es de un módulo: se cambia desde ese módulo.');
        abort_unless($this->permisos->puedeEditar($userId, $elemento), 403, 'Solo puedes ver este archivo.');

        return $elemento;
    }

    /** Compartir pide administrar (el dueño, o a quien le compartieron con ese nivel). Solo personales. */
    private function paraCompartir(int $userId, string $tipo, string $uuid): Carpeta|Elemento
    {
        abort_unless(Str::isUuid($uuid), 404);

        if ($tipo === 'carpeta') {
            $registro = Carpeta::vigentes()->where('uuid', $uuid)->firstOrFail();
            $nivel = $this->permisos->nivelCarpeta($userId, $registro);
        } else {
            $registro = Elemento::vigentes()->where('uuid', $uuid)->firstOrFail();
            $nivel = $this->permisos->nivel($userId, $registro);
            abort_unless(! $nivel || $registro->esPersonal(), 403, 'Este archivo es de un módulo: se comparte desde ese módulo.');
        }
        abort_unless($nivel, 404);
        abort_unless($nivel === 'administrar', 403, 'Solo el dueño puede compartir.');

        return $registro;
    }

    private function validarNombre(string $nombre): string
    {
        $nombre = trim($nombre);
        if ($nombre === '' || $nombre === '.' || $nombre === '..') {
            throw ValidationException::withMessages(['nombre' => 'Escribe un nombre.']);
        }
        if (preg_match(self::PROHIBIDOS, $nombre)) {
            throw ValidationException::withMessages(['nombre' => 'El nombre no puede llevar \\ / : * ? " < > |']);
        }
        if (mb_strlen($nombre) > 200) {
            throw ValidationException::withMessages(['nombre' => 'El nombre es demasiado largo (máximo 200 caracteres).']);
        }

        return $nombre;
    }

    private function validarCarpetaLibre(string $nombre, ?Carpeta $padre, int $duenoId): void
    {
        if ($this->carpetaOcupada($nombre, $padre, $duenoId)) {
            throw ValidationException::withMessages(['nombre' => "Ya hay una carpeta «{$nombre}» ahí."]);
        }
    }

    private function validarArchivoLibre(string $nombre, ?Carpeta $carpeta, int $duenoId): void
    {
        if ($this->archivoOcupado($nombre, $carpeta, $duenoId)) {
            throw ValidationException::withMessages(['nombre' => "Ya hay un archivo «{$nombre}» ahí."]);
        }
    }

    /** Ya hay una carpeta con ese nombre en $padre (o en la raíz del dueño), sin contar a $excepto */
    private function carpetaOcupada(string $nombre, ?Carpeta $padre, int $duenoId, ?int $excepto = null): bool
    {
        return Carpeta::vigentes()->where('nombre', $nombre)
            ->when($padre, fn ($q) => $q->where('padre_id', $padre->id), fn ($q) => $q->whereNull('padre_id')->where('dueno_id', $duenoId))
            ->when($excepto, fn ($q) => $q->where('id', '<>', $excepto))
            ->exists();
    }

    private function archivoOcupado(string $nombre, ?Carpeta $carpeta, int $duenoId, ?int $excepto = null): bool
    {
        return Elemento::vigentes()->whereNull('modulo')->where('nombre', $nombre)
            ->when($carpeta, fn ($q) => $q->where('carpeta_id', $carpeta->id), fn ($q) => $q->whereNull('carpeta_id')->where('dueno_id', $duenoId))
            ->when($excepto, fn ($q) => $q->where('id', '<>', $excepto))
            ->exists();
    }
}
