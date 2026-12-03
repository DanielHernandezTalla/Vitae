<?php

namespace Modules\Rutina\Services;

use App\Services\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Rutina\Entities\Habit;
use Modules\Rutina\Entities\HabitLog;

/**
 * Reglas de la rutina: qué pasos tocan cada día, qué está hecho, el avance del día, el bloque del momento,
 * marcar y desmarcar, y la forma JSON que usan las pantallas (resources/js/vitae/rutina.js).
 *
 * - Bloques diarios: un registro por día. Bloque semanal: un registro en la semana basta (lunes a domingo).
 * - Avance del día: pasos diarios cumplidos de los que aplican ese día (los semanales no entran: son de la semana).
 * - Se puede marcar hoy y cualquier día de la semana actual o la anterior; nunca un día futuro.
 */
class RoutineBoard
{
    public const DIARIOS = ['morning', 'day', 'night'];

    public function __construct(
        private readonly UserClock $reloj,
        private readonly HabitStreak $rachas,
    ) {}

    public function reloj(): UserClock
    {
        return $this->reloj;
    }

    /** Mañana hasta las 12:00, Durante el día hasta las 19:00, Noche después. */
    public function bloqueDelMomento(?CarbonImmutable $ahora = null): string
    {
        $hora = ($ahora ?? $this->reloj->now())->hour;

        return $hora < 12 ? 'morning' : ($hora < 19 ? 'day' : 'night');
    }

    /** Primer día que se puede marcar: el lunes de la semana anterior. */
    public function primerDiaEditable(): CarbonImmutable
    {
        return $this->reloj->mondayOf()->subWeek();
    }

    /** @return Collection<int, Habit> pasos activos en orden de bloque y posición */
    public function pasos(): Collection
    {
        $orden = array_flip(array_keys(Habit::BLOQUES));

        return Habit::active()->orderBy('position')->orderBy('id')->get()
            ->sortBy(fn (Habit $h) => [$orden[$h->block] ?? 9, $h->position, $h->id])
            ->values();
    }

    /** @return array<int, list<string>> habit_id => fechas Y-m-d marcadas entre $desde y $hasta */
    public function marcas(CarbonImmutable $desde, CarbonImmutable $hasta, ?Collection $pasos = null): array
    {
        $ids = ($pasos ?? $this->pasos())->pluck('id');
        if ($ids->isEmpty()) {
            return [];
        }

        $marcas = [];
        HabitLog::whereIn('habit_id', $ids)
            ->whereBetween('date', [$desde->toDateString(), $hasta->toDateString()])
            ->orderBy('date')
            ->get(['habit_id', 'date'])
            ->each(function (HabitLog $log) use (&$marcas) {
                $marcas[$log->habit_id][] = $log->date->toDateString();
            });

        return $marcas;
    }

    /** ¿Está hecho ese paso ese día? Los semanales, si tienen registro en esa semana. */
    public function hecho(Habit $paso, CarbonImmutable $dia, array $marcas): bool
    {
        $fechas = $marcas[$paso->id] ?? [];
        if (! $paso->isWeekly()) {
            return in_array($dia->toDateString(), $fechas, true);
        }
        $lunes = $dia->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $domingo = $dia->endOfWeek(CarbonImmutable::SUNDAY)->toDateString();

        return collect($fechas)->contains(fn ($f) => $f >= $lunes && $f <= $domingo);
    }

    /** Porcentaje de pasos diarios cumplidos ese día (null si no aplica ninguno). */
    public function avance(CarbonImmutable $dia, Collection $pasos, array $marcas): ?int
    {
        $aplican = $pasos->filter(fn (Habit $h) => in_array($h->block, self::DIARIOS, true) && $h->appliesOn($dia->dayOfWeekIso));
        if ($aplican->isEmpty()) {
            return null;
        }
        $hechos = $aplican->filter(fn (Habit $h) => $this->hecho($h, $dia, $marcas))->count();

        return (int) round($hechos * 100 / $aplican->count());
    }

