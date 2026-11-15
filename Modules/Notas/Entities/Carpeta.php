<?php

namespace Modules\Notas\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Carpeta de notas (árbol: padre_id). ruta = camino de ids con la propia al final ('1/5/9/'), para encontrar todo lo
 * de adentro con LIKE 'ruta%'. Siempre tiene dueño; compartirla (CarpetaAcceso) comparte todo lo de adentro.
 */
class Carpeta extends Model
{
    protected $connection = 'NOTAS';

    protected $table = 'carpetas';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = null;

    protected $fillable = ['dueno_id', 'padre_id', 'nombre', 'color', 'ruta', 'orden', 'creado_por'];

    protected $casts = [
        'id' => 'integer',
        'dueno_id' => 'integer',
        'padre_id' => 'integer',
        'orden' => 'integer',
        'creado_por' => 'integer',
    ];

    public function accesos(): HasMany
    {
        return $this->hasMany(CarpetaAcceso::class);
    }

    /** Ids de la carpeta y sus ancestros, de la raíz a ella */
    public function camino(): array
    {
        return array_map('intval', array_filter(explode('/', $this->ruta)));
    }
}
