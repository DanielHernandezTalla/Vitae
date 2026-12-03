<?php

namespace Modules\Semana\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Semana\Entities\ScheduleEntry;
use Modules\Semana\Http\Requests\GuardarActividadRequest;
use Modules\Semana\Services\WeekPlanner;

/**
 * Actividades de una semana concreta: marcar hecha u omitida, cambiar solo esta semana, agregar o quitar.
 * Nada de esto toca la semana tipo; editar el texto, la hora, la fila o la etiqueta la marca como personalizada.
 */
class ScheduleEntryController extends Controller
{
    private const CAMPOS = ['title', 'start_time', 'end_time', 'schedule_row_id', 'schedule_tag_id', 'date', 'position'];

    public function __construct(private readonly WeekPlanner $planner) {}

    public function store(GuardarActividadRequest $request): JsonResponse|RedirectResponse
    {
        $datos = $request->validated();
        $fecha = $this->planner->reloj()->parse($datos['date']);
        $this->planner->ensureWeek($fecha);

        $entrada = ScheduleEntry::create($datos + [
            'position' => (int) ScheduleEntry::where('date', $fecha->toDateString())->where('schedule_row_id', $datos['schedule_row_id'])->max('position') + 1,
            'status' => 'planned',
            'is_customized' => true,
        ]);

        return $this->responder($request, $entrada, 'Actividad agregada a esta semana.', 201);
    }

    /** Estado (hecha / omitida / planeada) o un cambio solo para esta semana. */
    public function update(GuardarActividadRequest $request, ScheduleEntry $entry): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $entry);
        $reloj = $this->planner->reloj();

        $estado = $request->validated()['status'] ?? null;
        if ($estado !== null && $estado !== 'planned' && $reloj->isFuture($entry->date)) {
            throw ValidationException::withMessages(['status' => 'Ese día todavía no llega: podrás marcarla cuando pase.']);
        }

        // Solo lo que de verdad cambia (la base regresa "05:20:00" y la pantalla manda "05:20")
        $cambios = collect($request->validated())->only(self::CAMPOS)->filter(function ($valor, $campo) use ($entry) {
            $actual = match ($campo) {
                'start_time', 'end_time' => WeekPlanner::hora($entry->{$campo}),
                'date' => $entry->date->toDateString(),
                default => $entry->{$campo},
            };

            return (string) $actual !== (string) $valor;
        })->all();
        if (isset($cambios['date'])) {
            // Solo se mueve dentro de su misma semana
            $lunes = $reloj->mondayOf($entry->date)->toDateString();
            if ($reloj->mondayOf($cambios['date'])->toDateString() !== $lunes) {
                throw ValidationException::withMessages(['date' => 'Solo puedes moverla a otro día de la misma semana.']);
            }
        }

        $entry->fill($cambios);
        if ($estado !== null) {
            $entry->status = $estado;
        }
        if ($cambios) {
            $entry->is_customized = true;
        }
        $entry->save();

        return $this->responder($request, $entry, 'Actividad guardada.');
    }

    public function destroy(Request $request, ScheduleEntry $entry): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $entry);
        $entry->delete();

        return $request->wantsJson()
            ? response()->json(['id' => $entry->id, 'borrada' => true])
            : back()->with('success', 'Actividad quitada de esta semana.');
    }

    private function responder(Request $request, ScheduleEntry $entrada, string $mensaje, int $estado = 200): JsonResponse|RedirectResponse
    {
        return $request->wantsJson()
            ? response()->json(['entrada' => $this->planner->entradaJson($entrada->fresh())], $estado)
            : redirect()->route('semana.index', $this->planner->reloj()->mondayOf($entrada->date)->toDateString())->with('success', $mensaje);
    }
}
