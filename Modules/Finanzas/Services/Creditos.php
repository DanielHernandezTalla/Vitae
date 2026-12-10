<?php

namespace Modules\Finanzas\Services;

use App\Services\UserClock;
use Carbon\CarbonImmutable;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Transaction;

/**
 * Crédito personal con su tabla de pagos: lo que ya pagaste (del libro) y lo que falta (proyección con pago fijo).
 *
 * Un pago es una transferencia a la cuenta del crédito: la parte de capital entra al crédito (baja la deuda) y la de
 * intereses sale del banco como gasto "Intereses" con el mismo transfer_group (Ledger::transferencia). Aquí se juntan
 * las dos partes para mostrar pago = capital + intereses.
 *
 * Siguiente pago: la primera fecha del calendario posterior al último pago más TOLERANCIA días; así un pago hecho un
 * par de días antes o después de su fecha la cubre, y un abono a capital entre quincenas no se salta la siguiente.
 */
class Creditos
{
    public const TOLERANCIA = 3;

    public function __construct(private readonly UserClock $reloj) {}

    /** ¿Tiene lo necesario para la tabla (tasa, frecuencia, pago fijo y primer pago)? */
    public function configurado(Account $cuenta): bool
    {
        return $cuenta->kind === 'loan'
            && $cuenta->loan_monthly_rate !== null
            && $cuenta->loan_frequency !== null
            && (int) $cuenta->loan_monthly_payment_cents > 0
            && $cuenta->loan_first_payment_on !== null;
    }

    public function calculadora(Account $cuenta): Amortizacion
    {
        return new Amortizacion((string) ($cuenta->loan_monthly_rate ?? '0'), $cuenta->loan_frequency ?? 'monthly');
    }

    /**
     * Movimientos del crédito con su saldo después de cada uno (deuda en positivo).
     *
     * @return list<array{fecha: string, tipo: string, pago: int, interes: int, capital: int, saldo: int, nota: ?string}>
     */
    public function historial(Account $cuenta): array
    {
        $movimientos = Transaction::where('account_id', $cuenta->id)->orderBy('occurred_on')->orderBy('id')->get();
        $grupos = $movimientos->pluck('transfer_group')->filter()->unique()->values();
        $intereses = $grupos->isEmpty() ? collect() : Transaction::where('type', 'expense')->whereIn('transfer_group', $grupos)
            ->get()->groupBy('transfer_group')->map(fn ($filas) => -(int) $filas->sum('amount_cents'));

        $saldo = -(int) $cuenta->opening_balance_cents;
        $filas = [];
        foreach ($movimientos as $m) {
            $capital = (int) $m->amount_cents;              // + baja la deuda, − la sube (un cargo al crédito)
            $interes = $m->transfer_group ? (int) ($intereses[$m->transfer_group] ?? 0) : 0;
            $saldo -= $capital;
            $filas[] = [
                'fecha' => $m->occurred_on->toDateString(),
                'tipo' => $m->type === 'transfer' && $capital > 0 ? 'pago' : ($m->type === 'adjustment' ? 'ajuste' : 'cargo'),
                'pago' => $capital > 0 ? $capital + $interes : 0,
                'interes' => $interes,
                'capital' => $capital,
                'saldo' => $saldo,
                'nota' => $m->note,
                'grupo' => $m->transfer_group,
            ];
        }

        return $filas;
    }

    /**
     * Todo lo que muestra el detalle del crédito. Sin datos de tabla, solo lo básico (debes, pagado, avance).
     */
    public function resumen(Account $cuenta): array
    {
        $hoy = $this->reloj->today();
        $debes = max(0, -(int) $cuenta->balance_cents);
        $original = $cuenta->loan_original_cents;
        $historial = $this->historial($cuenta);
        $pagos = array_values(array_filter($historial, fn ($f) => $f['tipo'] === 'pago'));

        $datos = [
            'configurado' => false,
            'debes' => $debes,
            'original' => $original,
            'pagado' => $original !== null ? max(0, $original - $debes) : null,
            'avance' => $original ? min(100, (int) round(max(0, $original - $debes) * 100 / $original)) : null,
            'pagoFijo' => $cuenta->loan_monthly_payment_cents,
            'termina' => $cuenta->loan_ends_on?->toDateString(),
            'historial' => $historial,
            'pagosHechos' => count($pagos),
            'interesesPagados' => array_sum(array_column($pagos, 'interes')),
            'totalPagado' => array_sum(array_column($pagos, 'pago')),
        ];
        if (! $this->configurado($cuenta)) {
            return $datos;
        }

        $calc = $this->calculadora($cuenta);
        $ancla = (int) $cuenta->loan_first_payment_on->day;
        $primera = CarbonImmutable::parse($cuenta->loan_first_payment_on->toDateString());
        $siguiente = $this->siguienteFecha($calc, $primera, $ancla, $pagos ? end($pagos)['fecha'] : null);
        $proyeccion = $calc->proyectar($debes, (int) $cuenta->loan_monthly_payment_cents, $siguiente, $ancla);
        $faltan = $proyeccion['pagos'];
        $proximo = $faltan[0] ?? null;

        return array_merge($datos, [
            'configurado' => true,
            'tasaMensual' => (string) $cuenta->loan_monthly_rate,
            'frecuencia' => $cuenta->loan_frequency,
            'frecuenciaTexto' => Account::FRECUENCIAS[$cuenta->loan_frequency] ?? $cuenta->loan_frequency,
            'pagosPactados' => $cuenta->loan_payments,
            'proyeccion' => $faltan,
            'alcanza' => $proyeccion['alcanza'],
            'proximo' => $proximo ? $proximo + ['atrasado' => $proximo['fecha'] < $hoy->toDateString()] : null,
            'pagosRestantes' => count($faltan),
            'interesesPorPagar' => array_sum(array_column($faltan, 'interes')),
            'termina' => $faltan ? end($faltan)['fecha'] : $datos['termina'],
            // Para el botón "Pagar": el pago de hoy con el interés calculado sobre lo que debes hoy
            'sugerido' => $debes > 0 ? $this->sugerido($calc, $debes, (int) $cuenta->loan_monthly_payment_cents) : null,
        ]);
    }

    /** Monto e intereses que se proponen al registrar el siguiente pago. */
    public function sugerido(Amortizacion $calc, int $debes, int $pagoFijo): array
    {
        $interes = $calc->interes($debes);

        return ['monto' => min($pagoFijo, $debes + $interes), 'interes' => min($interes, max(0, $pagoFijo - 1))];
    }

    private function siguienteFecha(Amortizacion $calc, CarbonImmutable $primera, int $ancla, ?string $ultimoPago): CarbonImmutable
    {
        if ($ultimoPago === null) {
            return $primera;
        }
        $limite = CarbonImmutable::parse($ultimoPago)->addDays(self::TOLERANCIA);
        $fecha = $primera;
        for ($i = 0; $fecha->lte($limite) && $i < Amortizacion::MAX_PAGOS; $i++) {
            $fecha = $calc->siguiente($fecha, $ancla);
        }

        return $fecha;
    }
}
