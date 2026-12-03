<?php

namespace Modules\Finanzas\Entities;

use App\Casts\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tasa anual de una cuenta a la vista desde una fecha. annual_rate 0.1200 = 12 %. */
class AccountRate extends Model
{
    protected $table = 'account_rates';

    protected $fillable = ['account_id', 'annual_rate', 'effective_from'];

    // Decimal como texto exacto: las cuentas se hacen con brick/math, nunca con float
    protected $casts = [
        'annual_rate' => Decimal::class . ':4',
        'effective_from' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('user', fn (Builder $query) => $query->whereHas('account'));
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
