<?php

namespace Modules\Archivos\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Límite de espacio. ambito: general (sin ambito_id), rol (GSK.dbo.roles.id), usuario (GSK.dbo.users.id) o modulo
 * (CHAT...). limite_bytes NULL = sin límite. modo: bloqueo o aviso.
 */
class Cuota extends Model
{
    protected $connection = 'ARCHIVOS';

    protected $table = 'cuotas';

    const CREATED_AT = null;

    const UPDATED_AT = 'actualizado_at';

    protected $fillable = ['ambito', 'ambito_id', 'limite_bytes', 'modo', 'actualizado_por'];

    protected $casts = [
        'id' => 'integer',
        'limite_bytes' => 'integer',
        'actualizado_por' => 'integer',
    ];
}
