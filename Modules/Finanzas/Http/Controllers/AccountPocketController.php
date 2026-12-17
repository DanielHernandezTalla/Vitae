<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Dinero;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\AccountPocket;
use Modules\Finanzas\Http\Requests\Monto;
use Modules\Finanzas\Services\Apartados;

/** Apartados de una cuenta: crear, renombrar, apartar, regresar y borrar. El saldo de la cuenta nunca cambia. */
class AccountPocketController extends Controller
{
    public function __construct(private readonly Apartados $apartados) {}

    public function store(Request $request, Account $account)
    {
        $this->authorize('update', $account);
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'icon' => ['nullable', Rule::in(Apartados::ICONOS)],
            'amount' => ['nullable', Monto::regla(false)],
        ], [], ['name' => 'nombre', 'amount' => 'monto']);

        $this->apartados->crear($account, $datos['name'], $datos['icon'] ?? null, (int) Dinero::aCentavos($datos['amount'] ?? '0'));

        return $this->responder($request, $account, 'Apartado creado.', 201);
    }

    public function update(Request $request, AccountPocket $pocket)
    {
        $this->authorize('update', $pocket->account);
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'icon' => ['nullable', Rule::in(Apartados::ICONOS)],
        ], [], ['name' => 'nombre']);
        $pocket->update(['name' => trim($datos['name']), 'icon' => $datos['icon'] ?? $pocket->icon]);

        return $this->responder($request, $pocket->account, 'Apartado guardado.');
    }

    /** direction = apartar (del disponible al apartado) o regresar (del apartado al disponible). */
    public function move(Request $request, AccountPocket $pocket)
    {
        $this->authorize('update', $pocket->account);
        $datos = $request->validate([
            'amount' => ['required', Monto::regla()],
            'direction' => ['required', 'in:apartar,regresar'],
        ], [], ['amount' => 'monto']);
        $centavos = (int) Dinero::aCentavos($datos['amount']);

        $datos['direction'] === 'apartar'
            ? $this->apartados->apartar($pocket, $centavos)
            : $this->apartados->regresar($pocket, $centavos);

        $mensaje = $datos['direction'] === 'apartar'
            ? Dinero::formato($centavos).' apartados en '.$pocket->name.'.'
            : Dinero::formato($centavos).' de vuelta al disponible.';

        return $this->responder($request, $pocket->account, $mensaje);
    }

    public function destroy(Request $request, AccountPocket $pocket)
    {
        $this->authorize('update', $pocket->account);
        $cuenta = $pocket->account;
        $pocket->delete();

        return $this->responder($request, $cuenta, 'Apartado borrado; su dinero volvió al disponible.');
    }

    private function responder(Request $request, Account $cuenta, string $mensaje, int $estado = 200)
    {
        return $request->wantsJson()
            ? response()->json(['apartados' => $this->apartados->json($cuenta->fresh()), 'mensaje' => $mensaje], $estado)
            : redirect()->route('finanzas.cuentas.show', $cuenta)->with('success', $mensaje);
    }
}
