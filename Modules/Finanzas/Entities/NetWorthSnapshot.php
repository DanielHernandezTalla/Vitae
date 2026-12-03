<?php

namespace Modules\Finanzas\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

/** Foto diaria del patrimonio (23:59), por grupo y neto. */
class NetWorthSnapshot extends Model
{
    use BelongsToUser;

    protected $table = 'net_worth_snapshots';

    protected $fillable = ['taken_on', 'available_cents', 'passive_cents', 'stocks_cents', 'debts_cents', 'net_worth_cents'];

    protected $casts = [
        'taken_on' => 'date',
        'available_cents' => 'integer',
        'passive_cents' => 'integer',
        'stocks_cents' => 'integer',
        'debts_cents' => 'integer',
        'net_worth_cents' => 'integer',
    ];
}
