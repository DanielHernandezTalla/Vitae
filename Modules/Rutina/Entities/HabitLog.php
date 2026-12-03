<?php

namespace Modules\Rutina\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un paso cumplido en un día. Marcar = crear la fila, desmarcar = borrarla. */
class HabitLog extends Model
{
    protected $table = 'habit_logs';

    protected $fillable = ['habit_id', 'date'];

    protected $casts = ['date' => 'date'];

    protected static function booted(): void
    {
        // Sin user_id propio: solo los registros de pasos del usuario en sesión
        static::addGlobalScope('user', fn (Builder $query) => $query->whereHas('habit'));
    }

    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }
}
