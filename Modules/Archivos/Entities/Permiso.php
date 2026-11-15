<?php

namespace Modules\Archivos\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Elemento o carpeta compartido con un usuario o un rol de GSK. Lo compartido en una carpeta se hereda a su contenido.
 * El dueño no necesita permiso.
 */
class Permiso extends Model
{
    protected $connection = 'ARCHIVOS';

    protected $table = 'permisos';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = null;

    // De menor a mayor: cada nivel incluye a los anteriores
    public const NIVELES = ['ver', 'editar', 'administrar'];

    protected $fillable = [
        'elemento_id',
        'carpeta_id',
        'usuario_id',
        'rol_id',
        'nivel',
        'otorgado_por',
        'vence_at',
        'revocado_at',
        'revocado_por',
    ];

    protected $casts = [
        'id' => 'integer',
        'elemento_id' => 'integer',
        'carpeta_id' => 'integer',
        'usuario_id' => 'integer',
        'rol_id' => 'integer',
        'otorgado_por' => 'integer',
        'vence_at' => 'datetime',
        'revocado_at' => 'datetime',
        'revocado_por' => 'integer',
    ];

    public function elemento(): BelongsTo
    {
        return $this->belongsTo(Elemento::class);
    }

    public function carpeta(): BelongsTo
    {
        return $this->belongsTo(Carpeta::class);
    }

    /** Sin revocar y sin vencer */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereNull('revocado_at')
            ->where(fn ($q) => $q->whereNull('vence_at')->orWhere('vence_at', '>', now()));
    }
}
