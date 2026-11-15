<?php

namespace Modules\Archivos\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Registro de actividad: quién hizo qué con un archivo o carpeta. Sin llaves foráneas a propósito: el registro se
 * conserva aunque el archivo se borre definitivamente (por eso guarda el nombre). Lo ven los administradores.
 */
class Actividad extends Model
{
    protected $connection = 'ARCHIVOS';

    protected $table = 'actividad';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = null;

    public const ACCIONES = [
        'ver' => 'Vio',
        'descargar' => 'Descargó',
        'subir' => 'Subió',
        'crear_carpeta' => 'Creó la carpeta',
        'renombrar' => 'Renombró',
        'mover' => 'Movió',
        'compartir' => 'Compartió',
        'dejar_compartir' => 'Dejó de compartir',
        'borrar' => 'Mandó a la papelera',
        'restaurar' => 'Restauró',
        'version' => 'Subió una nueva versión de',
    ];

    protected $fillable = ['elemento_id', 'carpeta_id', 'nombre', 'usuario_id', 'accion', 'modulo', 'detalle', 'ip'];

    protected $casts = [
        'id' => 'integer',
        'elemento_id' => 'integer',
        'carpeta_id' => 'integer',
        'usuario_id' => 'integer',
    ];
}
