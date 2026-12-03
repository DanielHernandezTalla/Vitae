<?php

namespace Modules\Semana\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Semana\Entities\ScheduleTag;
use Modules\Semana\Services\WeekPlanner;

/** Etiquetas de color (la leyenda de tu hoja). Borrar una deja sus actividades sin etiqueta (ScheduleTag::deleting). */
class ScheduleTagController extends Controller
{
    public function __construct(private readonly WeekPlanner $planner) {}

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $etiqueta = ScheduleTag::create($this->validar($request) + ['position' => (int) ScheduleTag::max('position') + 1]);

        return $this->responder($request, $etiqueta, 'Etiqueta agregada.', 201);
    }

    public function update(Request $request, ScheduleTag $tag): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $tag);
        $tag->update($this->validar($request));

        return $this->responder($request, $tag, 'Etiqueta guardada.');
    }

    public function destroy(Request $request, ScheduleTag $tag): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $tag);
        $tag->delete();

        return $request->wantsJson()
            ? response()->json(['id' => $tag->id, 'borrada' => true])
            : back()->with('success', 'Etiqueta borrada.');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], ['color.regex' => 'Elige un color.']);

        return ['name' => trim($datos['name']), 'color' => strtoupper($datos['color'])];
    }

    private function responder(Request $request, ScheduleTag $etiqueta, string $mensaje, int $estado = 200): JsonResponse|RedirectResponse
    {
        return $request->wantsJson()
            ? response()->json(['etiqueta' => $this->planner->etiquetaJson($etiqueta->fresh())], $estado)
            : redirect()->route('semana.plantilla')->with('success', $mensaje);
    }
}
