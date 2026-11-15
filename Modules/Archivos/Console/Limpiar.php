<?php

namespace Modules\Archivos\Console;

use Illuminate\Console\Command;
use Modules\Archivos\Services\LimpiezaService;

/**
 * Tarea diaria (ArchivosServiceProvider la programa; el servidor debe correr schedule:run): vacía lo viejo de la
 * papelera y del registro de actividad y, si config('archivos.limpieza') está encendido, el contenido que ya nadie usa.
 */
class Limpiar extends Command
{
    protected $signature = 'archivos:limpiar';

    protected $description = 'Borra para siempre lo viejo de la papelera y del registro de actividad, y el contenido que ya nadie usa';

    public function handle(LimpiezaService $limpieza): int
    {
        $papelera = $limpieza->papelera();
        $this->info("Papelera: {$papelera['carpetas']} carpetas y {$papelera['archivos']} archivos borrados para siempre.");
        $this->info('Registro de actividad: ' . $limpieza->actividad() . ' renglones de más de ' . config('archivos.actividad_dias') . ' días.');

        if (! config('archivos.limpieza')) {
            $this->warn('Limpieza del contenido apagada (ARCHIVOS_LIMPIEZA=false): no se borra contenido físico.');

            return self::SUCCESS;
        }

        $this->info('Archivos de módulos que ya ningún registro usa: ' . $limpieza->huerfanosDeModulos() . '.');
        $contenido = $limpieza->contenido();
        $this->info("Contenido sin uso: {$contenido['archivos']} archivos, " . round($contenido['bytes'] / 1048576, 1) . ' MB liberados.');

        return self::SUCCESS;
    }
}
