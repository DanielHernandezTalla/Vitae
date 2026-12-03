<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use App\Support\Dinero;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Security;
use Modules\Finanzas\Entities\SecurityPrice;
use Modules\Finanzas\Entities\StockTrade;
use Modules\Finanzas\Entities\Transaction;
use Modules\Finanzas\Http\Requests\Monto;
use Modules\Finanzas\Services\Portfolio;

/**
 * Acciones y ETFs: posiciones y resultado total, detalle con operaciones y gráfica de precios, instrumentos, compras y
 * ventas, dividendos y la captura de precios de todas las posiciones a la vez.
 */
class PortfolioController extends Controller
{
    public function __construct(private readonly Portfolio $portafolio) {}

    public function index(UserClock $reloj)
    {
        return view('finanzas::acciones.index', $this->portafolio->resumen() + [
            'casas' => Account::active()->where('kind', 'brokerage')->orderBy('name')->get(),
            'instrumentos' => Security::orderBy('ticker')->get(),
            'hoy' => $reloj->todayString(),
        ]);
    }

    public function show(Security $security, UserClock $reloj)
    {
        $this->authorize('view', $security);
        $resumen = $this->portafolio->resumen();
        $posicion = collect($resumen['posiciones'])->firstWhere('id', $security->id);

        return view('finanzas::acciones.show', [
            'instrumento' => $security,
            'posicion' => $posicion,
            'operaciones' => $this->portafolio->operaciones($security),
            'dividendos' => Transaction::with('account')->where('type', 'dividend')->where('security_id', $security->id)
                ->orderByDesc('occurred_on')->get(),
            'precios' => SecurityPrice::where('security_id', $security->id)->orderBy('priced_on')->get(),
            'casas' => Account::active()->where('kind', 'brokerage')->orderBy('name')->get(),
            'instrumentos' => Security::orderBy('ticker')->get(),
            'hoy' => $reloj->todayString(),
        ]);
    }

    // ---------- Instrumentos ----------

    public function storeSecurity(Request $request)
    {
        $request->merge(['ticker' => mb_strtoupper(trim((string) $request->input('ticker')))]);
        $datos = $request->validate([
            'ticker' => ['required', 'string', 'max:20', Rule::unique('securities', 'ticker')->where('user_id', $request->user()->id)],
            'name' => ['required', 'string', 'max:100'],
            'kind' => ['required', Rule::in(array_keys(Security::TIPOS))],
        ], ['ticker.unique' => 'Ya tienes ese instrumento.'], ['ticker' => 'clave', 'name' => 'nombre', 'kind' => 'tipo']);

        $instrumento = Security::create($datos);

        return $request->wantsJson()
            ? response()->json(['instrumento' => $instrumento, 'mensaje' => 'Instrumento agregado.'], 201)
            : redirect()->route('finanzas.acciones.show', $instrumento)->with('success', 'Instrumento agregado.');
    }

    // ---------- Compras y ventas ----------

    public function storeTrade(Request $request)
    {
        [$bolsa, $instrumento] = $this->validarOperacion($request);
        $operacion = $this->portafolio->operar(
            $bolsa, $instrumento, $request->input('side'),
            Dinero::decimal($request->input('quantity'), 6), Dinero::decimal($request->input('price'), 4),
            Dinero::aCentavos($request->input('commission')) ?? 0, $request->input('traded_on'),
        );

        return $this->respuestaOperacion($request, $operacion, $operacion->side === 'buy' ? 'Compra guardada.' : 'Venta guardada.', 201);
    }

    public function updateTrade(Request $request, StockTrade $trade)
    {
        $this->authorize('update', $trade);
        [$bolsa, $instrumento] = $this->validarOperacion($request);
        $operacion = $this->portafolio->operar(
            $bolsa, $instrumento, $request->input('side'),
            Dinero::decimal($request->input('quantity'), 6), Dinero::decimal($request->input('price'), 4),
            Dinero::aCentavos($request->input('commission')) ?? 0, $request->input('traded_on'), $trade,
        );

        return $this->respuestaOperacion($request, $operacion, 'Operación guardada.');
    }

    public function destroyTrade(Request $request, StockTrade $trade)
    {
        $this->authorize('delete', $trade);
        $instrumento = $trade->security;
        $this->portafolio->borrar($trade);

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Operación borrada.'])
            : redirect()->route('finanzas.acciones.show', $instrumento)->with('success', 'Operación borrada.');
    }

