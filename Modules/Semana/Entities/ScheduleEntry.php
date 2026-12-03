<?php

namespace Modules\Semana\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una actividad en un día concreto de una semana real. Viene de la plantilla (schedule_item_id)
 * o se agregó solo para esa semana (schedule_item_id null). is_customized = se editó solo en esa semana.
 */
class ScheduleEntry extends Model
{
    use BelongsToUser;

    public const ESTADOS = ['planned' => 'Planeada', 'done' => 'Hecha', 'skipped' => 'Omitida'];

    protected $table = 'schedule_entries';

    protected $fillable = [
        'schedule_item_id', 'schedule_row_id', 'schedule_tag_id', 'date', 'title',
        'start_time', 'end_time', 'position', 'status', 'is_customized',
    ];

    protected $casts = [
        'date' => 'date',
        'position' => 'integer',
        'is_customized' => 'boolean',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ScheduleItem::class, 'schedule_item_id');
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
