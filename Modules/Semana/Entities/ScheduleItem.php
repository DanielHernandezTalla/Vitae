<?php

namespace Modules\Semana\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una actividad de la semana tipo (plantilla): fila × día de la semana. */
class ScheduleItem extends Model
{
    use BelongsToUser;

    protected $table = 'schedule_items';

    protected $fillable = ['schedule_row_id', 'schedule_tag_id', 'day_of_week', 'title', 'start_time', 'end_time', 'position'];

    protected $casts = [
        'day_of_week' => 'integer',
        'position' => 'integer',
    ];

    protected static function booted(): void
    {
        // Las semanas ya armadas conservan la actividad, solo dejan de apuntar a la plantilla
        static::deleting(function (ScheduleItem $item) {
            ScheduleEntry::where('schedule_item_id', $item->id)->update(['schedule_item_id' => null]);
        });
    }

    public function row(): BelongsTo
    {
        return $this->belongsTo(ScheduleRow::class, 'schedule_row_id');
    }

    public function tag(): BelongsTo
    {
        return $this->belongsTo(ScheduleTag::class, 'schedule_tag_id');
    }
}
