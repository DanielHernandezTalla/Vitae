<?php

namespace Modules\Notas\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Notas\Entities\Acceso;
use Modules\Notas\Entities\Carpeta;
use Modules\Notas\Entities\CarpetaAcceso;

/**
 * Carpetas de notas (árbol, como Samsung Notes). Cada carpeta tiene un dueño. Compartir una carpeta comparte todo lo
 * de adentro (subcarpetas y las notas que su dueño acomodó ahí):
 *   - 'ver': solo leer.
 *   - 'editar': editar notas, crear notas y subcarpetas, renombrar, y mover notas dentro de la carpeta. Lo que se crea
 *     adentro queda a nombre del dueño de la carpeta (creado_por dice quién lo hizo).
 *   - Solo el dueño borra o comparte la carpeta.
 */
class CarpetasService
{
    private const RANGO = ['ver' => 1, 'editar' => 2, 'dueno' => 3];

    /** 'dueno', 'editar', 'ver' o null (sin acceso). Lo compartido en una carpeta se hereda a lo de adentro. */
    public function nivel(int $yo, Carpeta $carpeta): ?string
    {
        if ($carpeta->dueno_id === $yo) {
            return 'dueno';
        }
        $niveles = CarpetaAcceso::where('usuario_id', $yo)->whereIn('carpeta_id', $carpeta->camino())->pluck('nivel');

        return $niveles->sortByDesc(fn ($n) => self::RANGO[$n])->first();
    }

    /** La carpeta si $yo tiene al menos $requerido; si no, 404 (sin acceso) o error de validación (le falta nivel) */
    public function verificar(int $yo, int $id, string $requerido = 'ver'): Carpeta
    {
        $carpeta = Carpeta::find($id);
        $nivel = $carpeta ? $this->nivel($yo, $carpeta) : null;
        abort_if(! $nivel, 404, 'La carpeta ya no existe o ya no está compartida contigo.');
        if (self::RANGO[$nivel] < self::RANGO[$requerido]) {
            throw ValidationException::withMessages(['carpeta' => $requerido === 'dueno'
                ? 'Solo el dueño de la carpeta puede hacer eso.'
                : 'Esta carpeta es de solo lectura para ti.']);
        }
        $carpeta->setAttribute('nivel', $nivel);

        return $carpeta;
    }

    public static function menor(string $a, string $b): string
    {
        return self::RANGO[$a] <= self::RANGO[$b] ? $a : $b;
    }

    /**
     * Barra lateral: mis carpetas y las compartidas conmigo (listas planas con padre_id; el navegador arma el árbol).
     * total = notas (no archivadas) acomodadas directo en esa carpeta por su dueño.
     */
    public function arbol(int $yo): array
    {
        $mias = Carpeta::where('dueno_id', $yo)->orderBy('orden')->orderBy('nombre')->get();
        $compartidasConOtros = $mias->isEmpty() ? collect()
            : CarpetaAcceso::whereIn('carpeta_id', $mias->pluck('id'))->distinct()->pluck('carpeta_id')->flip();

        // Compartidas conmigo: las raíces (si me compartieron una carpeta y también una de adentro, cuenta la de afuera)
        $mis = CarpetaAcceso::where('usuario_id', $yo)->get()->keyBy('carpeta_id');
        $raices = $mis->isEmpty() ? collect() : Carpeta::whereIn('id', $mis->keys())->where('dueno_id', '<>', $yo)->get();
        $raices = $raices->reject(fn ($c) => $raices->contains(fn ($o) => $o->id !== $c->id && str_starts_with($c->ruta, $o->ruta)));
        $duenos = $raices->isEmpty() ? [] : User::whereIn('id', $raices->pluck('dueno_id'))->pluck('name', 'id')->all();

        $compartidas = collect();
        foreach ($raices as $raiz) {
            $todas = Carpeta::where('ruta', 'like', $this->like($raiz->ruta).'%')->orderBy('orden')->orderBy('nombre')->get();
            $totales = $this->totales($raiz->dueno_id, $todas->pluck('id'));
            foreach ($todas as $c) {
                $nivel = collect($c->camino())->map(fn ($id) => $mis->get($id)?->nivel)->filter()
                    ->sortByDesc(fn ($n) => self::RANGO[$n])->first() ?? 'ver';
                $compartidas->push($this->formato($c, $totales, [
                    'padre_id' => $c->id === $raiz->id ? null : $c->padre_id,
                    'dueno' => $c->id === $raiz->id ? ($duenos[$raiz->dueno_id] ?? 'Otro usuario') : null,
                    'nivel' => $nivel,
                ]));
            }
        }

        $totales = $this->totales($yo, $mias->pluck('id'));

        return [
            'mias' => $mias->map(fn ($c) => $this->formato($c, $totales, ['nivel' => 'dueno', 'compartida' => $compartidasConOtros->has($c->id)]))->values(),
            'compartidas' => $compartidas->values(),
            // Notas en "Todas las notas" (no archivadas)
            'total' => Acceso::where('usuario_id', $yo)->where('archivada', false)->whereHas('nota', fn ($q) => $q->whereNull('eliminado_at'))->count(),
        ];
    }

