<?php

namespace Modules\Notas\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Notas\Entities\Acceso;
use Modules\Notas\Entities\Carpeta;
use Modules\Notas\Entities\Nota;

/**
 * Todo lo que se hace con las notas. Los permisos se validan aquí, en el servidor: el dueño hace todo, "editar"
 * cambia título, texto y color, y "ver" solo lee. Fijar, archivar, ordenar y acomodar en carpetas son del tablero de
 * cada quien.
 *
 * Además del acceso directo (accesos), una nota se ve por CARPETA COMPARTIDA: si su dueño la acomodó en una carpeta
 * que me compartieron. Ese acceso es "heredado" (un Acceso que no está en la base): nivel = el menor entre el de la
 * carpeta y el del dueño de la carpeta sobre la nota; no se fija ni se archiva, y solo se ve dentro de la carpeta.
 */
class NotasService
{
    public function __construct(private CarpetasService $carpetas) {}

    /**
     * Notas del tablero: 'activas' o 'archivadas', opcionalmente filtradas por texto, por pantalla (nombre de ruta) o
     * por carpeta (solo las acomodadas directo en ella; si es compartida conmigo, las que acomodó su dueño).
     */
    public function listar(int $yo, string $vista, ?string $texto = null, ?string $ruta = null, ?int $carpetaId = null): array
    {
        $carpeta = $carpetaId ? $this->carpetas->verificar($yo, $carpetaId) : null;
        $ajena = $carpeta && $carpeta->nivel !== 'dueno';

        $accesos = Acceso::with('nota')
            ->where('usuario_id', $ajena ? $carpeta->dueno_id : $yo)
            ->where('archivada', ! $ajena && $vista === 'archivadas')
            ->when($carpeta, fn ($q) => $q->where('carpeta_id', $carpeta->id))
            ->whereHas('nota', function ($q) use ($texto, $ruta) {
                $q->whereNull('eliminado_at');
                if ($ruta) {
                    $q->where('ruta', $ruta);
                }
                if ($texto = trim((string) $texto)) {
                    $like = '%'.str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $texto).'%';
                    $q->where(fn ($w) => $w->where('titulo', 'like', $like)->orWhere('contenido', 'like', $like)->orWhere('lista', 'like', $like));
                }
            })
            ->orderByDesc('fijada')->orderBy('orden')->orderByDesc('id')
            ->get();

        if ($ajena) {
            $accesos = $accesos->map(fn (Acceso $a) => $this->heredado($yo, $a, $carpeta->nivel));
        }

        $ids = $accesos->pluck('nota_id')->all();
        // Con quién más está cada nota (para el ícono de compartida y el nombre del dueño)
        $otros = $ids ? Acceso::whereIn('nota_id', $ids)->where('usuario_id', '<>', $yo)->get(['nota_id', 'usuario_id', 'nivel'])->groupBy('nota_id') : collect();
        $nombres = $this->nombres($otros->flatten()->pluck('usuario_id')->merge($accesos->pluck('nota.actualizado_por'))->filter()->unique()->all());
        $carpetas = $this->carpetas->resumen($accesos->pluck('carpeta_id')->all());

