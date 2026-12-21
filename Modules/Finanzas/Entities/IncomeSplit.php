<?php

namespace Modules\Finanzas\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un ingreso de una fuente con reparto: pending (por repartir) o done (aprobado; moves = cuántos movimientos hizo). */
class IncomeSplit extends Model
{
    protected $table = 'income_splits';

    protected $fillable = ['income_source_id', 'transaction_id', 'status', 'moves', 'decided_at'];

    protected $casts = ['moves' => 'integer', 'decided_at' => 'datetime'];

    protected static function booted(): void
    {
        // Sin user_id: se ven solo los de las fuentes del usuario, y no los de un ingreso borrado
        static::addGlobalScope('user', fn (Builder $query) => $query->whereHas('source')->whereHas('transaction'));
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(IncomeSource::class, 'income_source_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }
}
