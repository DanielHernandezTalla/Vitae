<?php

namespace Modules\Finanzas\Services;

use Carbon\CarbonImmutable;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\Transaction;

/**
 * Gastos e ingresos de un mes por categoría. Las transferencias no cuentan; los intereses de un pago de tarjeta sí
 * (son un gasto en la categoría Intereses). Montos en positivo.
 */
class MoneySummary
{
    public function mes(CarbonImmutable $mes, ?int $cuentaId = null): array
    {
        $desde = $mes->startOfMonth();
        $hasta = $mes->endOfMonth();

        $filas = Transaction::query()
            ->whereIn('type', ['expense', 'income'])
            ->whereBetween('occurred_on', [$desde->toDateString(), $hasta->toDateString()])
            ->when($cuentaId, fn ($q) => $q->where('account_id', $cuentaId))
            ->selectRaw('type, category_id, SUM(amount_cents) AS total, COUNT(*) AS cuantos')
            ->groupBy('type', 'category_id')
            ->get();

        $categorias = Category::whereIn('id', $filas->pluck('category_id')->filter())->get()->keyBy('id');

        $lista = fn (string $tipo) => $filas->where('type', $tipo)
            ->map(function ($f) use ($categorias, $tipo) {
                $c = $categorias->get($f->category_id);

                return [
                    'id' => $f->category_id,
                    'name' => $c?->name ?? 'Sin categoría',
                    'icon' => $c?->icon,
                    'color' => $c?->color ?? '#8A94A6',
                    'total' => $tipo === 'expense' ? -(int) $f->total : (int) $f->total,
                    'cuantos' => (int) $f->cuantos,
                ];
            })
            ->sortByDesc('total')->values();

        $gastos = $lista('expense');
        $ingresos = $lista('income');
        $totalGastos = (int) $gastos->sum('total');
        $totalIngresos = (int) $ingresos->sum('total');

        $conPorcentaje = fn ($items, $total) => $items->map(fn ($i) => $i + [
            'porcentaje' => $total > 0 ? (int) round($i['total'] * 100 / $total) : 0,
        ])->all();

        return [
            'mes' => $desde->format('Y-m'),
            'gastos' => $totalGastos,
            'ingresos' => $totalIngresos,
            'balance' => $totalIngresos - $totalGastos,
            'categoriasGasto' => $conPorcentaje($gastos, $totalGastos),
            'categoriasIngreso' => $conPorcentaje($ingresos, $totalIngresos),
        ];
    }

    /** Lo gastado en un día (para Hoy). */
    public function gastadoEl(CarbonImmutable $dia): int
    {
        return -(int) Transaction::where('type', 'expense')->whereDate('occurred_on', $dia->toDateString())->sum('amount_cents');
    }
}
