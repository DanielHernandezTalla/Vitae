<?php

namespace Modules\Semana\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Semana\Entities\WeekNote;

/** Notas de la semana tipo ("Noches de visita", "Cocina"): título y una línea por punto. */
class WeekNoteController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $nota = WeekNote::create($this->validar($request) + ['position' => (int) WeekNote::max('position') + 1]);

        return $this->responder($request, $nota, 'Nota agregada.', 201);
    }

    public function update(Request $request, WeekNote $note): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $note);
        $note->update($this->validar($request));

        return $this->responder($request, $note, 'Nota guardada.');
    }

    public function destroy(Request $request, WeekNote $note): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $note);
        $note->delete();

        return $request->wantsJson()
            ? response()->json(['id' => $note->id, 'borrada' => true])
            : back()->with('success', 'Nota borrada.');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'title' => ['required', 'string', 'max:50'],
            'body' => ['required', 'string', 'max:4000'],
        ]);

        return ['title' => trim($datos['title']), 'body' => trim($datos['body'])];
    }

    private function responder(Request $request, WeekNote $nota, string $mensaje, int $estado = 200): JsonResponse|RedirectResponse
    {
        $nota = $nota->fresh();

        return $request->wantsJson()
            ? response()->json(['nota' => ['id' => $nota->id, 'title' => $nota->title, 'body' => $nota->body, 'position' => (int) $nota->position]], $estado)
            : redirect()->route('semana.plantilla')->with('success', $mensaje);
    }
}
