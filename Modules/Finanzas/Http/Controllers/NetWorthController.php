<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\TermDeposit;
use Modules\Finanzas\Services\Cuentas;
use Modules\Finanzas\Services\MoneySummary;
use Modules\Finanzas\Services\NetWorth;
use Modules\Finanzas\Services\TermDeposits;

/**
 * Patrimonio: neto (disponible + inversión pasiva a la fecha + acciones a valor actual − deudas), cambio del mes,
 * evolución, desglose por grupo y por cuenta, vencimientos, intereses por cobrar, pagos de tarjetas y el mes por categoría.
 */
class NetWorthController extends Controller
{
    public function index(NetWorth $patrimonio, TermDeposits $plazos, Cuentas $cuentas, MoneySummary $resumen, UserClock $reloj)
    {
        $plazos->refrescarEstados();
        $hoy = $reloj->today();
        $t = $patrimonio->calcular();
        $activas = $cuentas->activas();

        $pagos = $activas->where('kind', 'credit_card')
            ->map(fn (Account $c) => ['cuenta' => $cuentas->json($c)] + $cuentas->tarjeta($c))
            ->filter(fn ($p) => $p['pago'] && $p['deuda'] > 0)
            ->sortBy('pago')->values()->all();

        $inversiones = TermDeposit::with('account')->whereIn('status', ['active', 'matured'])->orderBy('matures_on')->get()
            ->map(fn ($i) => $plazos->json($i, $hoy));

        return view('finanzas::index', [
            'total' => $t,
            'cambio' => $patrimonio->cambioDelMes($t['neto']),
            'evolucion' => $patrimonio->evolucion($t['neto']),
            'pagos' => $pagos,
            'porLiquidar' => $inversiones->where('estado', 'matured')->values()->all(),
            'porCobrar' => $inversiones->filter(fn ($i) => $i['mensual']['porCobrar'] ?? false)->values()->all(),
            'vencimientos' => $inversiones->where('estado', 'active')->take(5)->values()->all(),
            'resumen' => $resumen->mes($hoy),
            'hayCuentas' => $activas->isNotEmpty(),
            'hoy' => $hoy->toDateString(),
        ]);
    }
}
