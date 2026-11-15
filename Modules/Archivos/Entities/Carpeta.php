<?php

namespace Modules\Archivos\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Carpeta personal. ruta son los ids desde la raíz, incluida la propia ('1/5/9/'): con ella salen las subcarpetas
 * (ruta LIKE '1/5/%'), el camino de migas y la herencia de permisos sin recorrer el árbol.
 */
class Carpeta extends Model
{
    protected $connection = 'ARCHIVOS';

    protected $table = 'carpetas';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = 'actualizado_at';

    protected $fillable = [
        'nombre',
        'padre_id',
        'ruta',
        'dueno_id',
        'eliminado_at',
        'eliminado_por',
    ];

    protected $casts = [
        'id' => 'integer',
        'padre_id' => 'integer',
        'dueno_id' => 'integer',
        'eliminado_at' => 'datetime',
        'eliminado_por' => 'integer',
    ];

    // El uuid se genera aquí (y no con el DEFAULT de la base) para tenerlo en cuanto se crea el registro
    protected static function booted(): void
    {
        static::creating(fn (self $c) => $c->uuid ??= (string) Str::uuid());
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'padre_id');
    }

    public function elementos(): HasMany
    {
        return $this->hasMany(Elemento::class);
    }

    /** Ids de la carpeta y de todas las que la contienen, de la raíz hacia abajo */
    public function idsRuta(): array
    {
        return array_map('intval', array_filter(explode('/', (string) $this->ruta)));
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereNull('eliminado_at');
    }
}
