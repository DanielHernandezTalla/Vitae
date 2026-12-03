<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use App\Support\Dinero;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\TermDeposit;
use Modules\Finanzas\Http\Requests\Monto;
use Modules\Finanzas\Services\TermDeposits;

/** Inversiones a plazo: lista (por liquidar, por cobrar, vivas e historial), detalle, crear, cobrar, liquidar y borrar. */
class TermDepositController extends Controller
{
    public function __construct(private readonly TermDeposits $plazos) {}

    public function index(UserClock $reloj)
    {
        $this->plazos->refrescarEstados();
        $todas = TermDeposit::with('account')->orderBy('matures_on')->get()->map(fn ($i) => $this->plazos->json($i));

        return view('finanzas::plazos.index', [
            'porLiquidar' => $todas->where('estado', 'matured')->values()->all(),
            'porCobrar' => $todas->filter(fn ($i) => $i['mensual']['porCobrar'] ?? false)->values()->all(),
            'vivas' => $todas->where('estado', 'active')->values()->all(),
            'liquidadas' => $todas->where('estado', 'settled')->sortByDesc('liquidada')->values()->all(),
            'instituciones' => Account::active()->where('kind', 'fixed_term')->orderBy('name')->get(),
            'cuentas' => Account::active()->orderBy('name')->get(),
            'hoy' => $reloj->todayString(),
        ]);
    }

    public function show(TermDeposit $deposit, UserClock $reloj)
    {
        $this->authorize('view', $deposit);
        $this->plazos->refrescarEstados();
        $deposit->refresh();

        return view('finanzas::plazos.show', [
            'inversion' => $deposit,
            'datos' => $this->plazos->json($deposit),
            'cobros' => $this->plazos->cobros($deposit),
            'renovaciones' => TermDeposit::where('renewed_from_id', $deposit->id)->get(),
            'cuentas' => Account::active()->orderBy('name')->get(),
            'hoy' => $reloj->todayString(),
        ]);
    }

    public function store(Request $request)
    {
        $suyas = Rule::exists('accounts', 'id')->where('user_id', $request->user()->id);
        $request->validate([
            'account_id' => ['required', 'integer', (clone $suyas)->where('kind', 'fixed_term')],
            'from_account_id' => ['nullable', 'integer', $suyas],
            'name' => ['nullable', 'string', 'max:60'],
            'principal' => ['required', Monto::regla()],
            'rate' => ['required', $this->reglaTasa()],
            'started_on' => ['required', 'date_format:Y-m-d'],
            'term_days' => ['required', 'integer', 'between:1,3650'],
            'payout' => ['required', Rule::in(array_keys(TermDeposit::PAGOS))],
        ], ['account_id.exists' => 'Elige una de tus cuentas de inversión a plazo.'], $this->atributos());

        $inversion = $this->plazos->crear(
            Account::findOrFail($request->integer('account_id')),
            Dinero::aCentavos($request->input('principal')),
            Dinero::tasa($request->input('rate')),
            $request->input('started_on'),
            $request->integer('term_days'),
            $request->input('payout'),
            $request->filled('name') ? trim($request->input('name')) : null,
            $request->filled('from_account_id') ? Account::findOrFail($request->integer('from_account_id')) : null,
        );

        return $this->respuesta($request, $inversion, 'Inversión creada.', 201);
    }

    /** Interés mensual real que te depositaron. */
    public function collect(Request $request, TermDeposit $deposit, UserClock $reloj)
    {
        $this->authorize('update', $deposit);
        $request->validate([
            'interest' => ['required', Monto::regla()],
            'occurred_on' => ['required', 'date_format:Y-m-d'],
            'to_account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', $request->user()->id)],
        ], [], $this->atributos());

        $this->plazos->cobrarMensual(
            $deposit,
            Dinero::aCentavos($request->input('interest')),
            $request->input('occurred_on'),
            $request->filled('to_account_id') ? Account::findOrFail($request->integer('to_account_id')) : null,
        );

        return $this->respuesta($request, $deposit, 'Interés cobrado.');
    }

    /** Liquidar: interés neto real y qué hacer con el dinero (reinvertir, dejarlo o transferirlo). */
    public function settle(Request $request, TermDeposit $deposit)
    {
        $this->authorize('update', $deposit);
        $destino = $request->input('destino');
        $reinvierte = in_array($destino, ['reinvertir_capital', 'reinvertir_todo'], true);
        $request->validate([
            'interest' => ['required', Monto::regla(false)],
            'occurred_on' => ['required', 'date_format:Y-m-d'],
            'destino' => ['required', Rule::in(['disponible', 'transferir', 'reinvertir_capital', 'reinvertir_todo'])],
            'to_account_id' => [$destino === 'transferir' ? 'required' : 'nullable', 'integer',
                Rule::exists('accounts', 'id')->where('user_id', $request->user()->id)],
            'rate' => [$reinvierte ? 'required' : 'nullable', $this->reglaTasa()],
            'term_days' => [$reinvierte ? 'required' : 'nullable', 'integer', 'between:1,3650'],
            'payout' => ['nullable', Rule::in(array_keys(TermDeposit::PAGOS))],
        ], [], $this->atributos());

        $nueva = $this->plazos->liquidar(
            $deposit,
            Dinero::aCentavos($request->input('interest')),
            $request->input('occurred_on'),
            $destino,
            $request->filled('to_account_id') ? Account::findOrFail($request->integer('to_account_id')) : null,
            $reinvierte ? [
                'tasa' => Dinero::tasa($request->input('rate')),
                'dias' => $request->integer('term_days'),
                'pago' => $request->input('payout') ?: $deposit->payout,
            ] : [],
        );

        $mensaje = $nueva ? 'Inversión liquidada y reinvertida.' : 'Inversión liquidada.';

        return $request->wantsJson()
            ? response()->json(['inversion' => $this->plazos->json($deposit->fresh()), 'nueva' => $nueva?->id, 'mensaje' => $mensaje])
            : redirect()->route('finanzas.plazos.show', $nueva ?? $deposit)->with('success', $mensaje);
    }

    public function destroy(Request $request, TermDeposit $deposit)
    {
        $this->authorize('delete', $deposit);
        $this->plazos->borrar($deposit);

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Inversión borrada.'])
            : redirect()->route('finanzas.plazos')->with('success', 'Inversión borrada.');
    }

    private function reglaTasa(): \Closure
    {
        return function (string $atributo, mixed $valor, \Closure $falla) {
            $tasa = Dinero::tasa($valor);
            if ($tasa === null || BigDecimal::of($tasa)->isLessThanOrEqualTo(0) || BigDecimal::of($tasa)->isGreaterThanOrEqualTo(1)) {
                $falla('Escribe la tasa anual en porcentaje, por ejemplo 10.5.');
            }
        };
    }

    private function atributos(): array
    {
        return [
            'account_id' => 'institución', 'from_account_id' => 'cuenta de origen', 'principal' => 'capital', 'rate' => 'tasa',
            'started_on' => 'fecha de inicio', 'term_days' => 'plazo', 'payout' => 'forma de pago', 'interest' => 'interés',
            'occurred_on' => 'fecha', 'to_account_id' => 'cuenta destino', 'destino' => 'qué hacer con el dinero',
        ];
    }

    private function respuesta(Request $request, TermDeposit $inversion, string $mensaje, int $estado = 200)
    {
        return $request->wantsJson()
            ? response()->json(['inversion' => $this->plazos->json($inversion->fresh()), 'mensaje' => $mensaje], $estado)
            : redirect()->route('finanzas.plazos.show', $inversion)->with('success', $mensaje);
    }
}
