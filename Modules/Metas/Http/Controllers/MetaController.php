<?php

namespace Modules\Metas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use App\Support\Dinero;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\AccountPocket;
use Modules\Finanzas\Http\Requests\Monto;
use Modules\Metas\Entities\Goal;
use Modules\Metas\Entities\GoalStep;
use Modules\Metas\Services\Metas;
use Modules\Rutina\Entities\Habit;

/** Metas (fase R5): lista, detalle, agregar o cambiar una meta, sumar avance a mano y sus pasos. */
class MetaController extends Controller
{
    public function __construct(private readonly Metas $metas, private readonly UserClock $reloj) {}

    public function index()
    {
        return view('metas::index', ['lista' => $this->metas->lista(), 'opciones' => $this->metas->opciones()]);
    }

    public function show(Goal $goal)
    {
        $this->authorize('view', $goal);

        return view('metas::show', ['m' => $this->metas->json($goal->load('steps')), 'opciones' => $this->metas->opciones()]);
    }

    public function store(Request $request)
    {
        $datos = $this->datos($request);
        $pasos = collect(preg_split('/\R/', (string) $request->input('pasos')))->map(fn ($p) => mb_substr(trim($p), 0, 200))->filter()->take(50);

        $meta = DB::transaction(function () use ($datos, $pasos) {
            $meta = Goal::create($datos + ['starts_on' => $this->reloj->todayString(), 'position' => (int) Goal::max('position') + 1]);
            $pasos->values()->each(fn ($titulo, $i) => GoalStep::create(['goal_id' => $meta->id, 'title' => $titulo, 'position' => $i]));

            return $meta;
        });

        return $this->listo($request, $meta, 'Agregaste la meta '.$meta->name.'.', 201, route('metas.show', $meta));
    }

    public function update(Request $request, Goal $goal)
    {
        $this->authorize('update', $goal);
        $goal->update($this->datos($request, $goal));

        return $this->listo($request, $goal, 'Guardaste '.$goal->name.'.');
    }

    public function destroy(Request $request, Goal $goal)
    {
        $this->authorize('delete', $goal);
        $goal->delete();

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Quitaste la meta '.$goal->name.'.'])
            : redirect()->route('metas.index')->with('success', 'Quitaste la meta '.$goal->name.'.');
    }

    /** +1 o −1 en las que se avanzan a mano. */
    public function sumar(Request $request, Goal $goal)
    {
        $this->authorize('update', $goal);
        abort_unless($goal->kind === 'count', 422, 'Esta meta avanza sola.');
        $cambio = $request->validate(['cambio' => 'required|integer|in:-1,1'])['cambio'];
        $goal->update(['progress' => max(0, $goal->progress + (int) $cambio)]);

        $m = $this->metas->json($goal);
        $mensaje = $m['logrado'] && $cambio > 0 ? '¡Lo lograste! '.$goal->name.'.' : null;

        return $this->listo($request, $goal, $mensaje ?? 'Llevas '.$m['actual'].' de '.$m['meta'].'.');
    }

    public function storeStep(Request $request, Goal $goal)
    {
        $this->authorize('update', $goal);
        $titulo = trim($request->validate(['title' => 'required|string|max:200'], ['title.required' => 'Escribe el paso.'])['title']);
        GoalStep::create(['goal_id' => $goal->id, 'title' => $titulo, 'position' => (int) $goal->steps()->max('position') + 1]);

        return $this->listo($request, $goal->fresh(), 'Paso agregado.');
    }

    public function toggleStep(Request $request, Goal $goal, GoalStep $step)
    {
        $this->authorize('update', $goal);
        abort_unless((int) $step->goal_id === (int) $goal->id, 404);
        $step->update(['done_at' => $step->done_at ? null : now()]);

        $m = $this->metas->json($goal->fresh());
        $mensaje = $step->done_at && $m['logrado'] && $goal->kind === 'steps' ? '¡Lo lograste! '.$goal->name.'.' : ($step->done_at ? 'Paso hecho.' : 'Paso pendiente.');

        return $this->listo($request, $goal, $mensaje);
    }

    public function destroyStep(Request $request, Goal $goal, GoalStep $step)
    {
        $this->authorize('update', $goal);
        abort_unless((int) $step->goal_id === (int) $goal->id, 404);
        $step->delete();

        return $this->listo($request, $goal, 'Paso borrado.');
    }

    private function datos(Request $request, ?Goal $meta = null): array
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'icon' => ['nullable', 'string', 'max:16'],
            'kind' => ['required', Rule::in(array_keys(Goal::TIPOS))],
            'target' => ['exclude_unless:kind,count,habit', 'required', 'integer', 'between:1,100000'],
            'amount' => ['exclude_unless:kind,pocket', 'required', Monto::regla()],
            'pocket_id' => ['exclude_unless:kind,pocket', 'required', 'integer'],
            'habit_id' => ['exclude_unless:kind,habit', 'required', 'integer'],
            'due_on' => ['nullable', 'date_format:Y-m'],
        ], [
            'name.required' => 'Escribe qué quieres lograr.',
            'target.required' => 'Escribe a cuánto quieres llegar.',
            'amount.required' => 'Escribe cuánto quieres juntar.',
            'pocket_id.required' => 'Elige el apartado.',
            'habit_id.required' => 'Elige el paso de tu rutina.',
            'due_on.date_format' => 'Elige un mes válido.',
        ], ['name' => 'nombre', 'target' => 'meta', 'amount' => 'monto', 'due_on' => 'para cuándo']);

        // Ligar solo lo propio y solo con el permiso del módulo
        if ($datos['kind'] === 'pocket' && (! $request->user()->can('finanzas') || ! AccountPocket::find($datos['pocket_id']))) {
            throw ValidationException::withMessages(['pocket_id' => 'Elige uno de tus apartados.']);
        }
        if ($datos['kind'] === 'habit' && (! $request->user()->can('rutina') || ! Habit::find($datos['habit_id']))) {
            throw ValidationException::withMessages(['habit_id' => 'Elige un paso de tu rutina.']);
        }

        return [
            'name' => trim($datos['name']),
            'icon' => trim((string) ($datos['icon'] ?? '')) ?: '🎯',
            'kind' => $datos['kind'],
            'target' => in_array($datos['kind'], ['count', 'habit'], true) ? (int) $datos['target'] : null,
            'target_cents' => $datos['kind'] === 'pocket' ? Dinero::aCentavos($datos['amount']) : null,
            'pocket_id' => $datos['kind'] === 'pocket' ? (int) $datos['pocket_id'] : null,
            'habit_id' => $datos['kind'] === 'habit' ? (int) $datos['habit_id'] : null,
            'due_on' => ! empty($datos['due_on']) ? CarbonImmutable::createFromFormat('!Y-m', $datos['due_on'])->toDateString() : null,
        ] + ($meta && $meta->kind !== $datos['kind'] ? ['progress' => 0] : []);
    }

    private function listo(Request $request, Goal $meta, string $mensaje, int $estado = 200, ?string $ir = null)
    {
        return $request->wantsJson()
            ? response()->json(['mensaje' => $mensaje, 'meta' => $this->metas->json($meta->load('steps')), 'ir' => $ir], $estado)
            : redirect($ir ?? route('metas.show', $meta))->with('success', $mensaje);
    }
}
