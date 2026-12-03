<?php

namespace Modules\Finanzas\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Un movimiento del libro. amount_cents con signo: entra +, sale −. Solo el servicio Ledger los crea,
 * para mantener balance_cents de la cuenta. Una transferencia son 2 filas con el mismo transfer_group.
 */
class Transaction extends Model
{
    use BelongsToUser, SoftDeletes;

    public const TIPOS = [
        'expense' => 'Gasto',
        'income' => 'Ingreso',
        'transfer' => 'Transferencia',
        'interest' => 'Rendimiento',
        'dividend' => 'Dividendo',
        'adjustment' => 'Ajuste',
        'deposit_lock' => 'Inversión a plazo',
        'deposit_release' => 'Vencimiento de inversión',
        'trade' => 'Operación en bolsa',
    ];

    protected $table = 'transactions';

    protected $fillable = [
        'account_id', 'type', 'amount_cents', 'category_id', 'transfer_group', 'term_deposit_id',
        'stock_trade_id', 'security_id', 'occurred_on', 'note',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'occurred_on' => 'date',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function termDeposit(): BelongsTo
    {
        return $this->belongsTo(TermDeposit::class);
    }

    public function stockTrade(): BelongsTo
    {
        return $this->belongsTo(StockTrade::class);
    }

    public function security(): BelongsTo
    {
        return $this->belongsTo(Security::class);
    }
}
