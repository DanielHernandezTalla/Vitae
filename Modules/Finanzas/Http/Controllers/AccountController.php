<?php

namespace Modules\Finanzas\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Modules\Finanzas\Services\Apartados;
use App\Http\Controllers\Controller;
use App\Services\UserClock;
use App\Support\Dinero;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Transaction;
use Modules\Finanzas\Http\Requests\GuardarCuentaRequest;
use Modules\Finanzas\Http\Requests\Monto;
use Modules\Finanzas\Services\Creditos;
use Modules\Finanzas\Services\Cuentas;
use Modules\Finanzas\Services\Ledger;
use Modules\Finanzas\Services\TermDeposits;

/** Cuentas: lista por grupo, detalle con movimientos por mes, crear, editar, archivar y conciliar. */
class AccountController extends Controller
{
    public function __construct(private readonly Ledger $ledger, private readonly Cuentas $cuentas) {}

    public function index(UserClock $reloj)
    {
        $archivadas = Account::whereNotNull('archived_at')->orderBy('name')->get();

        return view('finanzas::cuentas.index', [
            'grupos' => $this->cuentas->grupos(),
            // Organizar (celular): todas las activas en el orden de la pila de Finanzas
            'orden' => Account::active()->orderBy('position')->orderBy('name')->get()
                ->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->name, 'tipo' => $c->kindLabel(), 'color' => $c->color, 'oculta' => (bool) $c->hidden_in_summary])
                ->values()->all(),
            'archivadas' => $archivadas->map(fn ($c) => $this->cuentas->json($c))->all(),
            'hoy' => $reloj->todayString(),
        ]);
    }

    /** Orden de las cuentas en Finanzas: ids en el orden nuevo (las que falten quedan después). */
    public function order(Request $request)
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'max:200'], 'ids.*' => ['integer']])['ids'];
        $cuentas = Account::whereIn('id', $ids)->get()->keyBy('id');
        abort_if($cuentas->count() !== count(array_unique($ids)), 404);
        DB::transaction(function () use ($ids, $cuentas) {
            foreach (array_values(array_unique($ids)) as $i => $id) {
                $cuentas[$id]->update(['position' => $i + 1]);
            }
        });

        return $request->wantsJson() ? response()->json(['mensaje' => 'Orden guardado.']) : back()->with('success', 'Orden guardado.');
    }

    /** Mostrar u ocultar una cuenta en la pila de Finanzas (sigue contando en el patrimonio). */
    public function visibility(Request $request, Account $account)
    {
        $this->authorize('update', $account);
        $oculta = $request->validate(['hidden' => ['required', 'boolean']])['hidden'];
        $account->update(['hidden_in_summary' => (bool) $oculta]);
        $mensaje = $oculta ? $account->name.' ya no sale en Finanzas.' : $account->name.' vuelve a salir en Finanzas.';

        return $request->wantsJson() ? response()->json(['mensaje' => $mensaje]) : back()->with('success', $mensaje);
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
            'rendimiento' => $account->kind === 'demand_yield' ? $this->rendimiento($account, $hoy) : null,
            'credito' => $account->kind === 'loan' ? app(Creditos::class)->resumen($account) : null,
            'apartados' => app(Apartados::class)->json($account),
            'inversiones' => $account->kind === 'fixed_term'
                ? $account->termDeposits()->with('account')->orderByRaw("CASE WHEN status = 'settled' THEN 1 ELSE 0 END")->orderBy('matures_on')->get()
                    ->map(fn ($i) => app(TermDeposits::class)->json($i, $hoy))->all()
                : [],
        ]);
    }

    /** Crédito: qué pasa si abonas de más una vez o en cada pago (solo calcula, no guarda nada). */
    public function simular(Request $request, Account $account, Creditos $creditos)
    {
        $this->authorize('view', $account);
        abort_unless($creditos->configurado($account), 404);
        $datos = $request->validate([
            'extra' => ['required', Monto::regla()],
            'modo' => ['required', 'in:una,cada'],
        ], [], ['extra' => 'abono extra', 'modo' => 'cuándo']);

        return response()->json($creditos->simular($account, Dinero::aCentavos($datos['extra']), $datos['modo']));
    }

    /**
     * Cuenta a la vista: tasa vigente, historial y lo que rinde con el saldo de hoy (saldo × tasa ÷ 365 al día; el mes,
     * por 30 días). Es una estimación: lo real llega al conciliar.
     */
    private function rendimiento(Account $cuenta, CarbonImmutable $hoy): array
    {
        $tasas = $cuenta->rates()->get();
        $vigente = $tasas->filter(fn ($t) => $t->effective_from->toDateString() <= $hoy->toDateString())->last();
        $diario = 0;
        if ($vigente && (int) $cuenta->balance_cents > 0) {
            $diario = BigDecimal::of((int) $cuenta->balance_cents)->multipliedBy((string) $vigente->annual_rate)
                ->dividedBy(365, 0, RoundingMode::HALF_UP)->toInt();
        }

        return [
            'vigente' => $vigente,
            'tasas' => $tasas->sortByDesc('effective_from')->values(),
            'diario' => $diario,
            'mes' => $diario * 30,
        ];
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
        app(Apartados::class)->asegurarSaldo($account, $real);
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
