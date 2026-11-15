<?php

namespace Modules\Core\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Modulo extends Model
{
    protected $table = 'modulos';

    protected $fillable = [
        'name',
        'icono',
        'color',
        'codigo',
        'route_name',
        'orden',
        'activo',
    ];

    // Color del manual de identidad cuando la base todavía guarda el nombre de Tailwind (antes del script
    // database/scripts/2026-11-03_01_modulos_color_codigo.sql) o no tiene color
    private const COLOR_POR_NOMBRE = [
        'indigo' => '#4338CA', 'purple' => '#7C3AED', 'violet' => '#7C3AED', 'orange' => '#C2410C', 'pink' => '#BE185D',
        'blue' => '#1D4ED8', 'red' => '#B91C1C', 'emerald' => '#047857', 'green' => '#15803D', 'amber' => '#B45309',
        'slate' => '#475569', 'teal' => '#0F766E', 'cyan' => '#0E7490', 'sky' => '#0369A1', 'rose' => '#E11D48',
    ];

    /** Color del módulo en hex (#RRGGBB), seguro para usarlo en style="" */
    public function getColorHexAttribute(): string
    {
        $color = trim((string) $this->color);
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            return strtoupper($color);
        }

        return self::COLOR_POR_NOMBRE[explode('-', strtolower($color))[0]] ?? '#4338CA';
    }

    /** Código de dos letras del sello; si falta, las dos primeras letras del nombre */
    public function getCodigoSelloAttribute(): string
    {
        return mb_strtoupper($this->codigo ?: mb_substr((string) $this->name, 0, 2));
    }

    protected $casts = [
        'activo' => 'boolean',
        'orden' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function categorias(): HasMany
    {
        return $this->hasMany(CategoryTypePermission::class, 'modulo_id', 'id');
    }

    public function pantallas(): HasManyThrough
    {
        return $this->hasManyThrough(
            TypePermission::class,
            CategoryTypePermission::class,
            'modulo_id',                    // Llave en category_type_permissions
            'category_type_permissions_id', // Llave en type_permissions
            'id',                            // Llave en modulos
            'id'                             // Llave en category_type_permissions
        );
    }

    public function scopeActivos(mixed $query)
    {
        return $query->where('activo', true);
    }

    public function scopeOrdenados(mixed $query)
    {
        return $query->orderBy('orden');
    }
}
