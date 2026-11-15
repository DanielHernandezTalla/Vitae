<?php

namespace Modules\Archivos\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Archivos\Entities\Actividad;
use Modules\Archivos\Entities\Archivo;
use Modules\Archivos\Entities\Carpeta;
use Modules\Archivos\Entities\Elemento;

/**
 * Lo que se borra para siempre (tarea diaria archivos:limpiar):
 * - Papelera: lo personal que lleva más de config('archivos.papelera_dias') días ahí (una carpeta se lleva todo lo
 *   de adentro).
 * - Registro de actividad de más de config('archivos.actividad_dias') días.
 * - Con config('archivos.limpieza') encendido: elementos de módulos que ya ningún registro usa (p. ej. el adjunto de
 *   un mensaje eliminado para todos) y el contenido físico que ya nadie usa. Apagado hasta migrar cada servidor.
 * Los registros de actividad se conservan (guardan el nombre) aunque el archivo ya no exista.
 */
class LimpiezaService
{
    // Contenido recién subido que todavía no tiene elemento (subir guarda primero el archivo): no se toca
    private const GRACIA_HORAS = 24;

    // SQL Server acepta máximo 2100 parámetros por consulta
    private const LOTE = 500;

    public function papelera(): array
    {
        $limite = now()->subDays(config('archivos.papelera_dias'));

        return $this->purgar(fn ($q) => $q->where('eliminado_at', '<', $limite));
    }

    /**
     * "Vaciar papelera": borra para siempre, ya, todo lo que el usuario tiene en su papelera (lo mismo que haría la
     * tarea diaria al cumplirse los días).
     */
    public function vaciarPapelera(int $userId): array
    {
        return $this->purgar(fn ($q) => $q->where('dueno_id', $userId));
    }

    /** Borra para siempre lo de la papelera que cumpla $filtro (carpetas con todo lo de adentro) */
    private function purgar(\Closure $filtro): array
    {
        $db = DB::connection('ARCHIVOS');

        return $db->transaction(function () use ($filtro) {
            // Carpetas: cada una con todo lo de adentro, borrado o no
            $carpetas = collect();
            foreach (Carpeta::whereNotNull('eliminado_at')->where($filtro)->get(['id', 'ruta']) as $c) {
                $carpetas = $carpetas->merge(Carpeta::where('ruta', 'like', $this->like($c->ruta) . '%')->get(['id', 'ruta']));
            }
            $carpetas = $carpetas->unique('id');

            $elementos = Elemento::whereNull('modulo')->whereNotNull('eliminado_at')->where($filtro)->pluck('id')
                ->merge($carpetas->pluck('id')->chunk(self::LOTE)->flatMap(fn ($ids) => Elemento::whereIn('carpeta_id', $ids)->pluck('id')))
                ->unique()->values();

            $this->borrarElementos($elementos);
            // De adentro hacia afuera (cada carpeta apunta a su padre)
            foreach ($carpetas->sortByDesc(fn ($c) => strlen($c->ruta))->pluck('id')->chunk(self::LOTE) as $ids) {
                DB::connection('ARCHIVOS')->table('permisos')->whereIn('carpeta_id', $ids)->delete();
                foreach ($ids as $id) {
                    Carpeta::whereKey($id)->delete();
                }
            }

            return ['carpetas' => $carpetas->count(), 'archivos' => $elementos->count()];
        });
    }

    public function actividad(): int
    {
        return Actividad::where('creado_at', '<', now()->subDays(config('archivos.actividad_dias')))->delete();
    }

    /** Elementos de módulos sin ningún vínculo vigente desde hace más de los días de la papelera */
    public function huerfanosDeModulos(): int
    {
        $limite = now()->subDays(config('archivos.papelera_dias'));

        $ids = DB::connection('ARCHIVOS')->table('elementos as e')
            ->whereNotNull('e.modulo')
            ->whereNotExists(fn ($q) => $q->from('vinculos as v')->whereColumn('v.elemento_id', 'e.id')->whereNull('v.eliminado_at'))
            ->whereNotExists(fn ($q) => $q->from('vinculos as v')->whereColumn('v.elemento_id', 'e.id')->where('v.eliminado_at', '>=', $limite))
            ->where('e.creado_at', '<', $limite)
            ->pluck('e.id');

        DB::connection('ARCHIVOS')->transaction(fn () => $this->borrarElementos($ids));

        return $ids->count();
    }

    /** Contenido físico que ya no usa ningún elemento ni versión (ni es la miniatura de algo en uso) */
    public function contenido(): array
    {
        $db = DB::connection('ARCHIVOS');
        $usado = fn ($alias) => "EXISTS (SELECT 1 FROM dbo.elementos e WHERE e.archivo_id = {$alias}.id)
                              OR EXISTS (SELECT 1 FROM dbo.versiones v WHERE v.archivo_id = {$alias}.id)";

        $ids = collect($db->select("
            SELECT a.id FROM dbo.archivos a
            WHERE a.creado_at < ?
              AND NOT ({$usado('a')})
              AND NOT EXISTS (SELECT 1 FROM dbo.archivos p WHERE p.miniatura_id = a.id AND ({$usado('p')}))
        ", [now()->subHours(self::GRACIA_HORAS)]))->pluck('id');

        $bytes = 0;
        foreach ($ids->chunk(self::LOTE) as $lote) {
            $archivos = Archivo::whereIn('id', $lote)->get(['id', 'disco', 'ruta', 'tamano']);
            $db->transaction(function () use ($db, $lote) {
                $db->table('archivos')->whereIn('miniatura_id', $lote)->update(['miniatura_id' => null]);
                $db->table('accesos')->whereIn('archivo_id', $lote)->delete();   // modelo anterior del chat
                $db->table('contenidos')->whereIn('archivo_id', $lote)->delete();
                $db->table('archivos')->whereIn('id', $lote)->delete();
            });

            // Los anteriores a la fase 1 que siguen en el disco de este servidor
            foreach ($archivos->where('disco', '!=', Almacen::DISCO) as $a) {
                if ($a->ruta && Storage::disk($a->disco)->exists($a->ruta)) {
                    Storage::disk($a->disco)->delete($a->ruta);
                }
            }
            $bytes += $archivos->sum('tamano');
        }

        return ['archivos' => $ids->count(), 'bytes' => $bytes];
    }

    private function borrarElementos(Collection $ids): void
    {
        $db = DB::connection('ARCHIVOS');
        foreach ($ids->chunk(self::LOTE) as $lote) {
            $db->table('permisos')->whereIn('elemento_id', $lote)->delete();
            $db->table('versiones')->whereIn('elemento_id', $lote)->delete();
            $db->table('vinculos')->whereIn('elemento_id', $lote)->delete();
            $db->table('elementos')->whereIn('id', $lote)->delete();
        }
    }

    private function like(string $texto): string
    {
        return str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $texto);
    }
}
