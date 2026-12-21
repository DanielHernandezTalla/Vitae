<?php

namespace Modules\Finanzas\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * El pago de un mes de un gasto fijo (month = día 1). Con transaction_id, el gasto anotado al confirmarlo; sin él,
 * marcado como pagado sin anotar nada. Si ese gasto se borra, el pago deja de contar (scope "vigentes").
 */
class FixedExpensePayment extends Model
{
    protected $table = 'fixed_expense_payments';

    protected $fillable = ['fixed_expense_id', 'month', 'transaction_id'];

    protected $casts = ['month' => 'immutable_date'];

    protected static function booted(): void
    {
        // Sin user_id: se ven solo los de los gastos fijos del usuario en sesión
        static::addGlobalScope('user', fn (Builder $query) => $query->whereHas('fixedExpense'));
    }

    public function fixedExpense(): BelongsTo
    {
        return $this->belongsTo(FixedExpense::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /** Los que siguen valiendo: marcados sin gasto o con su gasto sin borrar. */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('transaction_id')->orWhereHas('transaction'));
    }
}
