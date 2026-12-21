<?php

namespace Modules\Metas\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un paso de una meta. Sin user_id propio: solo se ven los de las metas del usuario en sesión. */
class GoalStep extends Model
{
    protected $table = 'goal_steps';

    protected $fillable = ['goal_id', 'title', 'done_at', 'position'];

    protected $casts = ['done_at' => 'datetime', 'position' => 'integer'];

    protected static function booted(): void
    {
        static::addGlobalScope('user', fn (Builder $query) => $query->whereHas('goal'));
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }
}
