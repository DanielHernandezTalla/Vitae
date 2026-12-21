<?php

namespace Modules\Finanzas\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Presupuesto de una categoría de gasto desde una fecha (starts_on = inicio de su periodo). Un cambio es una fila nueva,
 * así cada periodo del historial se compara con el presupuesto que tenía. amount_cents = 0: sin presupuesto desde ahí.
 * Las reglas viven en Modules\Finanzas\Services\Presupuesto.
 */
class CategoryBudget extends Model
{
    public const PERIODOS = ['week' => 'Semana', 'fortnight' => 'Quincena', 'month' => 'Mes'];

    protected $table = 'category_budgets';

    protected $fillable = ['category_id', 'period', 'amount_cents', 'starts_on'];

    protected $casts = ['amount_cents' => 'integer', 'starts_on' => 'immutable_date'];

    protected static function booted(): void
    {
        // Sin user_id: se ven solo los de las categorías del usuario en sesión
        static::addGlobalScope('user', fn (Builder $query) => $query->whereHas('category'));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
