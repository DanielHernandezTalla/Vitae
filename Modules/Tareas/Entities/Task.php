<?php

namespace Modules\Tareas\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Un pendiente. completed_at = null mientras está pendiente; borrar es suave (se puede deshacer). */
class Task extends Model
{
    use BelongsToUser, SoftDeletes;

    public const PRIORIDAD_NORMAL = 0;

    public const PRIORIDAD_ALTA = 1;

    protected $table = 'tasks';

    protected $fillable = ['title', 'notes', 'due_date', 'priority', 'position', 'completed_at'];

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
