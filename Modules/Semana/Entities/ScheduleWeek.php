<?php

namespace Modules\Semana\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

/** Marca de que la semana (por su lunes) ya se armó desde la plantilla: WeekPlanner::ensureWeek no la vuelve a llenar. */
class ScheduleWeek extends Model
{
    use BelongsToUser;

    protected $table = 'schedule_weeks';

    protected $fillable = ['monday'];

    protected $casts = ['monday' => 'date'];
}
