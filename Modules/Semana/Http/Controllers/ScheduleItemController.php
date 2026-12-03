<?php

namespace Modules\Semana\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Semana\Entities\ScheduleItem;
use Modules\Semana\Http\Requests\GuardarActividadRequest;
use Modules\Semana\Services\WeekPlanner;

/** Actividades de la semana tipo. Cada cambio se pasa a los días futuros de las semanas ya armadas (WeekPlanner). */
class ScheduleItemController extends Controller
{
    public function __construct(private readonly WeekPlanner $planner) {}

    public function store(GuardarActividadRequest $request): JsonResponse|RedirectResponse
    {
        $datos = $request->validated();
        $item = DB::transaction(function () use ($datos) {
            $item = ScheduleItem::create($datos + [
                'position' => (int) ScheduleItem::where('schedule_row_id', $datos['schedule_row_id'])
                    ->where('day_of_week', $datos['day_of_week'])->max('position') + 1,
            ]);
            $this->planner->sincronizarItem($item);

            return $item;
        });

        return $this->responder($request, $item, 'Actividad agregada a tu semana tipo.', 201);
    }

    public function update(GuardarActividadRequest $request, ScheduleItem $item): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $item);
        DB::transaction(function () use ($request, $item) {
            $item->update($request->validated());
            $this->planner->sincronizarItem($item);
        });

        return $this->responder($request, $item, 'Actividad guardada.');
    }

    public function destroy(Request $request, ScheduleItem $item): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $item);
        $this->planner->quitarItem($item);

        return $request->wantsJson()
            ? response()->json(['id' => $item->id, 'borrada' => true])
            : back()->with('success', 'Actividad quitada de tu semana tipo.');
    }

    private function responder(Request $request, ScheduleItem $item, string $mensaje, int $estado = 200): JsonResponse|RedirectResponse
    {
        return $request->wantsJson()
            ? response()->json(['item' => $this->planner->itemJson($item->fresh())], $estado)
            : redirect()->route('semana.plantilla')->with('success', $mensaje);
    }
}
