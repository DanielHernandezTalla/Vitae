<?php

namespace Modules\Notas\Services;

/**
 * Configuración que recibe notasApp() en el navegador (partials/script): rutas de las acciones, colores, hojas y
 * límites. La usan la app (rutas notas.*, en el subdominio) y el panel de las pantallas de GSK (rutas notas.panel.*,
 * relativas para que vayan al mismo sitio donde está el usuario).
 */
class ConfigCliente
{
    public static function para(string $prefijo, bool $relativas = false, ?array $pantalla = null): array
    {
        $r = fn (string $nombre, array $params = []) => route($prefijo.$nombre, $params, ! $relativas);

        return array_filter([
            'rutas' => [
                'datos' => $r('datos'),
                'contar' => $r('contar'),
                'candidatos' => $r('candidatos'),
                'orden' => $r('orden'),
                'store' => $r('store'),
                // '/0' se reemplaza por el id de la nota (y __E__ por el del elemento del checklist)
                'nota' => $r('update', ['nota' => 0]),
                'preferencias' => $r('preferencias', ['nota' => 0]),
                'marcar' => $r('marcar', ['nota' => 0, 'elemento' => '__E__']),
                'ligar' => $r('ligar', ['nota' => 0]),
                'mover' => $r('mover', ['nota' => 0]),
                'carpetas' => $r('carpetas.index'),
                'carpeta' => $r('carpetas.update', ['carpeta' => 0]),
                'carpetaCompartir' => $r('carpetas.compartir.index', ['carpeta' => 0]),
                'carpetaDejarDeCompartir' => $r('carpetas.compartir.destroy', ['carpeta' => 0, 'usuario' => 0]),
                'compartir' => $r('compartir.index', ['nota' => 0]),
                'dejarDeCompartir' => $r('compartir.destroy', ['nota' => 0, 'usuario' => 0]),
            ],
            'colores' => config('notas.colores'),
            'hojas' => config('notas.hojas'),
            'coloresCarpeta' => config('notas.colores_carpeta'),
            'max' => config('notas.max_contenido'),
            'maxElemento' => config('notas.max_elemento'),
            // Solo en el panel: { ruta, titulo } de la pantalla actual
            'pantalla' => $pantalla,
        ], fn ($v) => $v !== null);
    }
}
