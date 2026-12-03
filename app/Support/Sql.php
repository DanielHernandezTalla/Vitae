<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Las pocas partes de SQL que cambian entre SQL Server y MySQL (el driver de cada conexión sale del .env).
 * Lo demás se escribe en SQL que sirve en los dos: COALESCE (no ISNULL), CONCAT (no +), sin "dbo.",
 * y LIMIT/TOP siempre con el query builder (->limit()).
 */
class Sql
{
    public static function esSqlServer(?string $conexion = null): bool
    {
        return DB::connection($conexion)->getDriverName() === 'sqlsrv';
    }

    /**
     * Escapa %, _ (y [ o \) para buscar el texto tal cual dentro de un LIKE; los comodines se agregan después.
     * SQL Server los escapa entre corchetes; MySQL con "\", su carácter de escape por defecto.
     */
    public static function escaparLike(string $texto, ?string $conexion = null): string
    {
        return self::esSqlServer($conexion)
            ? str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $texto)
            : str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texto);
    }

    /** Expresión de fecha + días tomados de otra columna (p. ej. vencimiento = fecha + días de crédito) */
    public static function sumarDias(string $fecha, string $dias, ?string $conexion = null): string
    {
        return self::esSqlServer($conexion)
            ? "DATEADD(day, {$dias}, {$fecha})"
            : "DATE_ADD({$fecha}, INTERVAL {$dias} DAY)";
    }

    /**
     * La expresión comparada sin distinguir acentos ("camara" encuentra "Cámara").
     * En MySQL la intercalación utf8mb4_unicode_ci de las tablas ya no los distingue.
     */
    public static function sinAcentos(string $expresion, ?string $conexion = null): string
    {
        return self::esSqlServer($conexion)
            ? "{$expresion} COLLATE Latin1_General_CI_AI"
            : $expresion;
    }
}
