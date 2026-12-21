<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use App\Support\Dinero;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\FixedExpense;
use Modules\Finanzas\Http\Requests\Monto;
use Modules\Finanzas\Services\Cuentas;
use Modules\Finanzas\Services\GastosFijos;

/** Gastos fijos (fase R4): el mes en curso con su calendario, agregar o cambiar uno, y confirmar o deshacer el pago. */
class FijoController extends Controller
{
    /** Cuentas de donde puede salir un gasto fijo. */
    private const TIPOS = ['cash', 'bank', 'demand_yield', 'credit_card'];

    public function __construct(private readonly GastosFijos $fijos, private readonly UserClock $reloj) {}

    public function index()
    {
        return view('finanzas::fijos.index', [
            'm' => $this->fijos->mes(),
            'catalogo' => [
                'cuentas' => app(Cuentas::class)->activas()->whereIn('kind', self::TIPOS)
                    ->map(fn (Account $c) => ['id' => $c->id, 'nombre' => $c->name])->values()->all(),
                'categorias' => Category::active()->where('type', 'expense')->orderBy('position')->orderBy('name')->get()
                    ->map(fn (Category $c) => ['id' => $c->id, 'nombre' => trim($c->icon.' '.$c->name)])->all(),
            ],
            'hoy' => $this->reloj->today()->day,
        ]);
    }

    public function store(Request $request)
    {
        $fijo = FixedExpense::create($this->datos($request));
        if ($request->boolean('ya_pagado')) {
            $this->fijos->marcar($fijo, $this->reloj->today());
        }

        return $this->listo($request, 'Agregaste '.$fijo->name.'.', 201);
    }

    public function update(Request $request, FixedExpense $fixed)
    {
        $this->authorize('update', $fixed);
        $fixed->update($this->datos($request));

        return $this->listo($request, 'Guardaste '.$fixed->name.'.');
    }

    public function destroy(Request $request, FixedExpense $fixed)
    {
        $this->authorize('delete', $fixed);
        $fixed->delete();

        return $this->listo($request, 'Quitaste '.$fixed->name.'. Los pagos que anotaste siguen en tus movimientos.');
    }

    public function pagar(Request $request, FixedExpense $fixed)
    {
        $this->authorize('update', $fixed);
        $this->fijos->pagar($fixed);

        return $this->listo($request, $fixed->name.': pago guardado.', 200, route('finanzas.fijos.deshacer', $fixed));
    }

    public function deshacer(Request $request, FixedExpense $fixed)
    {
        $this->authorize('update', $fixed);
        $this->fijos->deshacer($fixed);

        return $this->listo($request, $fixed->name.' vuelve a estar pendiente.');
    }

    private function datos(Request $request): array
    {
        $usuario = $request->user()->id;
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'amount' => ['required', Monto::regla()],
            'day_of_month' => ['required', 'integer', 'between:1,31'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $usuario)->whereNull('archived_at')->whereIn('kind', self::TIPOS)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('user_id', $usuario)->where('type', 'expense')],
        ], [
            'account_id.exists' => 'Elige la cuenta o tarjeta de donde sale.',
            'category_id.exists' => 'Elige una categoría de gasto.',
            'day_of_month.between' => 'Elige un día del 1 al 31.',
        ], ['name' => 'nombre', 'amount' => 'monto', 'day_of_month' => 'día', 'account_id' => 'cuenta', 'category_id' => 'categoría']);

        return [
            'name' => trim($datos['name']),
            'amount_cents' => Dinero::aCentavos($datos['amount']),
            'day_of_month' => (int) $datos['day_of_month'],
            'account_id' => (int) $datos['account_id'],
            'category_id' => (int) $datos['category_id'],
        ];
    }

    private function listo(Request $request, string $mensaje, int $estado = 200, ?string $deshacer = null)
    {
        return $request->wantsJson()
            ? response()->json(['mensaje' => $mensaje, 'deshacer' => $deshacer], $estado)
            : redirect()->route('finanzas.fijos')->with('success', $mensaje);
    }
}
