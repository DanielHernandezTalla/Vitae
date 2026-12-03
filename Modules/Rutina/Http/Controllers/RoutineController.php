<?php

namespace Modules\Rutina\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\DiasSemana;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Rutina\Entities\Habit;
use Modules\Rutina\Services\RoutineBoard;

/** Rutina de hoy (4 bloques) y rutina semanal (pasos × L–D). */
class RoutineController extends Controller
{
    public function __construct(private readonly RoutineBoard $rutina) {}

    public function today(Request $request): View
    {
        $reloj = $this->rutina->reloj();
        $hoy = $reloj->today();
        $pasos = $this->rutina->pasos();
        $lunes = $reloj->mondayOf();

        return view('rutina::index', [
            'datos' => [
                'pasos' => $pasos->map(fn (Habit $h) => $this->rutina->json($h))->values(),
                'marcas' => (object) $this->rutina->marcas($lunes, $lunes->addDays(6), $pasos),
                'rachas' => (object) $this->rutina->rachas($pasos),
                'bloques' => RoutineBoard::bloques(),
                'hoy' => $hoy->toDateString(),
                'isoHoy' => $hoy->dayOfWeekIso,
                'lunes' => $lunes->toDateString(),
                'domingo' => $lunes->addDays(6)->toDateString(),
                'momento' => $this->rutina->bloqueDelMomento(),
                'frase' => $request->user()->daily_tip,
                'base' => url('/rutina'),
                'abrirNuevo' => $request->boolean('nuevo'),
            ],
            'fechaLarga' => $hoy->locale('es_MX')->isoFormat('dddd D [de] MMMM'),
        ]);
    }

    public function week(?string $monday = null): View|RedirectResponse
    {
        $reloj = $this->rutina->reloj();
        $lunes = $reloj->mondayOf($reloj->deRuta($monday));
        if ($monday !== null && $monday !== $lunes->toDateString()) {
            return redirect()->route('rutina.semana', $lunes->toDateString());
        }

        $pasos = $this->rutina->pasos();
        $hoy = $reloj->today();

        return view('rutina::semana', [
            'datos' => [
                'pasos' => $pasos->map(fn (Habit $h) => $this->rutina->json($h))->values(),
                'marcas' => (object) $this->rutina->marcas($lunes, $lunes->addDays(6), $pasos),
                'bloques' => RoutineBoard::bloques(),
                'dias' => DiasSemana::de($lunes),
                'hoy' => $hoy->toDateString(),
                'primerEditable' => $this->rutina->primerDiaEditable()->toDateString(),
                'base' => url('/rutina'),
            ],
            'lunes' => $lunes,
            'anterior' => $lunes->subWeek()->toDateString(),
            'siguiente' => $lunes->addWeek()->toDateString(),
            'esActual' => $lunes->equalTo($reloj->mondayOf()),
        ]);
    }

    /** Frase del día (el "Tip extra" de la hoja), al pie de la rutina. */
    public function frase(Request $request): JsonResponse|RedirectResponse
    {
        $frase = $request->validate(['daily_tip' => ['nullable', 'string', 'max:255']])['daily_tip'] ?? null;
        $frase = $frase !== null ? trim($frase) : null;
        $request->user()->forceFill(['daily_tip' => $frase ?: null])->save();

        return $request->wantsJson()
            ? response()->json(['frase' => $request->user()->daily_tip])
            : back()->with('success', 'Frase guardada.');
    }
}
