<?php

namespace Modules\Semana\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

/** Etiqueta de color de Mi semana (la leyenda de la hoja). */
class ScheduleTag extends Model
{
    use BelongsToUser;

    protected $table = 'schedule_tags';

    protected $fillable = ['name', 'color', 'position'];

    protected $casts = ['position' => 'integer'];

    protected static function booted(): void
    {
        // La llave no puede ser SET NULL (dos caminos de cascada en SQL Server): se suelta aquí
        static::deleting(function (ScheduleTag $tag) {
            ScheduleItem::where('schedule_tag_id', $tag->id)->update(['schedule_tag_id' => null]);
            ScheduleEntry::where('schedule_tag_id', $tag->id)->update(['schedule_tag_id' => null]);
        });
    }
}