    /**
     * Avance de cada día de la semana: Y-m-d => % (null en días futuros o sin pasos). Para Mi semana y Hoy.
     *
     * @return array<string, int|null>
     */
    public function avanceSemana(CarbonImmutable $lunes): array
    {
        $pasos = $this->pasos();
        $marcas = $this->marcas($lunes, $lunes->addDays(6), $pasos);
        $hoy = $this->reloj->today();

        $avance = [];
        for ($i = 0; $i < 7; $i++) {
            $dia = $lunes->addDays($i);
            $avance[$dia->toDateString()] = $dia->greaterThan($hoy) ? null : $this->avance($dia, $pasos, $marcas);
        }

        return $avance;
    }

    /**
     * Marca o desmarca un paso en un día. Paso semanal: si ya está hecho en esa semana se desmarca (todos sus
     * registros de esa semana); si no, se marca ese día.
     *
     * @return bool true = quedó hecho
     */
    public function alternar(Habit $paso, CarbonImmutable $dia): bool
    {
        if ($this->reloj->isFuture($dia)) {
            throw ValidationException::withMessages(['date' => 'No puedes marcar un día que todavía no llega.']);
        }
        if ($dia->lessThan($this->primerDiaEditable())) {
            throw ValidationException::withMessages(['date' => 'Solo puedes corregir esta semana y la anterior.']);
        }
        if (! $paso->appliesOn($dia->dayOfWeekIso)) {
            throw ValidationException::withMessages(['date' => 'Ese paso no aplica ese día.']);
        }

        return DB::transaction(function () use ($paso, $dia) {
            if ($paso->isWeekly()) {
                $semana = HabitLog::where('habit_id', $paso->id)->whereBetween('date', [
                    $dia->startOfWeek(CarbonImmutable::MONDAY)->toDateString(),
                    $dia->endOfWeek(CarbonImmutable::SUNDAY)->toDateString(),
                ]);
                if ($semana->exists()) {
                    $semana->delete();

                    return false;
                }
            } else {
                $existente = HabitLog::where('habit_id', $paso->id)->where('date', $dia->toDateString());
                if ($existente->exists()) {
                    $existente->delete();

                    return false;
                }
            }

            HabitLog::create(['habit_id' => $paso->id, 'date' => $dia->toDateString()]);

            return true;
        });
    }

    /** Racha y cumplimiento de cada paso: id => {actual, mejor, porcentaje}. */
    public function rachas(Collection $pasos): array
    {
        if ($pasos->isEmpty()) {
            return [];
        }
        $hoy = $this->reloj->today();
        // Un año de historial basta para la mejor racha y mantiene la consulta chica
        $marcas = $this->marcas($hoy->subYear(), $hoy, $pasos);

        return $pasos->mapWithKeys(fn (Habit $h) => [
            $h->id => $this->rachas->calcular($h, $marcas[$h->id] ?? [], $hoy, $h->created_at ? $this->reloj->local($h->created_at)->startOfDay() : null),
        ])->all();
    }

    public function racha(Habit $paso): array
    {
        return $this->rachas(collect([$paso]))[$paso->id];
    }

    public function json(Habit $h): array
    {
        return [
            'id' => $h->id,
            'name' => $h->name,
            'block' => $h->block,
            'days_of_week' => $h->days_of_week ? array_values(array_map('intval', $h->days_of_week)) : null,
            'position' => (int) $h->position,
            'note' => $h->note,
        ];
    }

    /** Los bloques con su nombre, en orden. */
    public static function bloques(): array
    {
        return collect(Habit::BLOQUES)->map(fn ($nombre, $clave) => ['clave' => $clave, 'nombre' => $nombre])->values()->all();
    }

    public function siguientePosicion(string $bloque): int
    {
        return (int) Habit::where('block', $bloque)->max('position') + 1;
    }
}
