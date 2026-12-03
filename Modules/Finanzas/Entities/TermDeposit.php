<?php

namespace Modules\Finanzas\Entities;

use App\Casts\Decimal;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Inversión a plazo (CETES, pagaré). La ganancia estimada es bruta (capital × tasa × días / 360);
 * lo que cuenta es actual_interest_cents, el interés neto que se captura al liquidar.
 */
class TermDeposit extends Model
{
    use BelongsToUser;

    public const ESTADOS = ['active' => 'Activa', 'matured' => 'Por liquidar', 'settled' => 'Liquidada'];

    public const PAGOS = ['at_maturity' => 'Al vencimiento', 'monthly' => 'Cada mes'];

    protected $table = 'term_deposits';

    protected $fillable = [
        'account_id', 'name', 'principal_cents', 'annual_rate', 'started_on', 'term_days', 'matures_on',
        'estimated_interest_cents', 'payout', 'actual_interest_cents', 'status', 'settled_on', 'renewed_from_id',
    ];

    protected $casts = [
        'principal_cents' => 'integer',
        'annual_rate' => Decimal::class . ':4',
        'started_on' => 'date',
        'term_days' => 'integer',
        'matures_on' => 'date',
        'estimated_interest_cents' => 'integer',
        'actual_interest_cents' => 'integer',
        'settled_on' => 'date',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'renewed_from_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
