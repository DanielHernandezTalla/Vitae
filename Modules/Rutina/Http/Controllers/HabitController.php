<?php

namespace Modules\Rutina\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Rutina\Entities\Habit;
use Modules\Rutina\Http\Requests\GuardarPasoRequest;
use Modules\Rutina\Services\RoutineBoard;

/**
 * Pasos de la rutina: crear, editar, marcar un día, archivar y ordenar. Responde JSON a Alpine y redirige sin JS.
 * Los pasos de otros usuarios no existen aquí (BelongsToUser → 404); DuenoPolicy es la segunda capa.
 */
class HabitController extends Controller
{
    public function __construct(private readonly RoutineBoard $rutina) {}

    public function store(GuardarPasoRequest $request): JsonResponse|RedirectResponse
    {
        $datos = $request->datos();
        $paso = Habit::create($datos + ['position' => $this->rutina->siguientePosicion($datos['block'])]);

        return $this->responder($request, $paso, 'Paso agregado.', 201);
    }

    public function update(GuardarPasoRequest $request, Habit $habit): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $habit);
        $datos = $request->datos();
        if (isset($datos['block']) && $datos['block'] !== $habit->block) {
            $datos['position'] = $this->rutina->siguientePosicion($datos['block']);
        }
        $habit->update($datos);

        return $this->responder($request, $habit, 'Paso guardado.');
    }

    /** Marcar o desmarcar un día (date en el cuerpo; hoy si no viene). */
    public function toggle(Request $request, Habit $habit): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $habit);
        $fecha = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? null;
        $dia = $this->rutina->reloj()->parse($fecha);

        $hecho = $this->rutina->alternar($habit, $dia);

        if (! $request->wantsJson()) {
            return back();
        }

        $lunes = $this->rutina->reloj()->mondayOf($dia);

        return response()->json([
            'id' => $habit->id,
            'fecha' => $dia->toDateString(),
            'hecho' => $hecho,
            // Lo marcado de ese paso en esa semana, para que la pantalla quede igual que el servidor
            'marcas' => $this->rutina->marcas($lunes, $lunes->addDays(6), collect([$habit]))[$habit->id] ?? [],
            'racha' => $this->rutina->racha($habit),
        ]);
    }

    /** Archivar o recuperar (el aviso "Deshacer" lo vuelve a llamar). */
    public function archive(Request $request, Habit $habit): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $habit);
        $habit->archived_at = $habit->archived_at ? null : now();
        $habit->save();

        return $request->wantsJson()
            ? response()->json(['paso' => $this->rutina->json($habit), 'archivado' => (bool) $habit->archived_at])
            : back()->with('success', $habit->archived_at ? 'Paso archivado.' : 'Paso recuperado.');
    }

    /** Orden dentro de un bloque: ids en el orden nuevo. Solo se mueven los pasos del usuario. */
    public function reorder(Request $request): JsonResponse|RedirectResponse
    {
        $ids = $request->validate(['ids' => 'required|array|max:200', 'ids.*' => 'integer'])['ids'];
        $propios = Habit::whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();

        DB::transaction(function () use ($ids, $propios) {
            $i = 1;
            foreach (array_unique(array_map('intval', $ids)) as $id) {
                if (in_array($id, $propios, true)) {
                    Habit::whereKey($id)->update(['position' => $i++]);
                }
            }
        });

        return $request->wantsJson() ? response()->json(['ok' => true]) : back();
    }

    private function responder(Request $request, Habit $paso, string $mensaje, int $estado = 200): JsonResponse|RedirectResponse
    {
        $paso = $paso->fresh();

        return $request->wantsJson()
            ? response()->json(['paso' => $this->rutina->json($paso), 'racha' => $this->rutina->racha($paso)], $estado)
            : redirect()->route('rutina.index')->with('success', $mensaje);
    }
}
