<?php

namespace Modules\Finanzas\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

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

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
