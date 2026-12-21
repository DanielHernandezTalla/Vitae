<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Dinero;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\CategoryBudget;
use Modules\Finanzas\Http\Requests\Monto;
use Modules\Finanzas\Services\Presupuesto;

/** Presupuesto por categoría: el de hoy, cambiarlo o quitarlo, y su historial (fase R4). */
class PresupuestoController extends Controller
{
    public function __construct(private readonly Presupuesto $presupuesto) {}

    public function index()
    {
        return view('finanzas::presupuesto.index', [
            'p' => $this->presupuesto->actual(),
            'historial' => $this->presupuesto->historial(),
        ]);
    }

    public function historial(Request $request)
    {
        $h = $this->presupuesto->historial();
        $claves = array_column($h['meses'], 'clave');
        $pasados = array_values(array_filter($h['meses'], fn ($m) => ! $m['va']));
        $elegido = in_array($request->query('mes'), $claves, true)
            ? $request->query('mes')
            : (end($pasados)['clave'] ?? end($claves) ?: null);

        return view('finanzas::presupuesto.historial', ['h' => $h, 'elegido' => $elegido]);
    }

    public function update(Request $request, Category $category)
    {
        $this->authorize('update', $category);
        abort_unless($category->type === 'expense', 404);
        $datos = $request->validate([
            'period' => ['required', Rule::in(array_keys(CategoryBudget::PERIODOS))],
            'amount' => ['required', Monto::regla()],
        ], [], ['period' => 'periodo', 'amount' => 'monto']);

        $centavos = Dinero::aCentavos($datos['amount']);
        $this->presupuesto->fijar($category, $datos['period'], $centavos);
        $mensaje = 'Presupuesto de '.$category->name.': '.Dinero::formato($centavos).' '.Presupuesto::TEXTOS[$datos['period']][3].'.';

        return $request->wantsJson()
            ? response()->json(['mensaje' => $mensaje])
            : redirect()->route('finanzas.presupuesto')->with('success', $mensaje);
    }

    public function destroy(Request $request, Category $category)
    {
        $this->authorize('update', $category);
        $actual = collect($this->presupuesto->actual()['items'])->firstWhere('id', $category->id);
        $this->presupuesto->fijar($category, $actual['periodo'] ?? 'month', 0);
        $mensaje = $category->name.' ya no tiene presupuesto.';

        return $request->wantsJson()
            ? response()->json(['mensaje' => $mensaje])
            : redirect()->route('finanzas.presupuesto')->with('success', $mensaje);
    }
}
