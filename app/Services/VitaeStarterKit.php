<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Finanzas\Entities\Category;
use Modules\Semana\Entities\ScheduleRow;
use Modules\Semana\Entities\ScheduleTag;

/**
 * Configuración inicial de un usuario nuevo: categorías de finanzas y filas y etiquetas de Mi semana,
 * sin actividades (la rutina y la semana tipo de Daniel salen del Anexo, en el seeder de la Fase 2).
 * Repetible: cada grupo se siembra solo si el usuario todavía no tiene ninguno.
 */
class VitaeStarterKit
{
    /** [nombre, emoji, color] */
    public const GASTOS = [
        ['Comida', '🍽️', '#E08A4F'],
        ['Súper', '🛒', '#2FA37C'],
        ['Transporte', '🚗', '#2E9BD6'],
        ['Casa', '🏠', '#8A94A6'],
        ['Servicios', '💡', '#D9B84A'],
        ['Salud', '💊', '#E0566B'],
        ['Gym', '🏋️', '#E5A93B'],
        ['Ropa', '👕', '#8B6FD6'],
        ['Entretenimiento', '🎬', '#7C8CE0'],
        ['Regalos', '🎁', '#E0566B'],
        ['Educación', '📚', '#2E9BD6'],
        ['Suscripciones', '📱', '#8B6FD6'],
        // Pagos de tarjeta o crédito: la parte de intereses cuenta como gasto en esta categoría
        ['Intereses', '💳', '#C2483F'],
        ['Otros gastos', '📦', '#8A94A6'],
    ];

    public const INGRESOS = [
        ['Sueldo', '💼', '#2F8A68'],
        ['Ventas', '🏷️', '#2FA37C'],
        ['Regalos recibidos', '🎁', '#E0566B'],
        ['Reembolsos', '↩️', '#2E9BD6'],
        ['Otros ingresos', '💰', '#8A94A6'],
    ];

    public const FILAS_SEMANA = ['Despertar', 'Gym', 'Trabajo', 'Tarde y noche', 'Dejar listo', 'Dormir'];

    /** La leyenda de "Mi semana organizada" */
    public const ETIQUETAS_SEMANA = [
        ['Gym', '#E5A93B'],
        ['Trabajo', '#8A94A6'],
        ['Cocinar', '#2FA37C'],
        ['Novia', '#E0566B'],
        ['Dejar listo', '#2E9BD6'],
        ['Pendientes de la semana', '#8B6FD6'],
        ['Descanso', '#7C8CE0'],
    ];

    public function sembrar(User $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $this->categorias($usuario);
            $this->semana($usuario);
        });
    }

    private function categorias(User $usuario): void
    {
        if (Category::deUsuario($usuario)->exists()) {
            return;
        }

        foreach (['expense' => self::GASTOS, 'income' => self::INGRESOS] as $tipo => $lista) {
            foreach ($lista as $i => [$nombre, $icono, $color]) {
                $this->crear(new Category([
                    'type' => $tipo, 'name' => $nombre, 'icon' => $icono, 'color' => $color, 'position' => $i + 1,
                ]), $usuario);
            }
        }
    }

    private function semana(User $usuario): void
    {
        if (! ScheduleRow::deUsuario($usuario)->exists()) {
            foreach (self::FILAS_SEMANA as $i => $nombre) {
                $this->crear(new ScheduleRow(['name' => $nombre, 'position' => $i + 1]), $usuario);
            }
        }

        if (! ScheduleTag::deUsuario($usuario)->exists()) {
            foreach (self::ETIQUETAS_SEMANA as $i => [$nombre, $color]) {
                $this->crear(new ScheduleTag(['name' => $nombre, 'color' => $color, 'position' => $i + 1]), $usuario);
            }
        }
    }

    /** Guarda el modelo a nombre del usuario (no del que tiene la sesión, p. ej. el administrador que lo dio de alta) */
    private function crear($modelo, User $usuario): void
    {
        $modelo->user_id = $usuario->id;
        $modelo->save();
    }
}
