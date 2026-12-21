<?php

namespace Modules\Finanzas\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Categoría de gasto o ingreso. Las transferencias no llevan categoría. */
class Category extends Model
{
    use BelongsToUser;

    public const TIPOS = ['expense' => 'Gasto', 'income' => 'Ingreso'];

    protected $table = 'categories';

    protected $fillable = ['type', 'name', 'icon', 'color', 'position', 'archived_at'];

    protected $casts = [
        'position' => 'integer',
        'archived_at' => 'datetime',
    ];

    /** Presupuestos de la categoría, del más viejo al más nuevo (Services\Presupuesto). */
    public function budgets(): HasMany
    {
        return $this->hasMany(CategoryBudget::class)->orderBy('starts_on');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