        return $accesos->map(fn (Acceso $a) => $this->formato($a, $otros->get($a->nota_id, collect()), $nombres, $carpetas))->values()->all();
    }

    /** Cuántas notas (activas, propias o compartidas) tiene una pantalla: el globito del botón de notas */
    public function contar(int $yo, string $ruta): int
    {
        return Acceso::where('usuario_id', $yo)->where('archivada', false)
            ->whereHas('nota', fn ($q) => $q->whereNull('eliminado_at')->where('ruta', $ruta))
            ->count();
    }

    /**
     * Liga la nota a una pantalla ($pantalla de Pantallas::resolver) o la desliga (null). No cuenta como edición del
     * contenido: no cambia la versión, así no choca con quien tenga la nota abierta.
     */
    public function cambiarPantalla(int $yo, int $notaId, ?array $pantalla): array
    {
        $nota = $this->editable($yo, $notaId)->nota;
        $nota->forceFill(['ruta' => $pantalla['ruta'] ?? null, 'url' => $pantalla['url'] ?? null, 'etiqueta' => $pantalla['etiqueta'] ?? null]);
        $nota->timestamps = false;
        $nota->save();

        return $this->uno($yo, $notaId);
    }

    /**
     * Nota nueva. En una carpeta mía queda acomodada ahí; en una carpeta compartida conmigo (con "editar") queda a
     * nombre del dueño de la carpeta, acomodada ahí, y yo la veo por la carpeta (creado_por dice que la hice yo).
     */
    public function crear(int $yo, array $datos, ?array $pantalla = null, ?int $carpetaId = null): array
    {
        $carpeta = $carpetaId ? $this->carpetas->verificar($yo, $carpetaId, 'editar') : null;
        $duenoId = $carpeta?->dueno_id ?? $yo;

        $notaId = DB::connection('NOTAS')->transaction(function () use ($yo, $datos, $pantalla, $carpeta, $duenoId) {
            $nota = Nota::create([
                'ruta' => $pantalla['ruta'] ?? null,
                'url' => $pantalla['url'] ?? null,
                'etiqueta' => $pantalla['etiqueta'] ?? null,
                'titulo' => $datos['titulo'] ?? null,
                'contenido' => $datos['contenido'] ?? null,
                'color' => $datos['color'] ?? array_key_first(config('notas.colores')),
                'hoja' => $datos['hoja'] ?? array_key_first(config('notas.hojas')),
                'lista' => $this->limpiarLista($datos['lista'] ?? []),
                'creado_por' => $yo,
                'actualizado_por' => $yo,
            ]);
            // Las nuevas van al principio (después de las fijadas)
            $orden = (int) Acceso::where('usuario_id', $duenoId)->min('orden') - 1;
            $nota->accesos()->create([
                'usuario_id' => $duenoId, 'nivel' => Acceso::DUENO, 'orden' => $orden, 'fijada' => false, 'archivada' => false,
                'carpeta_id' => $carpeta?->id,
            ]);

            return $nota->id;
        });

        return $this->uno($yo, $notaId);
    }

    /**
     * Cambia título, texto o color. Si $version no coincide con la última edición, alguien más la cambió: no se
     * guarda y se devuelve ['conflicto' => true, 'nota' => la versión actual].
     */
    public function actualizar(int $yo, int $notaId, array $datos, ?string $version): array
    {
        $nota = $this->editable($yo, $notaId)->nota;
        if ($version && $version !== $nota->version()) {
            return ['conflicto' => true, 'nota' => $this->uno($yo, $notaId)];
        }

        $nota->fill(array_intersect_key($datos, array_flip(['titulo', 'contenido', 'color', 'hoja'])));
        if (array_key_exists('lista', $datos)) {
            $nota->lista = $this->limpiarLista($datos['lista'] ?? []);
        }
        $nota->actualizado_por = $yo;
        $nota->save();

        return ['conflicto' => false, 'nota' => $this->uno($yo, $notaId)];
    }

    /**
     * Palomear / despalomear un elemento del checklist desde la tarjeta. No pide versión: cambia solo ese elemento
     * sobre lo que haya en la base (con bloqueo), así no choca con lo que otro esté editando en el texto.
     */
    public function marcar(int $yo, int $notaId, string $elemento, bool $hecho): array
    {
        $this->editable($yo, $notaId);

        DB::connection('NOTAS')->transaction(function () use ($yo, $notaId, $elemento, $hecho) {
            $nota = Nota::lockForUpdate()->findOrFail($notaId);
            $lista = $nota->lista;
            $i = collect($lista)->search(fn ($e) => ($e['id'] ?? null) === $elemento);
            abort_if($i === false, 404, 'Ese elemento ya no está en la lista.');
            $lista[$i]['hecho'] = $hecho;
            $nota->lista = $lista;
            $nota->actualizado_por = $yo;
            $nota->save();
        });

        return $this->uno($yo, $notaId);
    }

    /** Fijar / archivar en mi tablero */
    public function preferencias(int $yo, int $notaId, array $datos): array
    {
        $acceso = $this->acceso($yo, $notaId);
        if (! $acceso->exists) {
            throw ValidationException::withMessages(['nota' => 'Las notas de una carpeta compartida contigo no se fijan ni se archivan.']);
        }
        $acceso->fill(array_intersect_key($datos, array_flip(['fijada', 'archivada'])));
        // Al archivar se desfija
        if ($acceso->archivada) {
            $acceso->fijada = false;
        }
        $acceso->save();

        return $this->uno($yo, $notaId);
    }

    /**
     * Mover a otra carpeta (null = sin carpeta).
     *  - Nota de mi tablero: solo a mis carpetas.
     *  - Nota que veo por una carpeta compartida (con "editar"): solo dentro de las carpetas de ese mismo dueño a las
     *    que tengo acceso de edición; se cambia donde la acomodó el dueño.
     */
    public function mover(int $yo, int $notaId, ?int $carpetaId): array
    {
        $acceso = $this->acceso($yo, $notaId);
        $destino = $carpetaId ? $this->carpetas->verificar($yo, $carpetaId, $acceso->exists ? 'dueno' : 'editar') : null;

        if ($acceso->exists) {
            $acceso->carpeta_id = $destino?->id;
            $acceso->save();
        } else {
            $ubicacion = $acceso->getRelation('ubicacion');
            if (! $acceso->puedeEditar() || ! $destino || $destino->dueno_id !== $ubicacion->usuario_id) {
                throw ValidationException::withMessages(['carpeta' => 'Esta nota solo se puede mover dentro de la carpeta compartida.']);
            }
            $ubicacion->carpeta_id = $destino->id;
            $ubicacion->save();
        }

        return $this->uno($yo, $notaId);
    }

    /** Nuevo orden de mi tablero: ids de nota de la primera a la última */
    public function ordenar(int $yo, array $ids): void
    {
        DB::connection('NOTAS')->transaction(function () use ($yo, $ids) {
            foreach (array_values($ids) as $i => $id) {
                Acceso::where('usuario_id', $yo)->where('nota_id', (int) $id)->update(['orden' => $i]);
            }
        });
    }

    /**
     * El dueño la borra para todos; los demás solo la quitan de su tablero. En una carpeta compartida, quien tiene
     * "editar" puede borrar las notas que él creó ahí; las demás, solo el dueño.
     */
    public function borrar(int $yo, int $notaId): void
    {
        $acceso = $this->acceso($yo, $notaId);
        if ($acceso->nivel === Acceso::DUENO) {
            $acceso->nota->update(['eliminado_at' => now()]);
        } elseif ($acceso->exists) {
            $acceso->delete();
        } elseif ($acceso->puedeEditar() && $acceso->nota->creado_por === $yo) {
            $acceso->nota->update(['eliminado_at' => now()]);
        } else {
            throw ValidationException::withMessages(['nota' => 'En una carpeta compartida solo puedes borrar las notas que tú creaste.']);
        }
    }

    /** Con quién está compartida (cualquiera con acceso lo puede ver) */
    public function compartidaCon(int $yo, int $notaId): array
    {
        $this->acceso($yo, $notaId);
        $accesos = Acceso::where('nota_id', $notaId)->orderByRaw("CASE nivel WHEN 'dueno' THEN 0 ELSE 1 END")->orderBy('id')->get();
        $usuarios = User::whereIn('id', $accesos->pluck('usuario_id'))->get(['id', 'name', 'email'])->keyBy('id');

        return $accesos->map(fn (Acceso $a) => [
            'usuario_id' => $a->usuario_id,
            'nombre' => $usuarios[$a->usuario_id]->name ?? 'Usuario '.$a->usuario_id,
            'detalle' => $usuarios[$a->usuario_id]->email ?? '',
            'nivel' => $a->nivel,
            'yo' => $a->usuario_id === $yo,
        ])->all();
    }

    /** Compartir con un usuario, o cambiarle el nivel. Solo el dueño. */
    public function compartir(int $yo, int $notaId, int $usuarioId, string $nivel): array
    {
        $this->soloDueno($yo, $notaId);
        if ($usuarioId === $yo) {
            throw ValidationException::withMessages(['usuario_id' => 'La nota ya es tuya.']);
        }
        $usuario = User::where('activo', 1)->find($usuarioId);
        if (! $usuario) {
            throw ValidationException::withMessages(['usuario_id' => 'El usuario no existe o está dado de baja.']);
        }
        if (! $usuario->can('notas.index')) {
            throw ValidationException::withMessages(['usuario_id' => "{$usuario->name} no tiene acceso a MTISS Notas: pide a Sistemas que le asignen el rol «Notas»."]);
        }

        $acceso = Acceso::firstOrNew(['nota_id' => $notaId, 'usuario_id' => $usuarioId]);
        if (! $acceso->exists) {
            $acceso->orden = (int) Acceso::where('usuario_id', $usuarioId)->min('orden') - 1;
            $acceso->otorgado_por = $yo;
            $acceso->fijada = false;
            $acceso->archivada = false;
        }
        $acceso->nivel = $nivel;
        $acceso->save();

        return $this->compartidaCon($yo, $notaId);
    }

    public function dejarDeCompartir(int $yo, int $notaId, int $usuarioId): array
    {
        $this->soloDueno($yo, $notaId);
        Acceso::where('nota_id', $notaId)->where('usuario_id', $usuarioId)->where('nivel', '<>', Acceso::DUENO)->delete();

        return $this->compartidaCon($yo, $notaId);
    }

    /** Usuarios activos que pueden usar MTISS Notas (permiso directo o por rol), con los que se puede compartir */
    public function candidatos(int $yo, string $texto): array
    {
        $like = '%'.str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], trim($texto)).'%';

        return User::permission('notas.index')->where('activo', 1)->where('id', '<>', $yo)
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like))
            ->orderBy('name')->limit(15)->get(['id', 'name', 'email'])
            ->map(fn ($u) => ['id' => $u->id, 'nombre' => $u->name, 'detalle' => $u->email])->all();
    }

    // ---------- Internos ----------

    private function uno(int $yo, int $notaId): array
    {
        $acceso = $this->acceso($yo, $notaId);
        $otros = Acceso::where('nota_id', $notaId)->where('usuario_id', '<>', $yo)->get(['nota_id', 'usuario_id', 'nivel']);

        return $this->formato($acceso, $otros, $this->nombres($otros->pluck('usuario_id')->push($acceso->nota->actualizado_por)->filter()->all()),
            $this->carpetas->resumen([$acceso->carpeta_id]));
    }

    /**
     * Mi acceso a una nota que no esté borrada: el directo o, si no tengo, el heredado por una carpeta compartida
     * conmigo (el de mayor nivel). 404 si no tengo ninguno.
     */
    private function acceso(int $yo, int $notaId): Acceso
    {
        $acceso = Acceso::with('nota')->where('usuario_id', $yo)->where('nota_id', $notaId)->first();

        if (! $acceso) {
            // Donde cada dueño de carpeta la acomodó; me sirve si esa carpeta está compartida conmigo
            $ubicaciones = Acceso::with('nota')->where('nota_id', $notaId)->whereNotNull('carpeta_id')->get();
            $carpetas = Carpeta::whereIn('id', $ubicaciones->pluck('carpeta_id'))->get()->keyBy('id');
            foreach ($ubicaciones as $u) {
                $carpeta = $carpetas[$u->carpeta_id] ?? null;
                $nivel = $carpeta && $carpeta->dueno_id === $u->usuario_id ? $this->carpetas->nivel($yo, $carpeta) : null;
                if ($nivel && $nivel !== 'dueno') {
                    $candidato = $this->heredado($yo, $u, $nivel);
                    if (! $acceso || ($acceso->nivel === Acceso::VER && $candidato->nivel !== Acceso::VER)) {
                        $acceso = $candidato;
                    }
                }
            }
        }
        abort_if(! $acceso || $acceso->nota->eliminado_at, 404, 'La nota ya no existe o ya no está compartida contigo.');

        return $acceso;
    }

    /** Acceso heredado (no se guarda) a la nota que $ubicacion acomodó en una carpeta compartida conmigo */
    private function heredado(int $yo, Acceso $ubicacion, string $nivelCarpeta): Acceso
    {
        $nivelDueno = $ubicacion->nivel === Acceso::VER ? 'ver' : 'editar';
        $acceso = new Acceso([
            'nota_id' => $ubicacion->nota_id,
            'usuario_id' => $yo,
            'nivel' => CarpetasService::menor($nivelCarpeta, $nivelDueno),
            'fijada' => false,
            'archivada' => false,
            'carpeta_id' => $ubicacion->carpeta_id,
        ]);
        $acceso->setRelation('nota', $ubicacion->nota);
        $acceso->setRelation('ubicacion', $ubicacion);

        return $acceso;
    }

    private function editable(int $yo, int $notaId): Acceso
    {
        $acceso = $this->acceso($yo, $notaId);
        if (! $acceso->puedeEditar()) {
            throw ValidationException::withMessages(['nota' => 'Esta nota es de solo lectura para ti.']);
        }

        return $acceso;
    }

    private function soloDueno(int $yo, int $notaId): void
    {
        if ($this->acceso($yo, $notaId)->nivel !== Acceso::DUENO) {
            throw ValidationException::withMessages(['nota' => 'Solo quien creó la nota puede compartirla.']);
        }
    }

    /** Solo id, texto y hecho de cada elemento; los ids se respetan (los genera el navegador) o se crean si faltan */
    private function limpiarLista(?array $lista): array
    {
        return collect($lista ?? [])->map(fn ($e) => [
            'id' => (string) ($e['id'] ?? '') ?: Str::random(8),
            'texto' => (string) ($e['texto'] ?? ''),
            'hecho' => (bool) ($e['hecho'] ?? false),
        ])->unique('id')->values()->all();
    }

    private function nombres(array $ids): array
    {
        return $ids ? User::whereIn('id', array_values(array_unique($ids)))->pluck('name', 'id')->all() : [];
    }

    private function formato(Acceso $a, Collection $otros, array $nombres, array $carpetas = []): array
    {
        $nota = $a->nota;
        $dueno = $a->nivel === Acceso::DUENO ? null : $otros->firstWhere('nivel', Acceso::DUENO)?->usuario_id;

        return [
            'id' => $nota->id,
            'titulo' => $nota->titulo,
            'contenido' => $nota->contenido,
            'color' => $nota->color,
            'hoja' => $nota->hoja ?: array_key_first(config('notas.hojas')),
            // Pantalla de GSK a la que está ligada (null = nota normal)
            'pantalla' => $nota->ruta ? ['ruta' => $nota->ruta, 'url' => $nota->url, 'etiqueta' => $nota->etiqueta] : null,
            // Carpeta donde está acomodada (la mía; o la compartida por la que la veo)
            'carpeta' => $a->carpeta_id ? ($carpetas[$a->carpeta_id] ?? null) : null,
            // Vista por una carpeta compartida (no se fija ni se archiva)
            'heredada' => ! $a->exists,
            'creada_por_mi' => $nota->creado_por === $a->usuario_id,
            'lista' => $nota->lista,
            'nivel' => $a->nivel,
            'fijada' => (bool) $a->fijada,
            'archivada' => (bool) $a->archivada,
            'version' => $nota->version(),
            'actualizado' => $nota->actualizado_at->toIso8601String(),
            'actualizado_por' => $nota->actualizado_por && $nota->actualizado_por !== $a->usuario_id ? ($nombres[$nota->actualizado_por] ?? null) : null,
            'compartida' => $otros->isNotEmpty(),
            'dueno' => $dueno ? ($nombres[$dueno] ?? 'Otro usuario') : null,
        ];
    }
}
