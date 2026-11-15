<?php

namespace Modules\Archivos\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dónde se usa un archivo (p. ej. CHAT / conversacion / 15). Compartir es dar acceso, no copiar el archivo.
 * El módulo dueño del recurso decide quién lo puede ver.
 */
class Acceso extends Model
{
    protected $connection = 'ARCHIVOS';

    protected $table = 'accesos';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = null;

    protected $fillable = [
        'archivo_id',
        'modulo',
        'recurso_tipo',
        'recurso_id',
        'otorgado_por',
        'revocado_at',
        'revocado_por',
    ];

    protected $casts = [
        'id' => 'integer',
        'archivo_id' => 'integer',
        'otorgado_por' => 'integer',
        'revocado_at' => 'datetime',
        'revocado_por' => 'integer',
    ];

    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class);
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereNull('revocado_at');
    }
}
