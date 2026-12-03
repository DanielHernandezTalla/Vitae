<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Los 7 días de una semana (lunes a domingo) como los usan las pantallas de Rutina y Mi semana. */
class DiasSemana
{
    public const INICIALES = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];

    public const NOMBRES = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    /** @return list<array{fecha: string, iso: int, inicial: string, corto: string, numero: int, largo: string}> */
    public static function de(CarbonImmutable $lunes): array
    {
        return collect(range(0, 6))->map(function ($i) use ($lunes) {
            $d = $lunes->addDays($i)->locale('es_MX');

            return [
                'fecha' => $d->toDateString(),
                'iso' => $i + 1,
                'inicial' => self::INICIALES[$i],
                'corto' => rtrim($d->isoFormat('ddd'), '.'),
                'numero' => $d->day,
                'largo' => $d->isoFormat('dddd D [de] MMMM'),
            ];
        })->all();
    }

    /** "7 al 13 de diciembre" / "29 de diciembre al 4 de enero" */
    public static function rango(CarbonImmutable $lunes): string
    {
        $domingo = $lunes->addDays(6)->locale('es_MX');
        $lunes = $lunes->locale('es_MX');

        return $lunes->month === $domingo->month
            ? $lunes->day . ' al ' . $domingo->isoFormat('D [de] MMMM')
            : $lunes->isoFormat('D [de] MMMM') . ' al ' . $domingo->isoFormat('D [de] MMMM');
    }
}
