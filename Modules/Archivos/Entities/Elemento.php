<?php

namespace Modules\Archivos\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Lo que ve el usuario: nombre, carpeta y dueño, apuntando al contenido físico (archivo). Dos usuarios con el mismo
 * PDF son dos elementos y un archivo. modulo NULL = archivo personal; con módulo (CHAT...) es de solo lectura en el
 * explorador y solo lo cambia el módulo dueño. uuid es el identificador que va en las URLs.
 */
class Elemento extends Model
{
    protected $connection = 'ARCHIVOS';

    protected $table = 'elementos';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = 'actualizado_at';

    protected $fillable = [
        'archivo_id',
        'nombre',
        'extension',
        'carpeta_id',
        'dueno_id',
        'modulo',
        'version',
        'eliminado_at',
        'eliminado_por',
    ];

    protected $casts = [
        'id' => 'integer',
        'archivo_id' => 'integer',
        'carpeta_id' => 'integer',
        'dueno_id' => 'integer',
        'version' => 'integer',
        'eliminado_at' => 'datetime',
        'eliminado_por' => 'integer',
    ];

    // El uuid se genera aquí (y no con el DEFAULT de la base) para tenerlo en cuanto se crea el registro
    protected static function booted(): void
    {
        static::creating(fn (self $e) => $e->uuid ??= (string) Str::uuid());
    }

    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class);
    }

    public function carpeta(): BelongsTo
    {
        return $this->belongsTo(Carpeta::class);
    }

    public function vinculos(): HasMany
    {
        return $this->hasMany(Vinculo::class);
    }

    public function permisos(): HasMany
    {
        return $this->hasMany(Permiso::class);
    }

    public function esPersonal(): bool
    {
        return $this->modulo === null;
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereNull('eliminado_at');
    }
}
