<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use App\Support\Dinero;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\IncomeRule;
use Modules\Finanzas\Entities\IncomeSource;
use Modules\Finanzas\Entities\IncomeSplit;
use Modules\Finanzas\Entities\Transaction;
use Modules\Finanzas\Http\Requests\Monto;
use Modules\Finanzas\Services\Cuentas;
use Modules\Finanzas\Services\Reparto;

/**
 * Ingresos (fase R4): tus fuentes de ingreso, lo que falta por repartir, el reparto de cada fuente (porcentaje o
 * cantidad hacia una cuenta o un apartado) y aprobarlo. Formularios con redirect; JSON con wantsJson().
 */
class IngresoController extends Controller
{
    public function __construct(private readonly Reparto $reparto, private readonly UserClock $reloj) {}

    public function index(Request $request)
    {
        $hoy = $this->reloj->today();
        $pendientes = $this->reparto->porRepartir()->map(fn ($s) => $this->reparto->pendienteJson($s))->values()->all();
        $abrir = $request->integer('repartir') ?: null;

        $recientes = IncomeSplit::with(['transaction', 'source.category'])
            ->join('transactions', 'transactions.id', '=', 'income_splits.transaction_id')
            ->orderByDesc('transactions.occurred_on')->orderByDesc('income_splits.id')
            ->select('income_splits.*')->limit(8)->get()
            ->map(fn (IncomeSplit $s) => [
                'fuente' => $s->source->name,
                'icono' => $s->source->category?->icon,
                'color' => $s->source->category?->color,
                'monto' => (int) $s->transaction->amount_cents,
                'sub' => ucfirst($this->reparto->cuando($s->transaction->occurred_on->toDateString())).' · '.match (true) {
                    $s->status === 'pending' => 'por repartir',
                    $s->moves > 0 => 'repartido en '.$s->moves,
                    default => 'sin reparto',
                },
            ])->all();

        return view('finanzas::ingresos.index', [
            'mes' => (int) Transaction::where('type', 'income')
                ->whereBetween('occurred_on', [$hoy->startOfMonth()->toDateString(), $hoy->endOfMonth()->toDateString()])->sum('amount_cents'),
            'nombreMes' => $hoy->locale('es_MX')->isoFormat('MMMM'),
            'pendientes' => $pendientes,
            'abrir' => collect($pendientes)->contains('id', $abrir) ? $abrir : null,
            'fuentes' => $this->fuentes(),
            'recientes' => $recientes,
            'catalogo' => $this->catalogo(),
        ]);
    }

    public function show(IncomeSource $source)
    {
        $this->authorize('view', $source);
        $source->load(['account', 'category']);
        $base = (int) ($source->amount_cents ?? 0);

        return view('finanzas::ingresos.show', [
            'fuente' => $source,
            'propuesta' => $this->reparto->propuesta($source, $base),
            'base' => $base,
            'destinos' => $this->reparto->destinos(),
            'catalogo' => $this->catalogo(),
        ]);
    }

    public function store(Request $request)
    {
        $fuente = IncomeSource::create($this->datosFuente($request) + ['position' => (int) IncomeSource::max('position') + 1]);

        return $this->listo($request, 'Agregaste '.$fuente->name.'. Ahora dime a dónde va cada parte.', route('finanzas.ingresos.show', $fuente), 201);
    }

    public function update(Request $request, IncomeSource $source)
    {
        $this->authorize('update', $source);
        $source->update($this->datosFuente($request));

        return $this->listo($request, 'Guardaste '.$source->name.'.', route('finanzas.ingresos.show', $source));
    }

    public function destroy(Request $request, IncomeSource $source)
    {
        $this->authorize('delete', $source);
        $source->delete();

        return $this->listo($request, 'Quitaste '.$source->name.'. Sus ingresos siguen en tus movimientos.', route('finanzas.ingresos'));
    }

    public function storeRule(Request $request, IncomeSource $source)
    {
        $this->authorize('update', $source);
        IncomeRule::create($this->datosRegla($request, $source) + [
            'income_source_id' => $source->id,
            'position' => (int) $source->rules()->max('position') + 1,
        ]);

        return $this->listo($request, 'Destino agregado.', route('finanzas.ingresos.show', $source), 201);
    }

    public function updateRule(Request $request, IncomeRule $rule)
    {
        $this->authorize('update', $rule->source);
        $rule->update($this->datosRegla($request, $rule->source));

        return $this->listo($request, 'Reparto actualizado.', route('finanzas.ingresos.show', $rule->income_source_id));
    }

    public function destroyRule(Request $request, IncomeRule $rule)
    {
        $this->authorize('update', $rule->source);
        $rule->delete();

        return $this->listo($request, 'Destino quitado.', route('finanzas.ingresos.show', $rule->income_source_id));
    }

