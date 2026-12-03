<?php

namespace Modules\Semana\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Una fila de Mi semana (Despertar, Gym, Trabajo…). */
class ScheduleRow extends Model
{
    use BelongsToUser;

    protected $table = 'schedule_rows';

    protected $fillable = ['name', 'position'];

    protected $casts = ['position' => 'integer'];

    protected static function booted(): void
    {
        // La base borra en cascada sus actividades (plantilla y semanas). Antes, las entradas de OTRAS filas que
        // vengan de una actividad de esta fila sueltan la referencia (la llave no tiene SET NULL).
        static::deleting(function (ScheduleRow $fila) {
            ScheduleEntry::whereIn('schedule_item_id', ScheduleItem::where('schedule_row_id', $fila->id)->select('id'))
                ->update(['schedule_item_id' => null]);
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(ScheduleItem::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(ScheduleEntry::class);
    }
}
