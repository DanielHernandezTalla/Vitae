<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use Illuminate\Http\Request;
use Modules\Finanzas\Entities\Transaction;
use Modules\Finanzas\Http\Requests\GuardarMovimientoRequest;
use Modules\Finanzas\Services\Apartados;
use Modules\Finanzas\Services\Cuentas;
use Modules\Finanzas\Services\Ledger;
use Modules\Finanzas\Services\MoneySummary;
use Modules\Finanzas\Services\Presupuesto;

/** Movimientos: todos los del mes con su resumen por categoría, y gastos e ingresos (crear, editar, borrar). */
class TransactionController extends Controller
{
    public function __construct(private readonly Ledger $ledger, private readonly Cuentas $cuentas) {}

    public function index(UserClock $reloj, MoneySummary $resumen, ?string $month = null)
    {
        $hoy = $reloj->today();
        if ($month !== null) {
            abort_unless(preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $month, $m), 404);
            $mes = $hoy->setDate((int) $m[1], (int) $m[2], 1);
            if ($mes->format('Y-m') > $hoy->format('Y-m')) {
                return redirect()->route('finanzas.movimientos');
            }
        } else {
            $mes = $hoy->startOfMonth();
        }

        $movimientos = Transaction::with(['account', 'category'])
            ->whereBetween('occurred_on', [$mes->startOfMonth()->toDateString(), $mes->endOfMonth()->toDateString()])
            ->orderByDesc('occurred_on')->orderByDesc('id')->get()
            // Una transferencia se ve una vez (su fila de salida); la de intereses se queda como gasto
            ->reject(fn (Transaction $t) => $t->type === 'transfer' && $t->amount_cents > 0)
            ->values();

        return view('finanzas::movimientos.index', [
            'dias' => $this->cuentas->porDia($movimientos),
            'resumen' => $resumen->mes($mes),
            'mes' => $mes,
            'anterior' => $mes->subMonthNoOverflow()->format('Y-m'),
            'siguiente' => $mes->format('Y-m') < $hoy->format('Y-m') ? $mes->addMonthNoOverflow()->format('Y-m') : null,
            'hoy' => $hoy->toDateString(),
        ]);
    }

    public function store(GuardarMovimientoRequest $request)
    {
        $cuenta = $request->cuenta();
        if ($request->input('type') === 'expense') {
            app(Apartados::class)->asegurarSalida($cuenta, $request->centavos());
        }
        $movimiento = $request->input('type') === 'expense'
            ? $this->ledger->gasto($cuenta, $request->centavos(), $request->categoria(), $request->input('occurred_on'), $request->nota())
            : $this->ledger->ingreso($cuenta, $request->centavos(), $request->categoria(), $request->input('occurred_on'), $request->nota());

        $mensaje = $movimiento->type === 'expense'
            ? trim('Gasto guardado. '.app(Presupuesto::class)->avisoTrasGasto($movimiento->category_id, $movimiento->occurred_on->toDateString()))
            : 'Ingreso guardado.';

        return $this->respuesta($request, $movimiento, $mensaje, 201);
    }

    public function update(GuardarMovimientoRequest $request, Transaction $transaction)
    {
        $this->authorize('update', $transaction);
        $movimiento = $this->ledger->actualizar(
            $transaction, $request->cuenta(), $request->centavos(), $request->categoria(), $request->input('occurred_on'), $request->nota()
        );

        return $this->respuesta($request, $movimiento, 'Movimiento guardado.');
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        $this->authorize('delete', $transaction);
        $this->ledger->borrar($transaction);

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Movimiento borrado.', 'deshacer' => route('finanzas.movimientos.restaurar', $transaction->id)])
            : back()->with('success', 'Movimiento borrado.');
    }

    public function restore(Request $request, int $id)
    {
        $movimiento = Transaction::onlyTrashed()->findOrFail($id);
        $this->authorize('update', $movimiento);
        $this->ledger->restaurar($movimiento);

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Movimiento recuperado.'])
            : back()->with('success', 'Movimiento recuperado.');
    }

    private function respuesta(Request $request, Transaction $movimiento, string $mensaje, int $estado = 200)
    {
        $movimiento->load(['account', 'category']);

        return $request->wantsJson()
            ? response()->json([
                'movimiento' => $this->cuentas->movimiento($movimiento),
                'cuenta' => $this->cuentas->json($movimiento->account->fresh()),
                'mensaje' => $mensaje,
            ], $estado)
            : redirect()->route('finanzas.cuentas.show', $movimiento->account_id)->with('success', $mensaje);
    }
}
