<?php

namespace Modules\Archivos\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * En qué registro de otro módulo se usa un elemento (chat.mensaje / 1520, contexto = conversación 15).
 * Quién puede ver el registro lo decide el módulo dueño, con el resolvedor que registra en TiposVinculo.
 */
class Vinculo extends Model
{
    protected $connection = 'ARCHIVOS';

    protected $table = 'vinculos';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = null;

    protected $fillable = [
        'elemento_id',
        'tipo',
        'registro_id',
        'contexto_id',
        'etiqueta',
        'vinculado_por',
        'eliminado_at',
        'eliminado_por',
    ];

    protected $casts = [
        'id' => 'integer',
        'elemento_id' => 'integer',
        'vinculado_por' => 'integer',
        'eliminado_at' => 'datetime',
        'eliminado_por' => 'integer',
    ];

    public function elemento(): BelongsTo
    {
        return $this->belongsTo(Elemento::class);
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereNull('eliminado_at');
    }
}
