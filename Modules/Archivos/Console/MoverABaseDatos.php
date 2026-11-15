<?php

namespace Modules\Archivos\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Archivos\Entities\Archivo;
use Modules\Archivos\Services\Almacen;

/**
 * Pasa a la base (tabla contenidos) los archivos que siguen en un disco de Laravel. Cada archivo se verifica contra su
 * SHA-256 antes y después de copiarlo. Se corre en cada servidor (QA y producción): cada uno pasa los que tiene en su
 * disco; los que ya están en la base no se tocan, así que se puede repetir.
 * La ruta anterior se conserva para que --borrar pueda limpiar el disco después de comprobar que todo se ve bien.
 */
class MoverABaseDatos extends Command
{
    // Disco donde estaban los archivos antes de pasar a la base (config/filesystems.php)
    private const DISCO_ANTERIOR = 'archivos';

    protected $signature = 'archivos:mover-a-bd {--borrar : Borra de este disco los archivos que ya están en la base}';

    protected $description = 'Copia a la base ARCHIVOS el contenido de los archivos que siguen en el disco de este servidor';

    public function handle(Almacen $almacen): int
    {
        $pendientes = Archivo::where('disco', '!=', Almacen::DISCO)->orderBy('id')->get();
        $copiados = $faltan = $errores = 0;

        foreach ($pendientes as $archivo) {
            $disco = Storage::disk($archivo->disco);
            if (! $disco->exists($archivo->ruta)) {
                $faltan++;
                $this->line("  <comment>no está en este disco:</comment> {$archivo->id} ({$archivo->ruta})");
                continue;
            }

            $contenido = $disco->get($archivo->ruta);
            if (hash('sha256', $contenido) !== $archivo->hash) {
                $errores++;
                $this->line("  <error>el contenido no coincide con su hash:</error> {$archivo->id} ({$archivo->ruta})");
                continue;
            }

            DB::connection('ARCHIVOS')->transaction(function () use ($almacen, $archivo, $contenido) {
                $bloques = $almacen->bloques(strlen($contenido));
                $almacen->guardar($archivo->id, $contenido);

                // Se lee de vuelta antes de confirmar: si no coincide, la transacción se deshace
                if (hash('sha256', $almacen->contenido($archivo->id, $bloques)) !== $archivo->hash) {
                    throw new \RuntimeException("El archivo {$archivo->id} no quedó igual en la base.");
                }

                $archivo->update(['disco' => Almacen::DISCO, 'bloques' => $bloques]);
            });
            $copiados++;
        }

        $this->info("{$copiados} copiados a la base de {$pendientes->count()} pendientes.");

        if ($this->option('borrar')) {
            $this->borrarDelDisco();
        }
        if ($faltan) {
            $this->warn("{$faltan} no están en este servidor: corre este comando también en el otro servidor.");
        }
        if ($errores) {
            $this->error("{$errores} no coinciden con su hash; revisarlos a mano.");
        }

        return $errores ? self::FAILURE : self::SUCCESS;
    }

    /** Borra del disco de este servidor los archivos que ya están en la base (la ruta queda como referencia) */
    private function borrarDelDisco(): void
    {
        $disco = Storage::disk(self::DISCO_ANTERIOR);
        $borrados = 0;

        foreach (Archivo::where('disco', Almacen::DISCO)->whereNotNull('ruta')->get() as $archivo) {
            if ($disco->exists($archivo->ruta)) {
                $disco->delete($archivo->ruta);
                $borrados++;
            }
        }

        $this->info("{$borrados} borrados del disco de este servidor.");
    }
}
