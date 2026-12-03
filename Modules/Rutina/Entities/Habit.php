<?php

namespace Modules\Rutina\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un paso de la rutina, dentro de un bloque. Los bloques diarios se marcan una vez por día;
 * el semanal, una vez en la semana (de lunes a domingo).
 */
class Habit extends Model
{
    use BelongsToUser;

    public const BLOQUES = [
        'morning' => 'Mañana',
        'day' => 'Durante el día',
        'night' => 'Noche',
        'weekly' => 'Semanal',
    ];

    protected $table = 'habits';

    protected $fillable = ['name', 'block', 'days_of_week', 'position', 'note', 'archived_at'];

    protected $casts = [
        'days_of_week' => 'array',
        'position' => 'integer',
        'archived_at' => 'datetime',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function isWeekly(): bool
    {
        return $this->block === 'weekly';
    }

    /** ¿Aplica ese día de la semana (ISO: 1 lunes … 7 domingo)? Los pasos semanales aplican toda la semana. */
    public function appliesOn(int $isoDay): bool
    {
        return $this->isWeekly() || empty($this->days_of_week) || in_array($isoDay, $this->days_of_week, true);
    }

    public function blockLabel(): string
    {
        return self::BLOQUES[$this->block] ?? $this->block;
    }
}
