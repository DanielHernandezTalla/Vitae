<?php

namespace Modules\Finanzas\Entities;

use App\Casts\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Precio capturado de un instrumento en un día (uno por día: capturar otra vez lo reemplaza). */
class SecurityPrice extends Model
{
    protected $table = 'security_prices';

    protected $fillable = ['security_id', 'price', 'priced_on'];

    protected $casts = [
        'price' => Decimal::class . ':4',
        'priced_on' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('user', fn (Builder $query) => $query->whereHas('security'));
    }

    public function security(): BelongsTo
    {
        return $this->belongsTo(Security::class);
    }
}
