<?php

namespace Modules\Finanzas\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;

/**
 * Cálculo de un crédito con pago fijo (sin base de datos, para probarlo solo).
 *
 * Interés de cada pago = saldo × tasa mensual ÷ pagos por mes (2 en quincenales), redondeado al centavo. Es la cuenta
 * que hace la hoja de Excel del usuario; el banco puede cobrar un poco distinto (cuenta días exactos), por eso al
 * registrar un pago el interés se propone y se puede corregir con el del estado de cuenta.
 */
class Amortizacion
{
    /** Tope de pagos proyectados (40 años quincenales): evita un ciclo infinito con datos raros. */
    public const MAX_PAGOS = 960;

    /**
     * @param  string  $tasaMensual  tasa MENSUAL en %, como texto exacto ('2.9990')
     * @param  string  $frecuencia  monthly | biweekly
     */
    public function __construct(
        private readonly string $tasaMensual,
        private readonly string $frecuencia,
    ) {}

    public function pagosPorMes(): int
    {
        return $this->frecuencia === 'biweekly' ? 2 : 1;
    }

    /** Interés de un periodo sobre el saldo dado (centavos). */
    public function interes(int $saldo): int
    {
        if ($saldo <= 0) {
            return 0;
        }

        return BigDecimal::of($saldo)->multipliedBy($this->tasaMensual)
            ->dividedBy(100 * $this->pagosPorMes(), 0, RoundingMode::HALF_UP)->toInt();
    }

    /**
     * Pagos que faltan desde $saldo, con pago fijo $pago, en las fechas desde $primera.
     * El último paga solo lo que falta (saldo + su interés).
     *
     * @return array{pagos: list<array{fecha: string, pago: int, interes: int, capital: int, saldo: int}>, alcanza: bool}
     *               alcanza = false si el pago no cubre ni los intereses (la deuda nunca bajaría).
     */
    public function proyectar(int $saldo, int $pago, CarbonImmutable $primera, int $diaAncla): array
    {
        $pagos = [];
        if ($saldo <= 0 || $pago <= 0) {
            return ['pagos' => $pagos, 'alcanza' => $saldo <= 0];
        }
        if ($pago <= $this->interes($saldo)) {
            return ['pagos' => $pagos, 'alcanza' => false];
        }

        $fecha = $primera;
        while ($saldo > 0 && count($pagos) < self::MAX_PAGOS) {
            $interes = $this->interes($saldo);
            $esteP = min($pago, $saldo + $interes);
            $capital = $esteP - $interes;
            $saldo -= $capital;
            $pagos[] = ['fecha' => $fecha->toDateString(), 'pago' => $esteP, 'interes' => $interes, 'capital' => $capital, 'saldo' => $saldo];
            $fecha = $this->siguiente($fecha, $diaAncla);
        }

        return ['pagos' => $pagos, 'alcanza' => true];
    }

    /**
     * La fecha de pago que sigue a $fecha. $diaAncla es el día del primer pago:
     *  - mensual: ese día cada mes (o el último día si el mes es más corto).
     *  - quincenal: dos días por mes, el ancla y el ancla ± 15 (15 y 30, 1 y 16…); el 30 en febrero es su último día.
     */
    public function siguiente(CarbonImmutable $fecha, int $diaAncla): CarbonImmutable
    {
        if ($this->frecuencia !== 'biweekly') {
            $mes = $fecha->startOfMonth()->addMonthNoOverflow();

            return $mes->day(min($diaAncla, $mes->daysInMonth));
        }

        [$primero, $segundo] = $this->diasQuincenales($diaAncla);
        $segundoEsteMes = min($segundo, $fecha->daysInMonth);
        if ($fecha->day < $primero) {
            return $fecha->day($primero);
        }
        if ($fecha->day < $segundoEsteMes) {
            return $fecha->day($segundoEsteMes);
        }

        return $fecha->startOfMonth()->addMonthNoOverflow()->day($primero);
    }

    /** Fechas de pago desde $primera hasta $hasta (incluida), en orden. */
    public function fechasHasta(CarbonImmutable $primera, int $diaAncla, CarbonImmutable $hasta): array
    {
        $fechas = [];
        for ($f = $primera; $f->lte($hasta) && count($fechas) < self::MAX_PAGOS; $f = $this->siguiente($f, $diaAncla)) {
            $fechas[] = $f;
        }

        return $fechas;
    }

    /** @return array{0: int, 1: int} los dos días de pago de cada mes en un crédito quincenal */
    private function diasQuincenales(int $diaAncla): array
    {
        return $diaAncla <= 15 ? [$diaAncla, $diaAncla + 15] : [$diaAncla - 15, $diaAncla];
    }
}
