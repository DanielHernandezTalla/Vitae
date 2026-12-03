<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;

/**
 * Dinero en centavos enteros (nunca float). Convierte lo que escribe el usuario ("1,250.50", "$1250") a centavos y
 * los centavos a texto ("$1,250.50", "−$80.00").
 */
class Dinero
{
    /** "1,250.50" → 125050. null si viene vacío o no es un número. Redondea a centavos (medio hacia arriba). */
    public static function aCentavos(mixed $valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_int($valor)) {
            return $valor * 100;
        }
        $texto = str_replace([',', '$', ' ', "\u{00A0}"], '', trim((string) $valor));
        $texto = str_replace('−', '-', $texto);
        if (! preg_match('/^-?\d+(\.\d+)?$|^-?\.\d+$/', $texto)) {
            return null;
        }
        try {
            return BigDecimal::of($texto)->multipliedBy(100)->toScale(0, RoundingMode::HALF_UP)->toInt();
        } catch (MathException) {
            return null;
        }
    }

    /** 125050 → "$1,250.50"; con $signo, los positivos llevan "+". Negativos con el signo menos tipográfico. */
    public static function formato(int $centavos, bool $signo = false): string
    {
        $abs = abs($centavos);
        $texto = '$'.number_format(intdiv($abs, 100)).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
        if ($centavos < 0) {
            return '−'.$texto;
        }

        return ($signo && $centavos > 0 ? '+' : '').$texto;
    }

    /**
     * Un decimal escrito por el usuario ("1,234.5", "10.5%") como texto exacto con la escala dada, o null si no es un
     * número. Para cantidades de títulos, precios y tasas (brick/math, nunca float).
     */
    public static function decimal(mixed $valor, int $escala): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        $texto = str_replace([',', '$', '%', ' ', "\u{00A0}"], '', trim((string) $valor));
        if (! preg_match('/^\d+(\.\d+)?$|^\.\d+$/', $texto)) {
            return null;
        }
        try {
            return (string) BigDecimal::of($texto)->toScale($escala, RoundingMode::HALF_UP);
        } catch (MathException) {
            return null;
        }
    }

    /** Tasa escrita en porcentaje ("10.5") → fracción con 4 decimales ("0.1050"). */
    public static function tasa(mixed $porcentaje): ?string
    {
        $valor = self::decimal($porcentaje, 6);

        return $valor === null ? null : (string) BigDecimal::of($valor)->dividedBy(100, 4, RoundingMode::HALF_UP);
    }

    /** Fracción "0.1050" → "10.50%" para mostrar. */
    public static function porcentaje(?string $fraccion, int $decimales = 2): string
    {
        if ($fraccion === null) {
            return '—';
        }

        return number_format((float) (string) BigDecimal::of($fraccion)->multipliedBy(100)->toScale($decimales, RoundingMode::HALF_UP), $decimales).'%';
    }

    /** Para inputs: 125050 → "1250.50" */
    public static function aTexto(?int $centavos): string
    {
        if ($centavos === null) {
            return '';
        }

        return ($centavos < 0 ? '-' : '').intdiv(abs($centavos), 100).'.'.str_pad((string) (abs($centavos) % 100), 2, '0', STR_PAD_LEFT);
    }
}
