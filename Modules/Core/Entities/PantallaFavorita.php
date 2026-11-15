<?php

namespace Modules\Core\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Pantalla marcada con estrella por un usuario (menú lateral y accesos directos del home).
 * Tabla: docs/sql/2026-11-13_pantallas_favoritas.sql
 */
class PantallaFavorita extends Model
{
    protected $table = 'pantallas_favoritas';

    protected $fillable = ['user_id', 'type_permission_id', 'orden'];

    protected $casts = [
        'user_id' => 'integer',
        'type_permission_id' => 'integer',
        'orden' => 'integer',
    ];

    /**
     * Ids de favoritos del usuario en sesión, una sola consulta por petición (los usan el layout y el menú
     * lateral para pintar las estrellas desde el servidor). Si la tabla no existe en esa base, lista vacía.
     */
    public static function idsDelUsuarioActual(): array
    {
        $request = request();
        if (!$request->attributes->has('gsk.favoritos')) {
            try {
                $ids = auth()->check() ? static::idsDe((int) auth()->id())->all() : [];
            } catch (\Throwable $e) {
                $ids = [];
            }
            $request->attributes->set('gsk.favoritos', $ids);
        }

        return $request->attributes->get('gsk.favoritos');
    }

    /** Ids de las pantallas favoritas del usuario, en su orden. */
    public static function idsDe(int $userId): \Illuminate\Support\Collection
    {
        return static::where('user_id', $userId)
            ->orderBy('orden')
            ->orderBy('id')
            ->pluck('type_permission_id')
            ->map(fn ($id) => (int) $id);
    }
}
