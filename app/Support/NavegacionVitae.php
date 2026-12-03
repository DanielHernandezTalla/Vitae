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
        'hoy' => ['Hoy', 'home.home', 'house', null, ['hoy']],
        'tareas' => ['Tareas', 'tareas.index', 'square-check-big', 'tareas', ['tareas']],
        'rutina' => ['Rutina', 'rutina.index', 'sun', 'rutina', ['rutina']],
        'semana' => ['Mi semana', 'semana.index', 'calendar-days', 'semana', ['semana']],
        'diario' => ['Diario', 'diario.index', 'notebook-pen', 'diario', ['diario']],
        'finanzas' => ['Finanzas', 'finanzas.index', 'wallet', 'finanzas', ['finanzas']],
    ];

    /** Las 5 pestañas del celular: Mi semana vive dentro de Rutina (selector Hoy | Semana | Mi semana). */
    public const PESTANAS = ['hoy', 'tareas', 'rutina', 'diario', 'finanzas'];

    /** Módulos que comparten pestaña y carrusel en el celular (nombre de `modulos` en minúsculas). */
    public const GRUPOS_CARRUSEL = [
        'rutina' => ['rutina', 'semana'],
        'semana' => ['rutina', 'semana'],
    ];

    /** @return list<string>|null */
    public static function grupoCarrusel(?string $seccion): ?array
    {
        return self::GRUPOS_CARRUSEL[$seccion] ?? null;
    }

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

    /** Pestañas del celular. Si no tiene Rutina pero sí Mi semana, la pestaña lleva a Mi semana. */
    public static function pestanas(?User $usuario): array
    {
        $secciones = self::secciones($usuario);

        if (! isset($secciones['rutina']) && isset($secciones['semana'])) {
            $secciones['rutina'] = $secciones['semana'];
        }
        if (isset($secciones['rutina'])) {
            $secciones['rutina']['activa'] = ['rutina', 'semana'];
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
