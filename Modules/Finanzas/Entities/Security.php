<?php

namespace Modules\Finanzas\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Instrumento de la casa de bolsa (ETF o acción), con su clave de pizarra. */
class Security extends Model
{
    use BelongsToUser;

    public const TIPOS = ['etf' => 'ETF', 'stock' => 'Acción'];

    protected $table = 'securities';

    protected $fillable = ['ticker', 'name', 'kind'];

    public function prices(): HasMany
    {
        return $this->hasMany(SecurityPrice::class)->orderBy('priced_on');
    }

    public function latestPrice(): HasOne
    {
        return $this->hasOne(SecurityPrice::class)->ofMany('priced_on', 'max');
    }

    public function trades(): HasMany
    {
        return $this->hasMany(StockTrade::class);
    }
}
