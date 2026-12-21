<?php

namespace Modules\Tareas\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Un pendiente. completed_at = null mientras está pendiente; borrar es suave (se puede deshacer).
 * repeat (daily, weekdays, weekly, biweekly, monthly, yearly) = se repite: al completarla se crea la siguiente
 * (Services\Repeticion) y next_task_id la apunta.
 */
class Task extends Model
{
    use BelongsToUser, SoftDeletes;

    public const PRIORIDAD_NORMAL = 0;

    public const PRIORIDAD_ALTA = 1;

    protected $table = 'tasks';

    protected $fillable = ['title', 'notes', 'due_date', 'priority', 'position', 'completed_at', 'repeat'];

    protected $casts = [
        'due_date' => 'date',
        'priority' => 'integer',
        'position' => 'integer',
        'completed_at' => 'datetime',
    ];

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }
}
