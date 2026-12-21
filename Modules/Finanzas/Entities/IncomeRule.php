<?php

namespace Modules\Finanzas\Entities;

use App\Casts\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una parte del reparto de un ingreso: un porcentaje de lo que entra (percent, 0 a 100) o una cantidad fija
 * (amount_cents), hacia otra cuenta o hacia un apartado (to_pocket_id, que vive en to_account_id).
 */
class IncomeRule extends Model
{
    protected $table = 'income_rules';

    protected $fillable = ['income_source_id', 'kind', 'percent', 'amount_cents', 'to_account_id', 'to_pocket_id', 'position'];

    protected $casts = [
        'percent' => Decimal::class.':4',
        'amount_cents' => 'integer',
        'position' => 'integer',
    ];

    protected static function booted(): void
    {
        // Sin user_id: se ven solo las de las fuentes del usuario en sesión
        static::addGlobalScope('user', fn (Builder $query) => $query->whereHas('source'));
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(IncomeSource::class, 'income_source_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function toPocket(): BelongsTo
    {
        return $this->belongsTo(AccountPocket::class, 'to_pocket_id');
    }
}
