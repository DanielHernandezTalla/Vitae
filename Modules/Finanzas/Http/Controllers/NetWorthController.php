<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Services\Cuentas;
use Modules\Finanzas\Services\MoneySummary;

/**
 * Patrimonio. Fase 4a: neto con los saldos del libro, desglose por grupo, pagos próximos de tarjetas y el mes por
 * categoría. La Fase 4b agrega intereses a la fecha, acciones a valor actual, vencimientos y la gráfica de evolución.
 */
class NetWorthController extends Controller
{
    public function index(Cuentas $cuentas, MoneySummary $resumen, UserClock $reloj)
    {
        $activas = $cuentas->activas();
        $grupos = $cuentas->grupos($activas);
        $positivo = collect($grupos)->where('clave', '!=', 'debts')->sum('total');

        $pagos = $activas->where('kind', 'credit_card')
            ->map(fn (Account $c) => ['cuenta' => $cuentas->json($c)] + $cuentas->tarjeta($c))
            ->filter(fn ($p) => $p['pago'] && $p['deuda'] > 0)
            ->sortBy('pago')->values()->all();

        return view('finanzas::index', [
            'patrimonio' => $cuentas->patrimonio($activas),
            'grupos' => $grupos,
            'positivo' => (int) $positivo,
            'pagos' => $pagos,
            'resumen' => $resumen->mes($reloj->today()),
            'hayCuentas' => $activas->isNotEmpty(),
            'hoy' => $reloj->todayString(),
        ]);
    }
}
