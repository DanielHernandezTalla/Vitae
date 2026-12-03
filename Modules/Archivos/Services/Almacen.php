<?php

namespace Modules\Archivos\Services;

use App\Support\Sql;
use Generator;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/**
 * Contenido de los archivos dentro de la base ARCHIVOS (tabla contenidos), en bloques: así un respaldo de la base
 * incluye todo, y servir un archivo grande no lo carga completo en memoria.
 * Los bytes se enlazan con PDO como binarios: con el enlace normal de Laravel pdo_sqlsrv los manda como texto.
 * En MySQL basta PARAM_LOB (columna LONGBLOB; max_allowed_packet debe ser mayor que un bloque).
 */
class Almacen
{
    // Valor de archivos.disco cuando el contenido está en la base
    public const DISCO = 'bd';

    private const BLOQUE = 2 * 1024 * 1024;

    /** Cuántos bloques ocupa un contenido de $bytes (un archivo vacío ocupa uno) */
    public function bloques(int $bytes): int
    {
        return max(1, (int) ceil($bytes / self::BLOQUE));
    }

    /** Guarda el contenido en bloques. Debe correr en la misma transacción que crea el registro del archivo. */
    public function guardar(int $archivoId, string $contenido): void
    {
        $st = $this->pdo()->prepare('INSERT INTO contenidos (archivo_id, numero, datos) VALUES (?, ?, ?)');
        $total = $this->bloques(strlen($contenido));
        $sqlServer = Sql::esSqlServer('ARCHIVOS');

        for ($numero = 1; $numero <= $total; $numero++) {
            $bloque = substr($contenido, ($numero - 1) * self::BLOQUE, self::BLOQUE);
            $st->bindValue(1, $archivoId, PDO::PARAM_INT);
            $st->bindValue(2, $numero, PDO::PARAM_INT);
            if ($sqlServer) {
                $st->bindParam(3, $bloque, PDO::PARAM_LOB, 0, PDO::SQLSRV_ENCODING_BINARY);
            } else {
                $st->bindParam(3, $bloque, PDO::PARAM_LOB);
            }
            $st->execute();
        }
    }

    /**
     * Los bloques en orden, uno a la vez (en memoria solo hay uno).
     *
     * @return Generator<int, string>
     */
    public function leer(int $archivoId, int $bloques): Generator
    {
        $st = $this->pdo()->prepare('SELECT datos FROM contenidos WHERE archivo_id = ? AND numero = ?');

        for ($numero = 1; $numero <= $bloques; $numero++) {
            $st->execute([$archivoId, $numero]);
            $datos = $st->fetchColumn();
            $st->closeCursor();

            if ($datos === false) {
                throw new RuntimeException("Falta el bloque {$numero} de {$bloques} del archivo {$archivoId}.");
            }

            yield $datos;
        }
    }

    public function contenido(int $archivoId, int $bloques): string
    {
        return implode('', iterator_to_array($this->leer($archivoId, $bloques), false));
    }

    private function pdo(): PDO
    {
        return DB::connection('ARCHIVOS')->getPdo();
    }
}
