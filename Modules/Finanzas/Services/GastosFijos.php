<?php

namespace Modules\Finanzas\Services;

use App\Services\UserClock;
use App\Support\Dinero;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\FixedExpense;
use Modules\Finanzas\Entities\FixedExpensePayment;
use Modules\Finanzas\Entities\Transaction;

/**
 * Gastos fijos (docs/spec.md, "Rediseño móvil", fase R4): lo que pagas cada mes en un día fijo. El mes en curso se
 * agrupa en "Toca ahora" (atrasados, hoy o mañana), "Más adelante" y "Pagados", con un calendario del mes.
 * Confirmar anota el gasto (Ledger, con la fecha de hoy) y marca el mes como pagado; si ese gasto se borra, el mes
 * vuelve a quedar pendiente. Nada se paga solo.
 */
class GastosFijos
{
    public function __construct(
        private readonly Ledger $ledger,
        private readonly Apartados $apartados,
        private readonly UserClock $reloj,
    ) {}

    /** El día que toca en un mes (si el mes es más corto, su último día). */
    public static function fecha(FixedExpense $fijo, CarbonImmutable $mes): CarbonImmutable
    {
        $mes = $mes->startOfMonth();

        return $mes->setDay(min($fijo->day_of_month, $mes->daysInMonth));
    }

    /** El mes en curso: cada gasto con su estado, los grupos, los totales y el calendario. */
    public function mes(): array
    {
        $hoy = $this->reloj->today();
        $mes = $hoy->startOfMonth();
        $fijos = FixedExpense::with(['account', 'category'])->orderBy('day_of_month')->orderBy('name')->get();
        $pagos = FixedExpensePayment::vigentes()->with('transaction')->whereIn('fixed_expense_id', $fijos->pluck('id'))
            ->where('month', $mes->toDateString())->get()->keyBy('fixed_expense_id');

        $items = $fijos->map(function (FixedExpense $f) use ($hoy, $mes, $pagos) {
            $fecha = self::fecha($f, $mes);
            $pago = $pagos[$f->id] ?? null;
            $dias = (int) $hoy->diffInDays($fecha, false);
            $estado = $pago ? 'pagado' : ($dias <= 1 ? 'toca' : 'espera');

            return [
                'id' => $f->id,
                'nombre' => $f->name,
                'monto' => $f->amount_cents,
                'dia' => $fecha->day,
                'fecha' => $fecha->toDateString(),
                'estado' => $estado,
                'atrasado' => ! $pago && $dias < 0,
                'cuenta' => $f->account?->name,
                'icono' => $f->category?->icon,
                'color' => $f->category?->color,
                'cuando' => match (true) {
                    (bool) $pago => $pago->transaction
                        ? 'Pagado el '.$pago->transaction->occurred_on->locale('es_MX')->isoFormat('D [de] MMMM')
                        : 'Marcado como pagado',
                    $dias < 0 => 'Era para el día '.$fecha->day,
                    $dias === 0 => 'Hoy',
                    $dias === 1 => 'Mañana',
                    default => 'El '.$fecha->day.', en '.$dias.' días',
                },
                'editar' => [
                    'id' => $f->id, 'name' => $f->name, 'amount' => Dinero::aTexto($f->amount_cents), 'day_of_month' => $f->day_of_month,
                    'account_id' => (int) $f->account_id, 'category_id' => (int) $f->category_id,
                ],
                'urlPagar' => route('finanzas.fijos.pagar', $f),
                'urlDeshacer' => route('finanzas.fijos.deshacer', $f),
            ];
        })->values();

        $faltan = $items->where('estado', '!=', 'pagado');
        $grupos = collect([['Toca ahora', 'toca'], ['Más adelante', 'espera'], ['Pagados', 'pagado']])
            ->map(fn ($g) => ['titulo' => $g[0], 'items' => $items->where('estado', $g[1])->values()->all()])
            ->filter(fn ($g) => $g['items'])
            ->map(fn ($g) => $g + ['total' => count($g['items']) > 1 ? array_sum(array_column($g['items'], 'monto')) : null])
            ->values()->all();

        return [
            'items' => $items->all(),
            'grupos' => $grupos,
            'total' => $items->sum('monto'),
            'faltan' => $faltan->count(),
            'faltaMonto' => $faltan->sum('monto'),
            'pie' => $items->isEmpty() ? null : ($faltan->isEmpty()
                ? 'Todo pagado este mes'
                : 'Faltan '.$faltan->count().' este mes, '.Dinero::formato($faltan->sum('monto'))),
            'aviso' => ($toca = $items->where('estado', 'toca')->values())->isEmpty() ? null
                : ($toca->count() === 1 ? $toca[0]['nombre'].': '.mb_strtolower($toca[0]['cuando']) : 'Toca pagar '.$toca->count().': '.$toca->pluck('nombre')->join(', ', ' y ')),
            'calendario' => $this->calendario($hoy, $items->all()),
            'nombreMes' => ucfirst($mes->locale('es_MX')->isoFormat('MMMM YYYY')),
        ];
    }

