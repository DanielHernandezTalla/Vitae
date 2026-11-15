<?php

namespace Modules\Archivos\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Versión anterior de un elemento (la actual es elementos.archivo_id). Se guardan las últimas
 * config('archivos.versiones'); el contenido de las que salen lo borra la limpieza si ya nadie lo usa.
 */
class Version extends Model
{
    protected $connection = 'ARCHIVOS';

    protected $table = 'versiones';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = null;

    protected $fillable = ['elemento_id', 'archivo_id', 'numero', 'nombre', 'subido_por'];

    protected $casts = [
        'id' => 'integer',
        'elemento_id' => 'integer',
        'archivo_id' => 'integer',
        'numero' => 'integer',
        'subido_por' => 'integer',
    ];

    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class);
    }
}
