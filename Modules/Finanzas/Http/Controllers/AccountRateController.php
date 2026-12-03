<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Dinero;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\AccountRate;

/** Tasas de una cuenta a la vista: registrar la nueva desde la fecha que diga la institución, o quitar una. */
class AccountRateController extends Controller
{
    public function store(Request $request, Account $account)
    {
        $this->authorize('update', $account);
        abort_unless($account->kind === 'demand_yield', 404);
        $request->validate([
            'rate' => ['required', function ($a, $v, $falla) {
                $tasa = Dinero::tasa($v);
                if ($tasa === null || BigDecimal::of($tasa)->isLessThanOrEqualTo(0) || BigDecimal::of($tasa)->isGreaterThanOrEqualTo(1)) {
                    $falla('Escribe la tasa anual en porcentaje, por ejemplo 9.5.');
                }
            }],
            'effective_from' => ['required', 'date_format:Y-m-d'],
        ], [], ['rate' => 'tasa', 'effective_from' => 'vigente desde']);

        // Una tasa por fecha: registrar otra el mismo día la reemplaza
        AccountRate::updateOrCreate(
            ['account_id' => $account->id, 'effective_from' => $request->input('effective_from')],
            ['annual_rate' => Dinero::tasa($request->input('rate'))],
        );

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Tasa guardada.'], 201)
            : redirect()->route('finanzas.cuentas.show', $account)->with('success', 'Tasa guardada.');
    }

    public function destroy(Request $request, Account $account, AccountRate $rate)
    {
        $this->authorize('update', $account);
        abort_unless((int) $rate->account_id === $account->id, 404);
        $rate->delete();

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Tasa quitada.'])
            : redirect()->route('finanzas.cuentas.show', $account)->with('success', 'Tasa quitada.');
    }
}
