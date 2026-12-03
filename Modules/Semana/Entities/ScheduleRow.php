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

    public function items(): HasMany
    {
        return $this->hasMany(ScheduleItem::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(ScheduleEntry::class);
    }
}
