<?php

namespace Modules\Finanzas\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Apartado: dinero separado dentro de una cuenta (efectivo, banco o inversión a la vista). No mueve el saldo:
 * Disponible = saldo − apartados. Las reglas viven en Modules\Finanzas\Services\Apartados.
 */
class AccountPocket extends Model
{
    protected $table = 'account_pockets';

    protected $fillable = ['account_id', 'name', 'icon', 'amount_cents', 'position'];

    protected $casts = ['amount_cents' => 'integer', 'position' => 'integer'];

    protected static function booted(): void
    {
        // Sin user_id: se ven solo los de las cuentas del usuario en sesión
        static::addGlobalScope('user', fn (Builder $query) => $query->whereHas('account'));

        // El reparto de un ingreso que iba a este apartado ya no tiene a dónde ir (sin cascada: SQL Server solo admite una)
        static::deleting(fn (AccountPocket $apartado) => IncomeRule::where('to_pocket_id', $apartado->id)->delete());
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
