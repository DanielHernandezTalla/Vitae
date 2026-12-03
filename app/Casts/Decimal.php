<?php

namespace App\Casts;

use Brick\Math\BigDecimal;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Columnas DECIMAL como texto exacto (nunca float), listo para brick/math: BigDecimal::of($modelo->price).
 * pdo_sqlsrv regresa los decimales sin el cero inicial ('.1200', '-.5'); aquí se normalizan ('0.1200', '-0.5').
 * Uso: 'price' => Decimal::class . ':4'  (escala de la columna).
 */
class Decimal implements CastsAttributes
{
    public function __construct(private readonly ?int $escala = null) {}

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $texto = trim((string) $value);
        $texto = preg_replace('/^(-?)\./', '${1}0.', $texto);

        return $this->escalar(BigDecimal::of($texto));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_float($value)) {
            // Un float ya perdió precisión: se toma su representación corta, no la binaria
            $value = rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
        }

        return $this->escalar(BigDecimal::of($value instanceof BigDecimal ? $value : (string) $value));
    }

    private function escalar(BigDecimal $numero): string
    {
        return (string) ($this->escala === null ? $numero : $numero->toScale($this->escala));
    }
}
