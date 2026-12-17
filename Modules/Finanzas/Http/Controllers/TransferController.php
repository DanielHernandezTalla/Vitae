<?php

namespace Modules\Finanzas\Http\Controllers;

use Modules\Finanzas\Services\Apartados;
use App\Http\Controllers\Controller;
use App\Support\Dinero;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Modules\Finanzas\Entities\Transaction;
use Modules\Finanzas\Http\Requests\GuardarTransferenciaRequest;
use Modules\Finanzas\Services\Creditos;
use Modules\Finanzas\Services\Ledger;

/** Transferencias y pagos de tarjeta o crédito: se crean, cambian y borran como grupo (transfer_group). */
class TransferController extends Controller
{
    public function __construct(private readonly Ledger $ledger, private readonly Creditos $creditos) {}

    public function store(GuardarTransferenciaRequest $request)
    {
        app(Apartados::class)->asegurarSalida($request->de(), $request->centavos());
        $intereses = $this->intereses($request);
        $grupo = $this->ledger->transferencia(
            $request->de(), $request->a(), $request->centavos(), $request->input('occurred_on'), $request->nota(), $intereses
        );
        $mensaje = $request->a()->isDebt() ? 'Pago guardado.'.$this->detalle($request, $intereses) : 'Transferencia guardada.';

        return $request->wantsJson()
            ? response()->json(['grupo' => $grupo, 'mensaje' => $mensaje], 201)
            : redirect()->route('finanzas.cuentas.show', $request->de())->with('success', $mensaje);
    }

    public function update(GuardarTransferenciaRequest $request, string $group)
    {
        $this->filas($group);
        $intereses = $this->intereses($request, $group);
        $this->ledger->rehacerTransferencia(
            $group, $request->de(), $request->a(), $request->centavos(), $request->input('occurred_on'), $request->nota(), $intereses
        );
        $mensaje = $request->a()->isDebt() ? 'Pago guardado.'.$this->detalle($request, $intereses) : 'Transferencia guardada.';

        return $request->wantsJson()
            ? response()->json(['grupo' => $group, 'mensaje' => $mensaje])
            : redirect()->route('finanzas.cuentas.show', $request->de())->with('success', 'Transferencia guardada.');
    }

    public function destroy(Request $request, string $group)
    {
        $this->filas($group);
        $this->ledger->borrarGrupo($group);

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Transferencia borrada.', 'deshacer' => route('finanzas.transferencias.restaurar', $group)])
            : back()->with('success', 'Transferencia borrada.');
    }

    public function restore(Request $request, string $group)
    {
        $filas = $this->filas($group, true);
        $this->ledger->restaurar($filas->first());

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Transferencia recuperada.'])
            : back()->with('success', 'Transferencia recuperada.');
    }

    /** Intereses escritos o, si dio lo que debe ahora según el banco, los que resultan de ese saldo. */
    private function intereses(GuardarTransferenciaRequest $request, ?string $grupo = null): int
    {
        $debe = $request->debeDespues();

        return $debe === null
            ? $request->intereses()
            : $this->creditos->separar($request->a(), $request->centavos(), $debe, $request->input('occurred_on'), $grupo)['interes'];
    }

    private function detalle(GuardarTransferenciaRequest $request, int $intereses): string
    {
        return $request->debeDespues() === null ? ''
            : ' Capital '.Dinero::formato($request->centavos() - $intereses).' · intereses '.Dinero::formato($intereses).'.';
    }

    /** Las filas del grupo, solo si son del usuario (el scope por usuario ya filtra: si no hay, 404). */
    private function filas(string $group, bool $borradas = false): Collection
    {
        abort_unless(preg_match('/^[0-9a-fA-F-]{36}$/', $group), 404);
        $filas = ($borradas ? Transaction::onlyTrashed() : Transaction::query())->where('transfer_group', $group)->get();
        abort_if($filas->isEmpty(), 404);
        $filas->each(fn ($t) => $this->authorize('update', $t));

        return $filas;
    }
}
