<?php

namespace Modules\Semana\Services;

use App\Services\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Semana\Entities\ScheduleEntry;
use Modules\Semana\Entities\ScheduleItem;
use Modules\Semana\Entities\ScheduleRow;
use Modules\Semana\Entities\ScheduleTag;
use Modules\Semana\Entities\ScheduleWeek;

/**
 * Arma cada semana real desde la semana tipo (plantilla) y mantiene las dos en orden.
 *
 * - ensureWeek($lunes): la primera vez que se abre una semana copia la plantilla a schedule_entries y deja la marca
 *   en schedule_weeks (así, si le quitas todo a una semana, no se vuelve a llenar).
 * - Cambiar la plantilla (sincronizarItem / quitarItem) actualiza solo los días futuros (después de hoy) de las
 *   semanas ya armadas, y solo las entradas que siguen como en la plantilla (sin is_customized y planeadas).
 *   Las semanas pasadas no se tocan: quedan como historial.
 * - Un cambio de una sola semana (ScheduleEntryController) marca is_customized y nunca toca la plantilla.
 */
class WeekPlanner
{
    public function __construct(private readonly UserClock $reloj) {}

    public function reloj(): UserClock
    {
        return $this->reloj;
    }

    /** Copia la plantilla a la semana si es la primera vez que se abre. */
    public function ensureWeek(CarbonImmutable $lunes): void
    {
        $lunes = $this->reloj->mondayOf($lunes);
        if (ScheduleWeek::where('monday', $lunes->toDateString())->exists()) {
            return;
        }

        try {
            DB::transaction(function () use ($lunes) {
                ScheduleWeek::create(['monday' => $lunes->toDateString()]);
                foreach (ScheduleItem::orderBy('position')->orderBy('id')->get() as $item) {
                    $this->copiar($item, $lunes->addDays($item->day_of_week - 1));
                }
            });
        } catch (QueryException $e) {
            // Dos pestañas abriendo la misma semana a la vez: la otra ya la armó (llave única user_id + monday)
            if (! ScheduleWeek::where('monday', $lunes->toDateString())->exists()) {
                throw $e;
            }
        }
    }

    /**
     * Después de crear o editar una actividad de la plantilla: rehace sus entradas en los días futuros de las
     * semanas ya armadas. Las personalizadas de esa semana se respetan.
     */
    public function sincronizarItem(ScheduleItem $item): void
    {
        $manana = $this->reloj->today()->addDay();

        DB::transaction(function () use ($item, $manana) {
            $this->entradasPlantillaFuturas($item, $manana)->delete();

            $semanas = ScheduleWeek::where('monday', '>=', $this->reloj->mondayOf()->toDateString())->pluck('monday');
            foreach ($semanas as $lunes) {
                $lunes = $this->reloj->parse($lunes);
                $fecha = $lunes->addDays($item->day_of_week - 1);
                if ($fecha->lessThan($manana)) {
                    continue;
                }
                // Si esa semana ya tiene su propia versión de esta actividad, se queda la suya
                $propia = ScheduleEntry::where('schedule_item_id', $item->id)
                    ->whereBetween('date', [$lunes->toDateString(), $lunes->addDays(6)->toDateString()])
                    ->exists();
                if (! $propia) {
                    $this->copiar($item, $fecha);
                }
            }
        });
    }

    /** Borra una actividad de la plantilla: se va de los días futuros; en los pasados queda como historial. */
    public function quitarItem(ScheduleItem $item): void
    {
        DB::transaction(function () use ($item) {
            $this->entradasPlantillaFuturas($item, $this->reloj->today()->addDay())->delete();
            $item->delete();
        });
    }

    /** Todo lo de una semana (ya armada) para la pantalla Mi semana. */
    public function semana(CarbonImmutable $lunes): array
    {
        $this->ensureWeek($lunes);

        $entradas = ScheduleEntry::whereBetween('date', [$lunes->toDateString(), $lunes->addDays(6)->toDateString()])
            ->get();

        return [
            'filas' => ScheduleRow::orderBy('position')->orderBy('id')->get()->map(fn ($f) => $this->filaJson($f))->values()->all(),
            'etiquetas' => ScheduleTag::orderBy('position')->orderBy('id')->get()->map(fn ($t) => $this->etiquetaJson($t))->values()->all(),
            'entradas' => $this->ordenar($entradas)->map(fn ($e) => $this->entradaJson($e))->values()->all(),
        ];
    }

    /** Entradas ordenadas como en la agenda: por hora (las sin hora al final de su fila), posición e id. */
    public function ordenar(Collection $entradas): Collection
    {
        return $entradas->sortBy(fn (ScheduleEntry $e) => [
            $e->date->toDateString(), $e->start_time ? substr($e->start_time, 0, 5) : '99:99', $e->position, $e->id,
        ])->values();
    }

    public function entradaJson(ScheduleEntry $e): array
    {
        return [
            'id' => $e->id,
            'item_id' => $e->schedule_item_id,
            'row_id' => (int) $e->schedule_row_id,
            'tag_id' => $e->schedule_tag_id ? (int) $e->schedule_tag_id : null,
            'date' => $e->date->toDateString(),
            'title' => $e->title,
            'start_time' => self::hora($e->start_time),
            'end_time' => self::hora($e->end_time),
            'position' => (int) $e->position,
            'status' => $e->status,
            'is_customized' => (bool) $e->is_customized,
        ];
    }

    public function itemJson(ScheduleItem $i): array
    {
        return [
            'id' => $i->id,
            'row_id' => (int) $i->schedule_row_id,
            'tag_id' => $i->schedule_tag_id ? (int) $i->schedule_tag_id : null,
            'day' => (int) $i->day_of_week,
            'title' => $i->title,
            'start_time' => self::hora($i->start_time),
            'end_time' => self::hora($i->end_time),
            'position' => (int) $i->position,
        ];
    }

    public function filaJson(ScheduleRow $f): array
    {
        return ['id' => $f->id, 'name' => $f->name, 'position' => (int) $f->position];
    }

    public function etiquetaJson(ScheduleTag $t): array
    {
        return ['id' => $t->id, 'name' => $t->name, 'color' => $t->color, 'position' => (int) $t->position];
    }

    /** "05:20:00.0000000" (SQL Server TIME) → "05:20"; null se queda null. */
    public static function hora(?string $valor): ?string
    {
        return $valor ? substr($valor, 0, 5) : null;
    }

    private function copiar(ScheduleItem $item, CarbonImmutable $fecha): ScheduleEntry
    {
        $entrada = new ScheduleEntry([
            'schedule_item_id' => $item->id,
            'schedule_row_id' => $item->schedule_row_id,
            'schedule_tag_id' => $item->schedule_tag_id,
            'date' => $fecha->toDateString(),
            'title' => $item->title,
            'start_time' => self::hora($item->start_time),
            'end_time' => self::hora($item->end_time),
            'position' => $item->position,
            'status' => 'planned',
            'is_customized' => false,
        ]);
        $entrada->user_id = $item->user_id;
        $entrada->save();

        return $entrada;
    }

    private function entradasPlantillaFuturas(ScheduleItem $item, CarbonImmutable $desde)
    {
        return ScheduleEntry::where('schedule_item_id', $item->id)
            ->where('date', '>=', $desde->toDateString())
            ->where('is_customized', false)
            ->where('status', 'planned');
    }
}