    /** Confirma el pago del mes en curso: anota el gasto con la fecha de hoy. */
    public function pagar(FixedExpense $fijo): Transaction
    {
        $hoy = $this->reloj->today();

        return DB::transaction(function () use ($fijo, $hoy) {
            if ($this->pagoDelMes($fijo, $hoy)) {
                throw ValidationException::withMessages(['pago' => $fijo->name.' ya está pagado este mes.']);
            }
            $cuenta = $fijo->account()->firstOrFail();
            if ($cuenta->archived_at) {
                throw ValidationException::withMessages(['pago' => $cuenta->name.' ya no está activa. Cambia la cuenta de '.$fijo->name.'.']);
            }
            $this->apartados->asegurarSalida($cuenta, $fijo->amount_cents);
            $gasto = $this->ledger->gasto($cuenta, $fijo->amount_cents, $fijo->category()->firstOrFail(), $hoy, $fijo->name);
            FixedExpensePayment::updateOrCreate(
                ['fixed_expense_id' => $fijo->id, 'month' => $hoy->startOfMonth()->toDateString()],
                ['transaction_id' => $gasto->id],
            );

            return $gasto;
        });
    }

    /** Marca un mes como pagado sin anotar gasto (ya lo habías pagado y anotado, o lo pagó alguien más). */
    public function marcar(FixedExpense $fijo, CarbonImmutable $mes): void
    {
        FixedExpensePayment::updateOrCreate(['fixed_expense_id' => $fijo->id, 'month' => $mes->startOfMonth()->toDateString()], ['transaction_id' => null]);
    }

    /** Deshace el pago del mes en curso: borra el gasto que se anotó (a la papelera) y lo deja pendiente. */
    public function deshacer(FixedExpense $fijo): void
    {
        DB::transaction(function () use ($fijo) {
            $pago = $this->pagoDelMes($fijo, $this->reloj->today());
            if (! $pago) {
                return;
            }
            if ($pago->transaction) {
                $this->ledger->borrar($pago->transaction);
            }
            $pago->delete();
        });
    }

    private function pagoDelMes(FixedExpense $fijo, CarbonImmutable $hoy): ?FixedExpensePayment
    {
        return FixedExpensePayment::vigentes()->with('transaction')->where('fixed_expense_id', $fijo->id)
            ->where('month', $hoy->startOfMonth()->toDateString())->first();
    }

    /** Semanas del mes (lunes a domingo) con lo que toca cada día. */
    private function calendario(CarbonImmutable $hoy, array $items): array
    {
        $porDia = collect($items)->groupBy('dia');
        $inicio = $hoy->startOfMonth()->startOfWeek(CarbonInterface::MONDAY);
        $fin = $hoy->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);
        $semanas = [];
        for ($d = $inicio; $d->lte($fin); $d = $d->addDay()) {
            $delMes = $d->month === $hoy->month;
            $lista = $delMes ? $porDia->get($d->day, collect()) : collect();
            $semanas[intdiv((int) $inicio->diffInDays($d), 7)][] = [
                'n' => $d->day,
                'delMes' => $delMes,
                'hoy' => $d->isSameDay($hoy),
                'estado' => $lista->isEmpty() ? null : ($lista->every(fn ($i) => $i['estado'] === 'pagado') ? 'pagado' : ($lista->contains('atrasado', true) ? 'atrasado' : 'pendiente')),
                'texto' => $lista->map(fn ($i) => $i['nombre'].' '.Dinero::formato($i['monto']))->join(', '),
            ];
        }

        return $semanas;
    }
}
