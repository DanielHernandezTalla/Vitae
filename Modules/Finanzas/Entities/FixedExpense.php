<?php

namespace Modules\Finanzas\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Gasto fijo: lo que pagas cada mes, qué día (si el mes es más corto, el último), de qué cuenta y con qué categoría.
 * Cada mes pagado es un FixedExpensePayment. Las reglas viven en Modules\Finanzas\Services\GastosFijos.
 */
class FixedExpense extends Model
{
    use BelongsToUser;

    protected $table = 'fixed_expenses';

    protected $fillable = ['name', 'amount_cents', 'day_of_month', 'account_id', 'category_id'];

    protected $casts = ['amount_cents' => 'integer', 'day_of_month' => 'integer'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FixedExpensePayment::class);
    }
}
