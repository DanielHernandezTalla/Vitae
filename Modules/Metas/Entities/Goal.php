<?php

namespace Modules\Metas\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una meta. kind: count (a mano, progress de target), steps (por sus pasos), pocket (un apartado de Finanzas hacia
 * target_cents) o habit (un paso de la rutina, días marcados desde starts_on hacia target). Services\Metas calcula el avance.
 */
class Goal extends Model
{
    use BelongsToUser;

    public const TIPOS = [
        'count' => 'A mano',
        'steps' => 'Con pasos',
        'pocket' => 'Con un apartado',
        'habit' => 'Con tu rutina',
    ];

    protected $table = 'goals';

    protected $fillable = ['name', 'icon', 'kind', 'target', 'progress', 'target_cents', 'pocket_id', 'habit_id', 'starts_on', 'due_on', 'position'];

    protected $attributes = ['icon' => '🎯', 'progress' => 0];

    protected $casts = [
        'target' => 'integer',
        'progress' => 'integer',
        'target_cents' => 'integer',
        'pocket_id' => 'integer',
        'habit_id' => 'integer',
        'starts_on' => 'immutable_date',
        'due_on' => 'immutable_date',
        'position' => 'integer',
    ];

    public function steps(): HasMany
    {
        return $this->hasMany(GoalStep::class)->orderBy('position')->orderBy('id');
    }
}
