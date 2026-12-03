<?php

namespace Modules\Rutina\Services;

use Carbon\CarbonImmutable;
use Modules\Rutina\Entities\Habit;

/**
 * Racha y cumplimiento de un paso de la rutina. Cálculo puro: recibe las fechas marcadas y "hoy" (del UserClock),
 * así se prueba sin base de datos.
 *
 * Pasos diarios (mañana, durante el día, noche):
 * - Racha actual: días que aplican cumplidos seguidos hasta hoy. Los días que no aplican (el lunes sin gym) no la
 *   rompen, y hoy sin marcar tampoco (el día todavía no termina).
 * - Mejor racha: la racha más larga en todo el historial.
 * - Cumplimiento: % de los días que aplican en los últimos 30 (hoy solo cuenta si ya está marcado).
 * Pasos semanales: lo mismo pero por semanas (lunes a domingo); la semana actual sin marcar no rompe la racha.
 *
 * El historial empieza el día que se creó el paso, o antes si hay días marcados anteriores.
 */
class HabitStreak
{
    public const VENTANA = 30;

    /**
     * @param  iterable<string>  $marcadas  fechas Y-m-d con registro
     * @return array{actual: int, mejor: int, porcentaje: int|null}
     */
    public function calcular(Habit $paso, iterable $marcadas, CarbonImmutable $hoy, ?CarbonImmutable $creado = null): array
    {
        $hoy = $hoy->startOfDay();
        $fechas = [];
        foreach ($marcadas as $f) {
            $f = $f instanceof \DateTimeInterface ? $f->format('Y-m-d') : substr((string) $f, 0, 10);
            if ($f <= $hoy->toDateString()) {
                $fechas[$f] = true;
            }
        }

        $inicio = ($creado ?? $hoy)->startOfDay();
        if ($fechas) {
            $primera = CarbonImmutable::parse(min(array_keys($fechas)), $hoy->getTimezone());
            $inicio = $primera->lessThan($inicio) ? $primera : $inicio;
        }
        if ($inicio->greaterThan($hoy)) {
            $inicio = $hoy;
        }

        return $paso->isWeekly()
            ? $this->semanal($fechas, $hoy, $inicio)
            : $this->diario($paso, $fechas, $hoy, $inicio);
    }

    /** @param array<string, true> $fechas */
    private function diario(Habit $paso, array $fechas, CarbonImmutable $hoy, CarbonImmutable $inicio): array
    {
        // Unidades: los días que aplican, del más viejo a hoy, cada uno hecho o no
        $unidades = [];
        for ($d = $inicio; $d->lessThanOrEqualTo($hoy); $d = $d->addDay()) {
            if ($paso->appliesOn($d->dayOfWeekIso)) {
                $unidades[] = [$d, isset($fechas[$d->toDateString()])];
            }
        }

        $desdeVentana = $hoy->subDays(self::VENTANA - 1);

        return $this->resumen($unidades, $hoy, fn (CarbonImmutable $d) => $d->greaterThanOrEqualTo($desdeVentana));
    }

    /** @param array<string, true> $fechas */
    private function semanal(array $fechas, CarbonImmutable $hoy, CarbonImmutable $inicio): array
    {
        $hechas = [];
        foreach (array_keys($fechas) as $f) {
            $hechas[CarbonImmutable::parse($f, $hoy->getTimezone())->startOfWeek(CarbonImmutable::MONDAY)->toDateString()] = true;
        }

        $unidades = [];
        $lunesHoy = $hoy->startOfWeek(CarbonImmutable::MONDAY);
        for ($l = $inicio->startOfWeek(CarbonImmutable::MONDAY); $l->lessThanOrEqualTo($lunesHoy); $l = $l->addWeek()) {
            $unidades[] = [$l, isset($hechas[$l->toDateString()])];
        }

        // Semanas que tocan la ventana de 30 días
        $desdeVentana = $hoy->subDays(self::VENTANA - 1)->startOfWeek(CarbonImmutable::MONDAY);

        return $this->resumen($unidades, $lunesHoy, fn (CarbonImmutable $l) => $l->greaterThanOrEqualTo($desdeVentana));
    }

    /**
     * @param  list<array{0: CarbonImmutable, 1: bool}>  $unidades  en orden; la última puede ser la actual
     * @param  callable(CarbonImmutable): bool  $enVentana
     */
    private function resumen(array $unidades, CarbonImmutable $actual, callable $enVentana): array
    {
        // La unidad actual sin marcar no cuenta: ni rompe la racha ni baja el porcentaje
        if ($unidades && ! end($unidades)[1] && end($unidades)[0]->equalTo($actual)) {
            array_pop($unidades);
        }

        $racha = 0;
        for ($i = count($unidades) - 1; $i >= 0 && $unidades[$i][1]; $i--) {
            $racha++;
        }

        $mejor = 0;
        $corrida = 0;
        foreach ($unidades as [, $hecho]) {
            $corrida = $hecho ? $corrida + 1 : 0;
            $mejor = max($mejor, $corrida);
        }

        $ventana = array_filter($unidades, fn ($u) => $enVentana($u[0]));
        $total = count($ventana);
        $hechos = count(array_filter($ventana, fn ($u) => $u[1]));

        return [
            'actual' => $racha,
            'mejor' => $mejor,
            'porcentaje' => $total ? (int) round($hechos * 100 / $total) : null,
        ];
    }
}
