<?php

namespace Modules\Finanzas\Services;

use App\Services\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\IncomeSource;
use Modules\Finanzas\Entities\Transaction;

/**
 * Cómo se ven las cuentas: grupos de patrimonio, datos de tarjeta (deuda, disponible, "paga antes del") y de crédito
 * (lo que debes y lo que llevas pagado), y la forma JSON que usan las pantallas y la captura rápida.
 */
class Cuentas
{
    public function __construct(private readonly UserClock $reloj) {}

    /** Cuentas activas ordenadas por grupo, posición y nombre. */
    public function activas(): Collection
    {
        $orden = array_flip(array_keys(Account::NOMBRES_GRUPO));

        return Account::active()->orderBy('position')->orderBy('name')->get()
            ->sortBy(fn (Account $c) => $orden[$c->group()])->values();
    }

    /** [{clave, nombre, total, cuentas: [...]}] solo con los grupos que tienen cuentas. */
    public function grupos(?Collection $cuentas = null): array
    {
        $cuentas ??= $this->activas();
        $grupos = [];
        foreach (Account::NOMBRES_GRUPO as $clave => $nombre) {
            $delGrupo = $cuentas->filter(fn (Account $c) => $c->group() === $clave)->values();
            if ($delGrupo->isEmpty()) {
                continue;
            }
            $grupos[] = [
                'clave' => $clave,
                'nombre' => $nombre,
                'total' => (int) $delGrupo->sum('balance_cents'),
                'cuentas' => $delGrupo->map(fn (Account $c) => $this->json($c))->all(),
            ];
        }

        return $grupos;
    }

    /** Patrimonio con los saldos del libro (la Fase 4b suma intereses a la fecha y acciones a valor actual). */
    public function patrimonio(?Collection $cuentas = null): int
    {
        return (int) ($cuentas ?? $this->activas())->sum('balance_cents');
    }

    public function json(Account $cuenta): array
    {
        return [
            'id' => $cuenta->id,
            'name' => $cuenta->name,
            'institution' => $cuenta->institution,
            'kind' => $cuenta->kind,
            'kindLabel' => $cuenta->kindLabel(),
            'group' => $cuenta->group(),
            'color' => $cuenta->color,
            'saldo' => (int) $cuenta->balance_cents,
            'esDeuda' => $cuenta->isDebt(),
            'archivada' => $cuenta->archived_at !== null,
            'tarjeta' => $cuenta->kind === 'credit_card' ? $this->tarjeta($cuenta) : null,
            'credito' => $cuenta->kind === 'loan' ? $this->credito($cuenta) : null,
        ];
    }

    /** Deuda actual, crédito disponible y la próxima fecha límite de pago. */
    public function tarjeta(Account $cuenta): array
    {
        $deuda = max(0, -(int) $cuenta->balance_cents);
        $limite = $cuenta->credit_limit_cents;
        $pago = $cuenta->due_day ? $this->proximoDia($cuenta->due_day) : null;
        $hoy = $this->reloj->today();

        return [
            'deuda' => $deuda,
            'aFavor' => max(0, (int) $cuenta->balance_cents),
            'limite' => $limite,
            'disponible' => $limite !== null ? $limite - $deuda : null,
            'uso' => $limite ? min(100, (int) round($deuda * 100 / $limite)) : null,
            'corte' => $cuenta->statement_day,
            'pago' => $pago?->toDateString(),
            'diasParaPago' => $pago ? (int) $hoy->diffInDays($pago) : null,
        ];
    }

    /** Lo que debes y, si diste el monto original, cuánto llevas pagado. */
    public function credito(Account $cuenta): array
    {
        $debes = max(0, -(int) $cuenta->balance_cents);
        $original = $cuenta->loan_original_cents;

        return [
            'debes' => $debes,
            'original' => $original,
            'pagado' => $original !== null ? max(0, $original - $debes) : null,
            'avance' => $original ? min(100, (int) round(max(0, $original - $debes) * 100 / $original)) : null,
            'mensual' => $cuenta->loan_monthly_payment_cents,
            'termina' => $cuenta->loan_ends_on?->toDateString(),
        ];
    }

    /** El siguiente día N del mes desde hoy (si el mes es más corto, su último día). */
    public function proximoDia(int $dia): CarbonImmutable
    {
        $hoy = $this->reloj->today();
        $esteMes = $hoy->startOfMonth()->day(min($dia, $hoy->daysInMonth));
        if ($esteMes->gte($hoy)) {
            return $esteMes;
        }
        $siguiente = $hoy->startOfMonth()->addMonthNoOverflow();

        return $siguiente->day(min($dia, $siguiente->daysInMonth));
    }

