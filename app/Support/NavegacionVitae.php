<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Secciones de Vitae para la barra lateral (escritorio) y la barra de pestañas (celular).
 * Cada sección se muestra solo si el usuario tiene su permiso y su ruta ya existe.
 */
class NavegacionVitae
{
    /**
     * clave => [texto, ruta, ícono Lucide, permiso (null = todos), secciones que la marcan como activa]
     */
    public const SECCIONES = [
        'hoy' => ['Hoy', 'home.home', 'sun', null, ['hoy']],
        'tareas' => ['Tareas', 'tareas.index', 'square-check-big', 'tareas', ['tareas']],
        'rutina' => ['Rutina', 'rutina.index', 'sun', 'rutina', ['rutina']],
        'semana' => ['Mi semana', 'semana.index', 'calendar-days', 'semana', ['semana']],
        'metas' => ['Metas', 'metas.index', 'target', 'metas', ['metas']],
        'diario' => ['Diario', 'diario.index', 'notebook-pen', 'diario', ['diario']],
        'finanzas' => ['Finanzas', 'finanzas.index', 'wallet', 'finanzas', ['finanzas']],
    ];

    /** Pestañas del celular. "plan" junta las secciones de PLAN en una sola pestaña con un selector arriba. */
    public const PESTANAS = ['hoy', 'plan', 'finanzas', 'diario'];

    /** Secciones dentro de Plan, en el orden del selector (clave => texto corto). */
    public const PLAN = ['rutina' => 'Rutina', 'tareas' => 'Tareas', 'semana' => 'Semana', 'metas' => 'Metas'];

    /** @return array<string, array{texto: string, url: string, icono: string, activa: list<string>}> */
    public static function secciones(?User $usuario): array
    {
        $visibles = [];

        foreach (self::SECCIONES as $clave => [$texto, $ruta, $icono, $permiso, $activa]) {
            if ($permiso !== null && ! $usuario?->can($permiso)) {
                continue;
            }
            if (! Route::has($ruta)) {
                continue;
            }
            $visibles[$clave] = ['texto' => $texto, 'url' => route($ruta), 'icono' => $icono, 'activa' => $activa];
        }

        return $visibles;
    }

    /** El selector de Plan: las secciones permitidas, en orden. Vacío si no tiene ninguna. */
    public static function plan(?User $usuario): array
    {
        $secciones = self::secciones($usuario);
        $plan = [];
        foreach (self::PLAN as $clave => $texto) {
            if (isset($secciones[$clave])) {
                $plan[$clave] = ['texto' => $texto] + $secciones[$clave];
            }
        }

        return $plan;
    }

    /** Pestañas del celular. Plan abre la primera sección permitida (Rutina, si la tiene). */
    public static function pestanas(?User $usuario): array
    {
        $secciones = self::secciones($usuario);
        $plan = self::plan($usuario);
        if ($plan) {
            $secciones['plan'] = [
                'texto' => 'Plan',
                'url' => reset($plan)['url'],
                'icono' => 'list-checks',
                'activa' => array_keys(self::PLAN),
            ];
        }

        $pestanas = [];
        foreach (self::PESTANAS as $clave) {
            if (isset($secciones[$clave])) {
                $pestanas[$clave] = $secciones[$clave];
            }
        }

        return $pestanas;
    }
}
