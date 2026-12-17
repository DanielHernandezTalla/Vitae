<?php

namespace Modules\Finanzas\Entities;

use App\Casts\Decimal;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una cuenta: donde vive cada peso. Su saldo = saldo inicial + suma de sus movimientos; balance_cents es
 * una caché que solo mantiene el servicio Ledger (nunca se escribe a mano). Deudas en negativo.
 */
class Account extends Model
{
    use BelongsToUser;

    public const TIPOS = [
        'cash' => 'Efectivo',
        'bank' => 'Cuenta bancaria / ahorro',
        'fixed_term' => 'Inversión a plazo',
        'demand_yield' => 'Inversión a la vista',
        'brokerage' => 'Casa de bolsa',
        'credit_card' => 'Tarjeta de crédito',
        'loan' => 'Crédito personal',
    ];

    /** Grupo de patrimonio de cada tipo de cuenta */
    public const GRUPOS = [
        'cash' => 'available',
        'bank' => 'available',
        'fixed_term' => 'passive',
        'demand_yield' => 'passive',
        'brokerage' => 'stocks',
        'credit_card' => 'debts',
        'loan' => 'debts',
    ];

    /** Cada cuánto se paga un crédito personal */
    public const FRECUENCIAS = [
        'monthly' => 'Mensual',
        'biweekly' => 'Quincenal',
    ];

    public const NOMBRES_GRUPO = [
        'available' => 'Disponible',
        'passive' => 'Inversión pasiva',
        'stocks' => 'Acciones',
        'debts' => 'Deudas',
    ];

    protected $table = 'accounts';

    protected $fillable = [
        'name', 'institution', 'kind', 'opening_balance_cents', 'opened_on', 'credit_limit_cents',
        'statement_day', 'due_day', 'loan_original_cents', 'loan_monthly_payment_cents', 'loan_ends_on',
        'loan_monthly_rate', 'loan_frequency', 'loan_payments', 'loan_first_payment_on',
        'color', 'position', 'hidden_in_summary', 'archived_at',
    ];

    protected $casts = [
        'opening_balance_cents' => 'integer',
        'balance_cents' => 'integer',
        'credit_limit_cents' => 'integer',
        'statement_day' => 'integer',
        'due_day' => 'integer',
        'loan_original_cents' => 'integer',
        'loan_monthly_payment_cents' => 'integer',
        'opened_on' => 'date',
        'loan_ends_on' => 'date',
        // Tasa MENSUAL en % como texto exacto (brick/math): '2.9990'
        'loan_monthly_rate' => Decimal::class.':4',
        'loan_payments' => 'integer',
        'loan_first_payment_on' => 'date',
        'position' => 'integer',
        'hidden_in_summary' => 'boolean',
        'archived_at' => 'datetime',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(AccountRate::class)->orderBy('effective_from');
    }

    public function termDeposits(): HasMany
    {
        return $this->hasMany(TermDeposit::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function group(): string
    {
        return self::GRUPOS[$this->kind];
    }

    public function isDebt(): bool
    {
        return $this->group() === 'debts';
    }

    public function kindLabel(): string
    {
        return self::TIPOS[$this->kind] ?? $this->kind;
    }
}
