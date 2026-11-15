<?php

namespace Modules\Notas\Entities;

use Illuminate\Database\Eloquent\Model;

/** Carpeta compartida con un usuario ('ver' o 'editar'); aplica a todo lo de adentro */
class CarpetaAcceso extends Model
{
    protected $connection = 'NOTAS';

    protected $table = 'carpeta_accesos';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = null;

    protected $fillable = ['carpeta_id', 'usuario_id', 'nivel', 'otorgado_por'];

    protected $casts = [
        'id' => 'integer',
        'carpeta_id' => 'integer',
        'usuario_id' => 'integer',
        'otorgado_por' => 'integer',
    ];
}