    /** Lo que necesita la hoja de captura: cuentas activas y categorías activas. */
    public function catalogo(): array
    {
        return [
            'cuentas' => $this->activas()->map(fn (Account $c) => [
                'id' => $c->id, 'name' => $c->name, 'kind' => $c->kind, 'esDeuda' => $c->isDebt(), 'saldo' => (int) $c->balance_cents,
                'color' => $c->color,
            ])->all(),
            'categorias' => Category::active()->orderBy('type')->orderBy('position')->orderBy('name')->get()
                ->map(fn (Category $c) => ['id' => $c->id, 'type' => $c->type, 'name' => $c->name, 'icon' => $c->icon, 'color' => $c->color])
                ->all(),
            // Fuentes de ingreso: al elegir una se llenan la cuenta, la categoría y el monto de siempre
            'fuentes' => IncomeSource::orderBy('position')->orderBy('name')->get()
                ->map(fn (IncomeSource $f) => ['id' => $f->id, 'name' => $f->name, 'account_id' => $f->account_id, 'category_id' => $f->category_id, 'monto' => $f->amount_cents])
                ->all(),
            'hoy' => $this->reloj->todayString(),
        ];
    }

    /** Un movimiento para las listas y para abrirlo en la hoja de edición. */
    public function movimiento(Transaction $t, ?Collection $grupo = null): array
    {
        $editable = in_array($t->type, Ledger::MANUALES, true) && ! $t->term_deposit_id;
        $datos = [
            'id' => $t->id,
            'type' => $t->type,
            'tipo' => Transaction::TIPOS[$t->type] ?? $t->type,
            'monto' => (int) $t->amount_cents,
            'fecha' => $t->occurred_on->toDateString(),
            'note' => $t->note,
            'account_id' => (int) $t->account_id,
            'cuenta' => $t->account?->name,
            'category_id' => $t->category_id ? (int) $t->category_id : null,
            'categoria' => $t->category?->name,
            'icono' => $t->category?->icon,
            'color' => $t->category?->color ?? $t->account?->color,
            'grupo' => $t->transfer_group ? strtolower((string) $t->transfer_group) : null,
            'editable' => $editable,
        ];

        // Transferencia: de dónde a dónde y cuánto fue a intereses, para describirla y editarla
        if ($t->transfer_group && $grupo) {
            $salida = $grupo->first(fn ($x) => $x->type === 'transfer' && $x->amount_cents < 0);
            $entrada = $grupo->first(fn ($x) => $x->type === 'transfer' && $x->amount_cents > 0);
            $intereses = $grupo->first(fn ($x) => $x->type === 'expense');
            $datos['transferencia'] = [
                'from_account_id' => $salida ? (int) $salida->account_id : null,
                'to_account_id' => $entrada ? (int) $entrada->account_id : null,
                'de' => $salida?->account?->name,
                'a' => $entrada?->account?->name,
                'monto' => (int) ($entrada?->amount_cents ?? 0) + (int) -($intereses?->amount_cents ?? 0),
                'intereses' => (int) -($intereses?->amount_cents ?? 0),
            ];
        }

        return $datos;
    }

    /**
     * Movimientos agrupados por día (el más reciente primero): [{fecha, total, movimientos: [...]}].
     * Con $cuenta, el total del día es lo que cambió esa cuenta; sin ella, solo gastos e ingresos.
     */
    public function porDia(Collection $movimientos, ?Account $cuenta = null): array
    {
        $grupos = Transaction::whereIn('transfer_group', $movimientos->pluck('transfer_group')->filter()->unique()->values())
            ->with('account')->get()->groupBy(fn ($t) => strtolower((string) $t->transfer_group));

        return $movimientos
            ->groupBy(fn (Transaction $t) => $t->occurred_on->toDateString())
            ->map(fn (Collection $delDia, string $fecha) => [
                'fecha' => $fecha,
                'total' => (int) ($cuenta
                    ? $delDia->sum('amount_cents')
                    : $delDia->whereIn('type', ['expense', 'income'])->sum('amount_cents')),
                'movimientos' => $delDia->map(fn (Transaction $t) => $this->movimiento(
                    $t, $t->transfer_group ? $grupos->get(strtolower((string) $t->transfer_group)) : null
                ))->values()->all(),
            ])->values()->all();
    }
}
