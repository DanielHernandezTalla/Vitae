<?php

namespace Modules\Semana\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Semana\Entities\ScheduleRow;
use Modules\Semana\Services\WeekPlanner;

/** Filas de Mi semana (Despertar, Gym, Trabajo…): agregar, renombrar, ordenar y borrar. */
class ScheduleRowController extends Controller
{
    public function __construct(private readonly WeekPlanner $planner) {}

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $datos = $request->validate(['name' => ['required', 'string', 'max:50']]);
        $fila = ScheduleRow::create(['name' => trim($datos['name']), 'position' => (int) ScheduleRow::max('position') + 1]);

        return $this->responder($request, $fila, 'Fila agregada.', 201);
    }

    public function update(Request $request, ScheduleRow $row): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $row);
        $datos = $request->validate(['name' => ['required', 'string', 'max:50']]);
        $row->update(['name' => trim($datos['name'])]);

        return $this->responder($request, $row, 'Fila guardada.');
    }

    /** Borra la fila con sus actividades de la plantilla y de todas las semanas (la pantalla lo advierte). */
    public function destroy(Request $request, ScheduleRow $row): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $row);
        $row->delete();

        return $request->wantsJson()
            ? response()->json(['id' => $row->id, 'borrada' => true])
            : back()->with('success', 'Fila borrada.');
    }

    public function reorder(Request $request): JsonResponse|RedirectResponse
    {
        $ids = array_map('intval', $request->validate(['ids' => 'required|array|max:50', 'ids.*' => 'integer'])['ids']);
        $propias = ScheduleRow::whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();

        DB::transaction(function () use ($ids, $propias) {
            $i = 1;
            foreach (array_unique($ids) as $id) {
                if (in_array($id, $propias, true)) {
                    ScheduleRow::whereKey($id)->update(['position' => $i++]);
                }
            }
        });

        return $request->wantsJson() ? response()->json(['ok' => true]) : back();
    }

    private function responder(Request $request, ScheduleRow $fila, string $mensaje, int $estado = 200): JsonResponse|RedirectResponse
    {
        return $request->wantsJson()
            ? response()->json(['fila' => $this->planner->filaJson($fila->fresh())], $estado)
            : redirect()->route('semana.plantilla')->with('success', $mensaje);
    }
}
