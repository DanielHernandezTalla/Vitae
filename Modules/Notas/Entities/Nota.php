<?php

namespace Modules\Notas\Entities;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una nota (sticky note). Quién la ve y cómo la acomoda cada quien está en accesos.
 */
class Nota extends Model
{
    protected $connection = 'NOTAS';

    protected $table = 'notas';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = 'actualizado_at';

    protected $fillable = ['titulo', 'contenido', 'color', 'hoja', 'lista', 'ruta', 'url', 'etiqueta', 'creado_por', 'actualizado_por', 'eliminado_at'];

    protected $casts = [
        'id' => 'integer',
        'creado_por' => 'integer',
        'actualizado_por' => 'integer',
        'creado_at' => 'datetime',
        'actualizado_at' => 'datetime',
        'eliminado_at' => 'datetime',
    ];

    /**
     * Checklist: [{id, texto, hecho}]. Se guarda como JSON sin escapar acentos (é) para que la búsqueda con LIKE
     * los encuentre; por eso no se usa el cast 'array'.
     */
    protected function lista(): Attribute
    {
        return Attribute::make(
            get: fn (?string $valor) => $valor ? (json_decode($valor, true) ?: []) : [],
            set: fn (?array $valor) => $valor ? json_encode(array_values($valor), JSON_UNESCAPED_UNICODE) : null,
        );
    }

    public function accesos(): HasMany
    {
        return $this->hasMany(Acceso::class);
    }

    /** Marca de la última edición: el cliente la manda al guardar para detectar que alguien más la cambió */
    public function version(): string
    {
        return $this->actualizado_at->format('Y-m-d H:i:s.v');
    }
}
