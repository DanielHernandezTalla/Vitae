<?php

namespace Modules\Tareas\Services;

use App\Services\UserClock;
use Illuminate\Support\Collection;
use Modules\Tareas\Entities\Task;

/**
 * El tablero de tareas: los grupos (Atrasadas, Hoy, Mañana, Próximas, Sin fecha, Completadas) con la fecha local
 * del usuario, el orden dentro de cada grupo y la forma JSON que usa la pantalla.
 * La pantalla repite la misma regla de grupos en JS para mover una tarea al cambiar su fecha sin recargar.
 */
class TaskBoard
{
    public const GRUPOS = [
        'atrasadas' => 'Atrasadas',
        'hoy' => 'Hoy',
        'manana' => 'Mañana',
        'proximas' => 'Próximas',
        'sin_fecha' => 'Sin fecha',
        'completadas' => 'Completadas',
    ];

    /** Completadas que se muestran (las más recientes) */
    public const LIMITE_COMPLETADAS = 30;

    public function __construct(private readonly UserClock $reloj) {}

    public function hoy(): string
    {
        return $this->reloj->todayString();
    }

    public function manana(): string
    {
        return $this->reloj->today()->addDay()->toDateString();
    }

    public function grupoDe(Task $tarea): string
    {
        if ($tarea->completed_at !== null) {
            return 'completadas';
        }
        if ($tarea->due_date === null) {
            return 'sin_fecha';
        }

        $fecha = $tarea->due_date->toDateString();

        return match (true) {
            $fecha < $this->hoy() => 'atrasadas',
            $fecha === $this->hoy() => 'hoy',
            $fecha === $this->manana() => 'manana',
            default => 'proximas',
        };
    }

    /** Prioridad alta primero, luego fecha (sin fecha al final), luego el orden manual. */
    public function ordenar(Collection $tareas): Collection
    {
        return $tareas->sortBy([
            fn (Task $a, Task $b) => $b->priority <=> $a->priority,
            fn (Task $a, Task $b) => ($a->due_date?->toDateString() ?? '9999-12-31') <=> ($b->due_date?->toDateString() ?? '9999-12-31'),
            fn (Task $a, Task $b) => $a->position <=> $b->position,
            fn (Task $a, Task $b) => $a->id <=> $b->id,
        ])->values();
    }

    /** Pendientes (todas) y las últimas completadas, como lista JSON para la pantalla. */
    public function tareas(): array
    {
        $pendientes = Task::whereNull('completed_at')->get();
        $completadas = Task::whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->limit(self::LIMITE_COMPLETADAS)
            ->get();

        return $this->ordenar($pendientes)
            ->concat($completadas)
            ->map(fn (Task $t) => $this->json($t))
            ->all();
    }

    /** Las tareas agrupadas (para pruebas y para la pantalla Hoy más adelante). */
    public function agrupadas(): array
    {
        $grupos = array_fill_keys(array_keys(self::GRUPOS), []);
        foreach ($this->tareas() as $tarea) {
            $grupos[$tarea['grupo']][] = $tarea;
        }

        return $grupos;
    }

    public function json(Task $tarea): array
    {
        return [
            'id' => $tarea->id,
            'title' => $tarea->title,
            'notes' => $tarea->notes,
            'due_date' => $tarea->due_date?->toDateString(),
            'priority' => (int) $tarea->priority,
            'position' => (int) $tarea->position,
            'completed' => $tarea->completed_at !== null,
            'completed_at' => $tarea->completed_at?->toIso8601String(),
            'grupo' => $this->grupoDe($tarea),
            'repeat' => $tarea->repeat,
        ];
    }

    /** Lugar al final de la lista manual del usuario. */
    public function siguientePosicion(): int
    {
        return (int) Task::max('position') + 1;
    }
}