    public function crear(int $yo, string $nombre, ?string $color, ?int $padreId): array
    {
        $padre = $padreId ? $this->verificar($yo, $padreId, 'editar') : null;

        return DB::connection('NOTAS')->transaction(function () use ($yo, $nombre, $color, $padre) {
            $duenoId = $padre?->dueno_id ?? $yo;
            $carpeta = Carpeta::create([
                'dueno_id' => $duenoId,
                'padre_id' => $padre?->id,
                'nombre' => $nombre,
                'color' => $color ?? array_key_first(config('notas.colores_carpeta')),
                'orden' => (int) Carpeta::where('dueno_id', $duenoId)->where('padre_id', $padre?->id)->max('orden') + 1,
                'creado_por' => $yo,
            ]);
            $carpeta->ruta = ($padre?->ruta ?? '').$carpeta->id.'/';
            $carpeta->save();

            return ['id' => $carpeta->id];
        });
    }

    public function actualizar(int $yo, int $id, array $datos): void
    {
        $carpeta = $this->verificar($yo, $id, 'editar');
        $carpeta->fill(array_intersect_key($datos, array_flip(['nombre', 'color'])));
        $carpeta->offsetUnset('nivel');
        $carpeta->save();
    }

    /** Borra la carpeta y sus subcarpetas; las notas no se borran: quedan sin carpeta */
    public function borrar(int $yo, int $id): void
    {
        $carpeta = $this->verificar($yo, $id, 'dueno');
        DB::connection('NOTAS')->transaction(function () use ($carpeta) {
            $ids = Carpeta::where('ruta', 'like', $this->like($carpeta->ruta).'%')->pluck('id');
            Acceso::whereIn('carpeta_id', $ids)->update(['carpeta_id' => null]);
            CarpetaAcceso::whereIn('carpeta_id', $ids)->delete();
            Carpeta::whereIn('id', $ids)->update(['padre_id' => null]);
            Carpeta::whereIn('id', $ids)->delete();
        });
    }

    /** Con quién está compartida (cualquiera con acceso lo puede ver); incluye lo heredado de carpetas de afuera */
    public function compartidaCon(int $yo, int $id): array
    {
        $carpeta = $this->verificar($yo, $id);
        $accesos = CarpetaAcceso::whereIn('carpeta_id', $carpeta->camino())->get()
            ->groupBy('usuario_id')->map(fn ($g) => $g->sortByDesc(fn ($a) => self::RANGO[$a->nivel])->first());
        $usuarios = User::whereIn('id', $accesos->keys()->push($carpeta->dueno_id))->get(['id', 'name', 'email'])->keyBy('id');
        $fila = fn ($uid, $nivel, $heredado = false) => [
            'usuario_id' => $uid,
            'nombre' => $usuarios[$uid]->name ?? 'Usuario '.$uid,
            'detalle' => $usuarios[$uid]->email ?? '',
            'nivel' => $nivel,
            'yo' => $uid === $yo,
            // Compartida en una carpeta de afuera: se quita desde esa carpeta
            'heredado' => $heredado,
        ];

        return collect([$fila($carpeta->dueno_id, 'dueno')])
            ->merge($accesos->map(fn ($a) => $fila($a->usuario_id, $a->nivel, $a->carpeta_id !== $carpeta->id))->values())
            ->all();
    }

    public function compartir(int $yo, int $id, int $usuarioId, string $nivel): array
    {
        $carpeta = $this->verificar($yo, $id, 'dueno');
        if ($usuarioId === $yo) {
            throw ValidationException::withMessages(['usuario_id' => 'La carpeta ya es tuya.']);
        }
        $usuario = User::where('activo', 1)->find($usuarioId);
        if (! $usuario) {
            throw ValidationException::withMessages(['usuario_id' => 'El usuario no existe o está dado de baja.']);
        }
        if (! $usuario->can('notas.index')) {
            throw ValidationException::withMessages(['usuario_id' => "{$usuario->name} no tiene acceso a MTISS Notas: pide a Sistemas que le asignen el rol «Notas»."]);
        }
        CarpetaAcceso::updateOrCreate(['carpeta_id' => $carpeta->id, 'usuario_id' => $usuarioId], ['nivel' => $nivel, 'otorgado_por' => $yo]);

        return $this->compartidaCon($yo, $id);
    }

    public function dejarDeCompartir(int $yo, int $id, int $usuarioId): array
    {
        $carpeta = $this->verificar($yo, $id, 'dueno');
        CarpetaAcceso::where('carpeta_id', $carpeta->id)->where('usuario_id', $usuarioId)->delete();

        return $this->compartidaCon($yo, $id);
    }

    /** id => {id, nombre, color} de varias carpetas (etiqueta de carpeta en la tarjeta) */
    public function resumen(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));

        return $ids ? Carpeta::whereIn('id', $ids)->get(['id', 'nombre', 'color'])
            ->mapWithKeys(fn ($c) => [$c->id => ['id' => $c->id, 'nombre' => $c->nombre, 'color' => $c->color]])->all() : [];
    }

    // ---------- Internos ----------

    /** carpeta_id => notas (no archivadas, no borradas) que el usuario acomodó ahí */
    private function totales(int $usuarioId, Collection $ids): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        return Acceso::where('usuario_id', $usuarioId)->where('archivada', false)->whereIn('carpeta_id', $ids)
            ->whereHas('nota', fn ($q) => $q->whereNull('eliminado_at'))
            ->selectRaw('carpeta_id, COUNT(*) AS total')->groupBy('carpeta_id')->pluck('total', 'carpeta_id');
    }

    private function formato(Carpeta $c, Collection $totales, array $extra): array
    {
        return [
            'id' => $c->id,
            'nombre' => $c->nombre,
            'color' => $c->color,
            'padre_id' => $c->padre_id,
            'total' => (int) ($totales[$c->id] ?? 0),
            'compartida' => false,
            ...$extra,
        ];
    }

    private function like(string $texto): string
    {
        return str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $texto);
    }
}