    private function validarOperacion(Request $request): array
    {
        $usuario = $request->user()->id;
        $request->validate([
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $usuario)->where('kind', 'brokerage')],
            'security_id' => ['required', 'integer', Rule::exists('securities', 'id')->where('user_id', $usuario)],
            'side' => ['required', Rule::in(['buy', 'sell'])],
            'quantity' => ['required', $this->reglaDecimal(6, true)],
            'price' => ['required', $this->reglaDecimal(4, false)],
            'commission' => ['nullable', Monto::regla(false)],
            'traded_on' => ['required', 'date_format:Y-m-d'],
        ], ['account_id.exists' => 'Elige una de tus casas de bolsa.'], [
            'account_id' => 'casa de bolsa', 'security_id' => 'instrumento', 'side' => 'operación', 'quantity' => 'títulos',
            'price' => 'precio', 'commission' => 'comisión', 'traded_on' => 'fecha',
        ]);

        return [Account::findOrFail($request->integer('account_id')), Security::findOrFail($request->integer('security_id'))];
    }

    private function respuestaOperacion(Request $request, StockTrade $operacion, string $mensaje, int $estado = 200)
    {
        return $request->wantsJson()
            ? response()->json(['operacion' => $operacion, 'mensaje' => $mensaje], $estado)
            : redirect()->route('finanzas.acciones.show', $operacion->security_id)->with('success', $mensaje);
    }

    // ---------- Dividendos ----------

    public function storeDividend(Request $request)
    {
        $usuario = $request->user()->id;
        $request->validate([
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $usuario)->where('kind', 'brokerage')],
            'security_id' => ['required', 'integer', Rule::exists('securities', 'id')->where('user_id', $usuario)],
            'amount' => ['required', Monto::regla()],
            'occurred_on' => ['required', 'date_format:Y-m-d'],
        ], [], ['account_id' => 'casa de bolsa', 'security_id' => 'instrumento', 'amount' => 'monto', 'occurred_on' => 'fecha']);

        $instrumento = Security::findOrFail($request->integer('security_id'));
        $this->portafolio->dividendo(Account::findOrFail($request->integer('account_id')), $instrumento,
            Dinero::aCentavos($request->input('amount')), $request->input('occurred_on'));

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Dividendo guardado.'], 201)
            : redirect()->route('finanzas.acciones.show', $instrumento)->with('success', 'Dividendo guardado.');
    }

    // ---------- Precios ----------

    public function prices(UserClock $reloj)
    {
        return view('finanzas::acciones.precios', $this->portafolio->resumen() + ['hoy' => $reloj->todayString()]);
    }

    /** Guarda de una vez los precios escritos (los vacíos se ignoran). */
    public function storePrices(Request $request)
    {
        $request->validate([
            'priced_on' => ['required', 'date_format:Y-m-d'],
            'prices' => ['required', 'array'],
            'prices.*' => ['nullable', $this->reglaDecimal(4, true)],
        ], [], ['priced_on' => 'fecha', 'prices.*' => 'precio']);

        $guardados = 0;
        foreach ($request->input('prices', []) as $id => $precio) {
            if ($precio === null || trim((string) $precio) === '') {
                continue;
            }
            $instrumento = Security::find($id);
            if ($instrumento) {
                $this->portafolio->precio($instrumento, Dinero::decimal($precio, 4), $request->input('priced_on'));
                $guardados++;
            }
        }
        $mensaje = $guardados ? ($guardados === 1 ? 'Precio guardado.' : "{$guardados} precios guardados.") : 'No escribiste ningún precio.';

        return $request->wantsJson()
            ? response()->json(['guardados' => $guardados, 'mensaje' => $mensaje])
            : redirect()->route('finanzas.acciones')->with('success', $mensaje);
    }

    private function reglaDecimal(int $escala, bool $positivo): \Closure
    {
        return function (string $atributo, mixed $valor, \Closure $falla) use ($escala, $positivo) {
            $numero = Dinero::decimal($valor, $escala);
            if ($numero === null) {
                $falla('Escribe un número válido, por ejemplo 12.5.');
            } elseif ($positivo && BigDecimal::of($numero)->isLessThanOrEqualTo(0)) {
                $falla('Escribe un número mayor a cero.');
            }
        };
    }
}
