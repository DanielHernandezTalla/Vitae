<?php

namespace Modules\Tareas\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Tareas\Entities\Task;
use Modules\Tareas\Http\Requests\GuardarTareaRequest;
use Modules\Tareas\Services\Repeticion;
use Modules\Tareas\Services\TaskBoard;

/**
 * Tareas. Cada acción funciona como formulario normal (redirige) y como petición fetch de Alpine (responde JSON).
 * Las tareas de otros usuarios no existen para este controlador: BelongsToUser las filtra (404) y TaskPolicy lo confirma.
 */
class TaskController extends Controller
{
    public function __construct(private readonly TaskBoard $tablero, private readonly Repeticion $repeticion) {}

    public function index(): View
    {
        return view('tareas::index', [
            'tareas' => $this->tablero->tareas(),
            'grupos' => TaskBoard::GRUPOS,
            'hoy' => $this->tablero->hoy(),
            'manana' => $this->tablero->manana(),
        ]);
    }

    public function store(GuardarTareaRequest $request): JsonResponse|RedirectResponse
    {
        $tarea = Task::create($this->conFecha($request->validated()) + ['position' => $this->tablero->siguientePosicion()]);

        return $this->responder($request, $tarea, 'Pendiente agregado.', 201);
    }

    public function update(GuardarTareaRequest $request, Task $task): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $task);
        $task->fill($request->validated());
        if ($task->repeat && ! $task->due_date) {
            $task->due_date = $this->tablero->hoy();
        }
        $task->save();

        return $this->responder($request, $task, 'Pendiente guardado.');
    }

    /** Completar o reabrir. */
    public function toggle(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $task);
        ['siguiente' => $siguiente, 'quitada' => $quitada] = $this->repeticion->alternar($task);
        $mensaje = $task->completed_at ? 'Pendiente completado.' : 'Pendiente reabierto.';
        if ($siguiente) {
            $mensaje = '¡Listo! La siguiente queda para '.$this->repeticion->cuando($siguiente->due_date->toImmutable()).'.';
        }

        return $request->wantsJson()
            ? response()->json([
                'tarea' => $this->tablero->json($task->fresh()),
                'siguiente' => $siguiente ? $this->tablero->json($siguiente->fresh()) : null,
                'quitada' => $quitada,
                'mensaje' => $mensaje,
            ])
            : redirect()->route('tareas.index')->with('success', $mensaje);
    }

    /** Borrado suave: se puede deshacer con restore. */
    public function destroy(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $task);
        $task->delete();

        return $request->wantsJson()
            ? response()->json(['id' => $task->id, 'borrada' => true])
            : back()->with('success', 'Pendiente borrado.');
    }

    public function restore(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $task = Task::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $task);
        $task->restore();

        return $this->responder($request, $task, 'Pendiente recuperado.');
    }

    /** Orden manual: ids en el orden nuevo (los de un grupo). Solo se mueven las tareas del usuario. */
    public function reorder(Request $request): JsonResponse|RedirectResponse
    {
        $ids = $request->validate([
            'ids' => 'required|array|max:500',
            'ids.*' => 'integer',
        ])['ids'];

        $propias = Task::whereIn('id', $ids)->pluck('position', 'id');
        $desde = (int) $propias->min();

        DB::transaction(function () use ($ids, $propias, $desde) {
            // Posiciones seguidas desde la más baja del grupo; las de otros usuarios ni se encuentran
            $i = 0;
            foreach (array_unique($ids) as $id) {
                if ($propias->has($id)) {
                    Task::whereKey($id)->update(['position' => $desde + $i++]);
                }
            }
        });

        return $request->wantsJson() ? response()->json(['ok' => true]) : back();
    }

    /** Borra (suave) todas las completadas. */
    public function clearCompleted(Request $request): JsonResponse|RedirectResponse
    {
        $borradas = Task::whereNotNull('completed_at')->get()->each->delete()->count();

        return $request->wantsJson()
            ? response()->json(['borradas' => $borradas])
            : back()->with('success', 'Completadas borradas.');
    }

    /** Una tarea que se repite necesita fecha: si no trae, es para hoy. */
    private function conFecha(array $datos): array
    {
        if (! empty($datos['repeat']) && empty($datos['due_date'])) {
            $datos['due_date'] = $this->tablero->hoy();
        }

        return $datos;
    }

    private function responder(Request $request, Task $tarea, string $mensaje, int $estado = 200): JsonResponse|RedirectResponse
    {
        return $request->wantsJson()
            ? response()->json(['tarea' => $this->tablero->json($tarea->fresh())], $estado)
            : redirect()->route('tareas.index')->with('success', $mensaje);
    }
}
