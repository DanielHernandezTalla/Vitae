<?php

namespace Modules\Finanzas\Entities;

use App\Casts\Decimal;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Compra o venta. quantity y price son decimales (texto, con brick/math); la comisión incluye IVA.
 * realized_gain_cents solo en ventas: (precio × cantidad − comisión) − costo promedio × cantidad.
 */
class StockTrade extends Model
{
    use BelongsToUser;

    public const LADOS = ['buy' => 'Compra', 'sell' => 'Venta'];

    protected $table = 'stock_trades';

    protected $fillable = [
        'account_id', 'security_id', 'side', 'quantity', 'price', 'commission_cents', 'traded_on', 'realized_gain_cents',
    ];

    protected $casts = [
        'quantity' => Decimal::class . ':6',
        'price' => Decimal::class . ':4',
        'commission_cents' => 'integer',
        'traded_on' => 'date',
        'realized_gain_cents' => 'integer',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function security(): BelongsTo
    {
        return $this->belongsTo(Security::class);
    }
}
