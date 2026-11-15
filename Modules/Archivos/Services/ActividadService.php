<?php

namespace Modules\Archivos\Services;

use Illuminate\Support\Facades\Log;
use Modules\Archivos\Entities\Actividad;
use Modules\Archivos\Entities\Carpeta;
use Modules\Archivos\Entities\Elemento;
use Throwable;

/**
 * Anota en el registro de actividad. Si el registro falla, la acción del usuario no se cae: solo queda en el log.
 * No se anotan las miniaturas ni las imágenes que el chat muestra en línea (sería ruido).
 */
class ActividadService
{
    public function registrar(string $accion, int $userId, Elemento|Carpeta $registro, ?string $modulo = null, ?string $detalle = null): void
    {
        try {
            Actividad::create([
                'elemento_id' => $registro instanceof Elemento ? $registro->id : null,
                'carpeta_id' => $registro instanceof Carpeta ? $registro->id : null,
                'nombre' => mb_strimwidth($registro->nombre, 0, 255),
                'usuario_id' => $userId,
                'accion' => $accion,
                'modulo' => $modulo,
                'detalle' => $detalle !== null ? mb_strimwidth($detalle, 0, 400, '…') : null,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (Throwable $e) {
            Log::warning('No se pudo anotar la actividad de Archivos', ['accion' => $accion, 'id' => $registro->id, 'error' => $e->getMessage()]);
        }
    }
}
