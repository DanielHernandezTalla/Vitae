<?php

namespace Modules\Finanzas\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * De dónde te llega dinero (Nómina, Comisiones): a qué cuenta entra, con qué categoría, cada cuándo y cuánto llega
 * normalmente. Su reparto son sus reglas (IncomeRule); cada ingreso registrado con ella queda en IncomeSplit hasta
 * que el reparto se aprueba. Las reglas viven en Modules\Finanzas\Services\Reparto.
 */
class IncomeSource extends Model
{
    use BelongsToUser;

    public const FRECUENCIAS = ['week' => 'Semanal', 'fortnight' => 'Quincenal', 'month' => 'Mensual', 'other' => 'Variable'];

    protected $table = 'income_sources';

    protected $fillable = ['name', 'account_id', 'category_id', 'frequency', 'amount_cents', 'position'];

    protected $casts = ['amount_cents' => 'integer', 'position' => 'integer'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(IncomeRule::class)->orderBy('position')->orderBy('id');
    }

    public function splits(): HasMany
    {
        return $this->hasMany(IncomeSplit::class);
    }
}
