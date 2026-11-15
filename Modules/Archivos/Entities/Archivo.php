<?php

namespace Modules\Archivos\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Contenido físico de un archivo. El hash SHA-256 evita duplicados: subir algo que ya existe reutiliza este renglón.
 * hash_original es el de lo que se subió cuando la imagen se comprimió.
 * disco = 'bd': el contenido está en la tabla contenidos (bloques); otro valor: archivo anterior en un disco de Laravel (ruta).
 */
class Archivo extends Model
{
    protected $connection = 'ARCHIVOS';

    protected $table = 'archivos';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = null;

    protected $fillable = [
        'hash',
        'hash_original',
        'disco',
        'ruta',
        'nombre_original',
        'extension',
        'mime',
        'tamano',
        'tamano_original',
        'ancho',
        'alto',
        'subido_por',
        'eliminado_at',
        'bloques',
        'miniatura_id',
    ];

    protected $casts = [
        'id' => 'integer',
        'tamano' => 'integer',
        'tamano_original' => 'integer',
        'ancho' => 'integer',
        'alto' => 'integer',
        'subido_por' => 'integer',
        'eliminado_at' => 'datetime',
        'bloques' => 'integer',
        'miniatura_id' => 'integer',
    ];

    public function accesos(): HasMany
    {
        return $this->hasMany(Acceso::class);
    }
}
