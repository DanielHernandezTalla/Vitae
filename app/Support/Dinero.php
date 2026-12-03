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

    /** Para inputs: 125050 → "1250.50" */
    public static function aTexto(?int $centavos): string
    {
        if ($centavos === null) {
            return '';
        }

        return ($centavos < 0 ? '-' : '').intdiv(abs($centavos), 100).'.'.str_pad((string) (abs($centavos) % 100), 2, '0', STR_PAD_LEFT);
    }
}
