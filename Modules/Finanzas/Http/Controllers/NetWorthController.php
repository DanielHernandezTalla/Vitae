<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use App\Support\Dinero;
use Carbon\CarbonImmutable;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\AccountPocket;
use Modules\Finanzas\Entities\IncomeSource;
use Modules\Finanzas\Entities\IncomeSplit;
use Modules\Finanzas\Entities\TermDeposit;
use Modules\Finanzas\Entities\Transaction;
use Modules\Finanzas\Services\Apartados;
use Modules\Finanzas\Services\Cuentas;
use Modules\Finanzas\Services\GastosFijos;
use Modules\Finanzas\Services\MoneySummary;
use Modules\Finanzas\Services\NetWorth;
use Modules\Finanzas\Services\Presupuesto;
use Modules\Finanzas\Services\TermDeposits;

/**
 * Patrimonio: neto (disponible + inversión pasiva a la fecha + acciones a valor actual − deudas), cambio del mes,
 * evolución, desglose por grupo y por cuenta, vencimientos, intereses por cobrar, pagos de tarjetas y el mes por categoría.
 */
class NetWorthController extends Controller
{
    /** Color de la tarjeta en la pila cuando la cuenta no tiene uno propio. */
    public const COLORES = [
        'cash' => '#2F6B58', 'bank' => '#2D4F86', 'demand_yield' => '#2E6E8E', 'fixed_term' => '#3B5B92',
        'brokerage' => '#5B4B8A', 'credit_card' => '#8E4450', 'loan' => '#7A4A2E',
    ];

    public function index(NetWorth $patrimonio, TermDeposits $plazos, Cuentas $cuentas, MoneySummary $resumen, UserClock $reloj, Presupuesto $presupuesto)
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
            'presupuesto' => $presupuesto->actual(),
            'fijos' => collect(app(GastosFijos::class)->mes())->only(['pie', 'aviso', 'faltan'])->all(),
            'ingresos' => [
                'pendientes' => IncomeSplit::pending()->with(['source', 'transaction'])->get()
                    ->map(fn (IncomeSplit $s) => $s->source->name.' '.Dinero::formato((int) $s->transaction->amount_cents))->all(),
                'fuentes' => IncomeSource::count(),
            ],
            'hayCuentas' => $activas->isNotEmpty(),
            'pila' => $this->pila($activas, $t, $cuentas),
            'ocultas' => $activas->where('hidden_in_summary', true)->count(),
            'recientes' => Transaction::with(['account', 'category'])->whereIn('type', ['expense', 'income', 'interest'])
                ->orderByDesc('occurred_on')->orderByDesc('id')->limit(5)->get()
                ->map(fn ($m) => $cuentas->movimiento($m))->all(),
            'hoy' => $hoy->toDateString(),
        ]);
    }

    /**
     * Celular: las cuentas visibles en el orden que eligió el usuario, con el valor del patrimonio (plazos con su
     * capital) y, en las de dinero, lo apartado.
     */
    private function pila($activas, array $total, Cuentas $cuentas): array
    {
        $valores = collect($total['grupos'])->flatMap(fn ($g) => $g['cuentas'])->filter(fn ($l) => $l['id'])->keyBy('id');
        $apartado = AccountPocket::query()->selectRaw('account_id, SUM(amount_cents) AS total')->groupBy('account_id')
            ->pluck('total', 'account_id');
        $hoy = app(UserClock::class)->today();

        return $activas->where('hidden_in_summary', false)->sortBy([['position', 'asc'], ['name', 'asc']])->values()
            ->map(function (Account $c) use ($valores, $apartado, $cuentas) {
                $valor = (int) ($valores[$c->id]['valor'] ?? $c->balance_cents);
                $ap = in_array($c->kind, Apartados::TIPOS, true) ? (int) ($apartado[$c->id] ?? 0) : 0;
                $pie = $c->institution ?: $c->kindLabel();
                if ($c->kind === 'credit_card') {
                    $t = $cuentas->tarjeta($c);
                    if ($t['pago'] && $t['deuda'] > 0) {
                        $pie = 'Paga antes del '.CarbonImmutable::parse($t['pago'])->locale('es_MX')->isoFormat('D [de] MMMM');
                    }
                }

                return [
                    'id' => $c->id,
                    'nombre' => $c->name,
                    'color' => $c->color ?: (self::COLORES[$c->kind] ?? '#3A4A68'),
                    'esDeuda' => $c->isDebt(),
                    'valor' => $valor,
                    'apartado' => $ap,
                    'disponible' => $valor - $ap,
                    'rotulo' => $c->isDebt() ? 'Debes' : ($ap ? 'Disponible' : 'Saldo'),
                    'pie' => $ap ? 'Saldo '.Dinero::formato($valor).', '.Dinero::formato($ap).' apartados' : $pie,
                ];
            })->all();
    }
}
