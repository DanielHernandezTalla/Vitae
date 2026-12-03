<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use App\Support\Dinero;
use Illuminate\Http\Request;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Transaction;
use Modules\Finanzas\Http\Requests\GuardarCuentaRequest;
use Modules\Finanzas\Http\Requests\Monto;
use Modules\Finanzas\Services\Cuentas;
use Modules\Finanzas\Services\Ledger;

/** Cuentas: lista por grupo, detalle con movimientos por mes, crear, editar, archivar y conciliar. */
class AccountController extends Controller
{
    public function __construct(private readonly Ledger $ledger, private readonly Cuentas $cuentas) {}

    public function index(UserClock $reloj)
    {
        $archivadas = Account::whereNotNull('archived_at')->orderBy('name')->get();

        return view('finanzas::cuentas.index', [
            'grupos' => $this->cuentas->grupos(),
            'archivadas' => $archivadas->map(fn ($c) => $this->cuentas->json($c))->all(),
            'hoy' => $reloj->todayString(),
        ]);
    }

    public function show(Request $request, Account $account, UserClock $reloj)
    {
        $this->authorize('view', $account);
        $hoy = $reloj->today();
        $mes = $this->mes($request->query('mes'), $hoy);

        $movimientos = Transaction::with(['account', 'category'])
            ->where('account_id', $account->id)
            ->whereBetween('occurred_on', [$mes->startOfMonth()->toDateString(), $mes->endOfMonth()->toDateString()])
            ->orderByDesc('occurred_on')->orderByDesc('id')->get();

        return view('finanzas::cuentas.show', [
            'cuenta' => $account,
            'datos' => $this->cuentas->json($account),
            'grupos' => $this->cuentas->grupos(),
            'dias' => $this->cuentas->porDia($movimientos, $account),
            'mes' => $mes,
            'anterior' => $mes->subMonthNoOverflow()->format('Y-m'),
            'siguiente' => $mes->format('Y-m') < $hoy->format('Y-m') ? $mes->addMonthNoOverflow()->format('Y-m') : null,
            'hoy' => $hoy->toDateString(),
        ]);
    }

    public function store(GuardarCuentaRequest $request)
    {
        $cuenta = Account::create($request->datos() + ['position' => (int) Account::max('position') + 1]);
        $this->ledger->recalcular($cuenta);

        return $request->wantsJson()
            ? response()->json(['cuenta' => $this->cuentas->json($cuenta->fresh())], 201)
            : redirect()->route('finanzas.cuentas.show', $cuenta)->with('success', 'Cuenta creada.');
    }

    public function update(GuardarCuentaRequest $request, Account $account)
    {
        $this->authorize('update', $account);
        $account->fill($request->datos($account))->save();
        $this->ledger->recalcular($account);

        return $request->wantsJson()
            ? response()->json(['cuenta' => $this->cuentas->json($account->fresh())])
            : redirect()->route('finanzas.cuentas.show', $account)->with('success', 'Cuenta guardada.');
    }

    /** Archivar al cerrarla (o sacarla del archivo). Sus movimientos se quedan. */
    public function archive(Request $request, Account $account)
    {
        $this->authorize('update', $account);
        $account->archived_at = $account->archived_at ? null : now();
        $account->save();
        $mensaje = $account->archived_at ? 'Cuenta archivada.' : 'Cuenta activa otra vez.';

        return $request->wantsJson()
            ? response()->json(['cuenta' => $this->cuentas->json($account), 'mensaje' => $mensaje])
            : redirect()->route('finanzas.cuentas.show', $account)->with('success', $mensaje);
    }

    /** Escribes el saldo real y la diferencia se registra sola (rendimiento en cuentas a la vista, ajuste en las demás). */
    public function reconcile(Request $request, Account $account, UserClock $reloj)
    {
        $this->authorize('update', $account);
        $request->validate(
            ['balance' => ['required', Monto::regla(false, true)], 'occurred_on' => ['nullable', 'date_format:Y-m-d']],
            [],
            ['balance' => 'saldo real'],
        );

        $real = Dinero::aCentavos($request->input('balance'));
        // En deudas escribes lo que debes (positivo)
        if ($account->isDebt()) {
            $real = -abs($real);
        }
        $movimiento = $this->ledger->conciliar($account, $real, $request->input('occurred_on') ?: $reloj->todayString());
        $mensaje = $movimiento
            ? 'Saldo conciliado: '.Dinero::formato($movimiento->amount_cents, true).($movimiento->type === 'interest' ? ' de rendimiento.' : ' de ajuste.')
            : 'El saldo ya cuadraba.';

        return $request->wantsJson()
            ? response()->json(['cuenta' => $this->cuentas->json($account->fresh()), 'mensaje' => $mensaje])
            : redirect()->route('finanzas.cuentas.show', $account)->with('success', $mensaje);
    }

    private function mes(?string $texto, $hoy)
    {
        if ($texto && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $texto, $m)) {
            $mes = $hoy->setDate((int) $m[1], (int) $m[2], 1);

            return $mes->format('Y-m') > $hoy->format('Y-m') ? $hoy->startOfMonth() : $mes;
        }

        return $hoy->startOfMonth();
    }
}
