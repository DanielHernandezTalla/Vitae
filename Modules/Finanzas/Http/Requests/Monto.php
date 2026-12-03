<?php

namespace Modules\Finanzas\Http\Requests;

use App\Support\Dinero;
use Closure;

/** Regla para montos escritos por el usuario ("1,250.50"): número válido y, si se pide, mayor a cero. */
class Monto
{
    public static function regla(bool $positivo = true, bool $permiteNegativo = false): Closure
    {
        return function (string $atributo, mixed $valor, Closure $falla) use ($positivo, $permiteNegativo) {
            $centavos = Dinero::aCentavos($valor);
            if ($centavos === null) {
                $falla('Escribe un monto válido, por ejemplo 1250.50.');
            } elseif ($positivo && $centavos <= 0) {
                $falla('Escribe un monto mayor a cero.');
            } elseif (! $permiteNegativo && $centavos < 0) {
                $falla('Escribe el monto sin signo.');
            } elseif (abs($centavos) > 99_999_999_999_99) {
                $falla('Ese monto es demasiado grande.');
            }
        };
    }
}