    public function approve(Request $request, IncomeSplit $split)
    {
        $this->authorize('update', $split->source);
        $datos = $request->validate(['reglas' => ['array'], 'reglas.*' => ['integer']]);
        $movimientos = $this->reparto->aprobar($split, $datos['reglas'] ?? []);
        $mensaje = $movimientos
            ? 'Reparto aprobado: '.$movimientos.($movimientos === 1 ? ' movimiento.' : ' movimientos.')
            : 'Listo, todo se queda en '.$split->transaction->account->name.'.';

        return $this->listo($request, $mensaje, route('finanzas.ingresos'));
    }

    /** Fuentes con su resumen para la lista. */
    private function fuentes(): array
    {
        return IncomeSource::with(['category', 'account'])->withCount('rules')->orderBy('position')->orderBy('name')->get()
            ->map(fn (IncomeSource $f) => [
                'id' => $f->id,
                'nombre' => $f->name,
                'icono' => $f->category?->icon,
                'color' => $f->category?->color,
                'monto' => $f->amount_cents,
                'sub' => IncomeSource::FRECUENCIAS[$f->frequency].' · '.($f->rules_count
                    ? $f->rules_count.($f->rules_count === 1 ? ' destino' : ' destinos')
                    : 'sin reparto'),
                'url' => route('finanzas.ingresos.show', $f),
            ])->all();
    }

    /** Cuentas donde puede entrar un ingreso (sin deudas ni plazos) y categorías de ingreso. */
    private function catalogo(): array
    {
        return [
            'cuentas' => app(Cuentas::class)->activas()->reject(fn (Account $c) => $c->isDebt() || $c->kind === 'fixed_term')
                ->map(fn (Account $c) => ['id' => $c->id, 'nombre' => $c->name])->values()->all(),
            'categorias' => Category::active()->where('type', 'income')->orderBy('position')->orderBy('name')->get()
                ->map(fn (Category $c) => ['id' => $c->id, 'nombre' => trim($c->icon.' '.$c->name)])->all(),
        ];
    }

    private function datosFuente(Request $request): array
    {
        $usuario = $request->user()->id;
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $usuario)->whereNull('archived_at')->whereIn('kind', ['cash', 'bank', 'demand_yield', 'brokerage'])],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('user_id', $usuario)->where('type', 'income')],
            'frequency' => ['required', Rule::in(array_keys(IncomeSource::FRECUENCIAS))],
            'amount' => ['nullable', Monto::regla()],
        ], [
            'account_id.exists' => 'Elige la cuenta donde te llega (efectivo, banco o inversión a la vista).',
            'category_id.exists' => 'Elige una categoría de ingreso.',
        ], ['name' => 'nombre', 'account_id' => 'cuenta', 'category_id' => 'categoría', 'frequency' => 'cada cuándo', 'amount' => 'monto']);

        return [
            'name' => trim($datos['name']),
            'account_id' => (int) $datos['account_id'],
            'category_id' => (int) $datos['category_id'],
            'frequency' => $datos['frequency'],
            'amount_cents' => filled($datos['amount'] ?? null) ? Dinero::aCentavos($datos['amount']) : null,
        ];
    }

    private function datosRegla(Request $request, IncomeSource $fuente): array
    {
        $datos = $request->validate([
            'destino' => ['required', 'string', 'max:30'],
            'kind' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'string', 'max:20'],
        ], [], ['destino' => 'destino', 'kind' => 'tipo', 'value' => 'cantidad']);

        [$cuenta, $apartado] = $this->reparto->destino($datos['destino']);
        if ($cuenta === (int) $fuente->account_id && ! $apartado) {
            throw ValidationException::withMessages(['destino' => 'Ahí es donde entra. Elige otra cuenta o un apartado.']);
        }

        $valor = trim(str_replace([',', '$', '%', ' '], '', $datos['value']));
        if ($datos['kind'] === 'percent') {
            if (! preg_match('/^\d{1,3}(\.\d{1,4})?$/', $valor) || (float) $valor <= 0 || (float) $valor > 100) {
                throw ValidationException::withMessages(['value' => 'Escribe un porcentaje entre 0 y 100.']);
            }

            return ['kind' => 'percent', 'percent' => $valor, 'amount_cents' => null, 'to_account_id' => $cuenta, 'to_pocket_id' => $apartado];
        }
        $centavos = Dinero::aCentavos($valor);
        if (! $centavos || $centavos <= 0) {
            throw ValidationException::withMessages(['value' => 'Escribe una cantidad mayor a cero.']);
        }

        return ['kind' => 'fixed', 'percent' => null, 'amount_cents' => $centavos, 'to_account_id' => $cuenta, 'to_pocket_id' => $apartado];
    }

    private function listo(Request $request, string $mensaje, string $url, int $estado = 200)
    {
        return $request->wantsJson()
            ? response()->json(['mensaje' => $mensaje, 'url' => $url], $estado)
            : redirect($url)->with('success', $mensaje);
    }
}
