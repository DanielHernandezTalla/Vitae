<?php

namespace Modules\Tareas\Services;

use App\Services\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Tareas\Entities\Task;

/**
 * Tareas que se repiten (fase R4). Al completar una que se repite se crea la siguiente con la próxima fecha que
 * caiga después de hoy, contada desde su fecha (o desde hoy si no tenía). Al reabrirla se quita la siguiente si
 * sigue pendiente: así "Deshacer" deja todo como estaba y completar dos veces no la duplica.
 */
class Repeticion
{
    public const OPCIONES = [
        'daily' => 'Cada día',
        'weekdays' => 'Entre semana',
        'weekly' => 'Cada semana',
        'biweekly' => 'Cada 2 semanas',
        'monthly' => 'Cada mes',
        'yearly' => 'Cada año',
    ];

    public function __construct(private readonly UserClock $reloj) {}

    /** La siguiente fecha después de hoy. Mensual y anual no se desbordan (31 de enero → 28 de febrero). */
    public function siguienteFecha(?CarbonImmutable $desde, string $repetir): CarbonImmutable
    {
        $hoy = $this->reloj->today();
        $fecha = ($desde ?? $hoy)->startOfDay();
        do {
            $fecha = match ($repetir) {
                'daily' => $fecha->addDay(),
                'weekdays' => $fecha->isFriday() ? $fecha->addDays(3) : ($fecha->isSaturday() ? $fecha->addDays(2) : $fecha->addDay()),
                'weekly' => $fecha->addWeek(),
                'biweekly' => $fecha->addWeeks(2),
                'monthly' => $fecha->addMonthNoOverflow(),
                'yearly' => $fecha->addYearNoOverflow(),
            };
        } while ($fecha->lte($hoy));

        return $fecha;
    }

    /** Completa o reabre. Regresa la tarea nueva (al completar una que se repite) o el id de la que se quitó (al reabrir). */
    public function alternar(Task $tarea): array
    {
        return DB::transaction(function () use ($tarea) {
            if ($tarea->completed_at !== null) {
                $tarea->completed_at = null;
                $quitada = $this->quitarSiguiente($tarea);
                $tarea->save();

                return ['siguiente' => null, 'quitada' => $quitada];
            }

            $tarea->completed_at = now();
            $siguiente = null;
            if ($tarea->repeat && ! $this->siguienteViva($tarea)) {
                $siguiente = Task::create([
                    'title' => $tarea->title,
                    'notes' => $tarea->notes,
                    'priority' => $tarea->priority,
                    'position' => $tarea->position,
                    'repeat' => $tarea->repeat,
                    'due_date' => $this->siguienteFecha($tarea->due_date?->toImmutable(), $tarea->repeat)->toDateString(),
                ]);
                $tarea->next_task_id = $siguiente->id;
            }
            $tarea->save();

            return ['siguiente' => $siguiente, 'quitada' => null];
        });
    }

    /** "mañana", "el lunes 22" o "el 5 de enero". */
    public function cuando(CarbonImmutable $fecha): string
    {
        $hoy = $this->reloj->today();
        if ($fecha->isSameDay($hoy->addDay())) {
            return 'mañana';
        }
        if ($fecha->lte($hoy->addDays(6))) {
            return 'el '.$fecha->locale('es')->dayName.' '.$fecha->day;
        }

        return 'el '.$fecha->day.' de '.$fecha->locale('es')->monthName.($fecha->year !== $hoy->year ? ' de '.$fecha->year : '');
    }

    private function siguienteViva(Task $tarea): ?Task
    {
        return $tarea->next_task_id ? Task::find($tarea->next_task_id) : null;
    }

    private function quitarSiguiente(Task $tarea): ?int
    {
        $siguiente = $this->siguienteViva($tarea);
        $tarea->next_task_id = null;
        if (! $siguiente || $siguiente->completed_at !== null) {
            return null;
        }
        $siguiente->delete();

        return $siguiente->id;
    }
}
