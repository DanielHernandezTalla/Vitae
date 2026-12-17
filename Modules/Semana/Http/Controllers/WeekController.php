<?php

namespace Modules\Semana\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\DiasSemana;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Diario\Entities\JournalEntry;
use Modules\Rutina\Services\RoutineBoard;
use Modules\Semana\Entities\ScheduleItem;
use Modules\Semana\Entities\ScheduleRow;
use Modules\Semana\Entities\ScheduleTag;
use Modules\Semana\Entities\WeekNote;
use Modules\Semana\Services\WeekPlanner;
use Modules\Tareas\Entities\Task;

/**
 * Mi semana (el calendario que junta plan, avance de rutina y tareas con fecha) y la pantalla de la semana tipo.
 * Lo de rutina y tareas solo sale si el usuario tiene esos permisos.
 */
class WeekController extends Controller
{
    public function __construct(private readonly WeekPlanner $planner) {}

    public function show(Request $request, ?string $monday = null): View|RedirectResponse
    {
        $reloj = $this->planner->reloj();
        $lunes = $reloj->mondayOf($reloj->deRuta($monday));
        if ($monday !== null && $monday !== $lunes->toDateString()) {
            return redirect()->route('semana.index', $lunes->toDateString());
        }

        $usuario = $request->user();
        $hoy = $reloj->today();
        $domingo = $lunes->addDays(6);
        $dias = DiasSemana::de($lunes);
        $enSemana = $hoy->betweenIncluded($lunes, $domingo);

        $tareas = $usuario->can('tareas')
            ? Task::whereBetween('due_date', [$lunes->toDateString(), $domingo->toDateString()])
                ->orderByDesc('priority')->orderBy('position')->orderBy('id')->get()
                ->map(fn (Task $t) => [
                    'id' => $t->id, 'title' => $t->title, 'due_date' => $t->due_date->toDateString(),
                    'completed' => (bool) $t->completed_at, 'priority' => (int) $t->priority,
                ])->values()->all()
            : null;

        return view('semana::index', [
            'datos' => $this->planner->semana($lunes) + [
                'dias' => $dias,
                'hoy' => $hoy->toDateString(),
                'hora' => $reloj->now()->format('H:i'),
                'rango' => DiasSemana::rango($lunes),
                'dia' => $enSemana ? $hoy->toDateString() : $lunes->toDateString(),
                'avance' => $usuario->can('rutina') ? app(RoutineBoard::class)->avanceSemana($lunes) : null,
                'tareas' => $tareas,
                // Color del ánimo de cada día (Diario), si tiene ese permiso
                'animo' => $usuario->can('diario')
                    ? (object) JournalEntry::whereBetween('date', [$lunes->toDateString(), $domingo->toDateString()])->whereNotNull('mood')
                        ->get(['date', 'mood'])
                        ->mapWithKeys(fn ($e) => [$e->date->toDateString() => JournalEntry::ANIMOS[$e->mood][1]])->all()
                    : null,
                'base' => url('/semana'),
            ],
            'notas' => WeekNote::orderBy('position')->orderBy('id')->get(),
            'lunes' => $lunes,
            'anterior' => $lunes->subWeek()->toDateString(),
            'siguiente' => $lunes->addWeek()->toDateString(),
            'esActual' => $enSemana,
        ]);
    }

    /** Editar la semana tipo: actividades, filas, etiquetas y notas. */
    public function plantilla(): View
    {
        return view('semana::plantilla', [
            'datos' => [
                'filas' => ScheduleRow::orderBy('position')->orderBy('id')->get()->map(fn ($f) => $this->planner->filaJson($f))->values(),
                'etiquetas' => ScheduleTag::orderBy('position')->orderBy('id')->get()->map(fn ($t) => $this->planner->etiquetaJson($t))->values(),
                'items' => ScheduleItem::orderBy('position')->orderBy('id')->get()->map(fn ($i) => $this->planner->itemJson($i))->values(),
                'notas' => WeekNote::orderBy('position')->orderBy('id')->get()
                    ->map(fn (WeekNote $n) => ['id' => $n->id, 'title' => $n->title, 'body' => $n->body, 'position' => (int) $n->position])->values(),
                'dias' => collect(DiasSemana::NOMBRES)->map(fn ($nombre, $i) => ['iso' => $i + 1, 'nombre' => $nombre, 'inicial' => DiasSemana::INICIALES[$i]])->values(),
                'isoHoy' => $this->planner->reloj()->today()->dayOfWeekIso,
                'base' => url('/semana'),
            ],
        ]);
    }
}
