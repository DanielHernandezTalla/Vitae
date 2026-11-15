<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Ícono de Bootstrap Icons como SVG en línea (vendor/twbs/bootstrap-icons/icons/*.svg).
 *
 * Para lugares que siempre están a la vista y no deben parpadear al cargar (el riel del menú lateral): los
 * íconos de fuente (<i class="bi bi-…">) se ocultan hasta que llega la fuente; el SVG ya viene en el HTML.
 * Mide 1em y usa currentColor, igual que el ícono de fuente, así que se le aplican las mismas clases de tamaño
 * y color. Si el ícono no existe, regresa el <i> de siempre.
 *
 * Uso en Blade: {{ \App\Support\IconoSvg::html('bi bi-piggy-bank', 'text-lg') }}
 */
class IconoSvg
{
    /** @var array<string, string|null> SVG por nombre, leído una vez por petición */
    private static array $cache = [];

    public static function html(?string $clases, string $extra = ''): HtmlString
    {
        $nombre = self::nombre($clases);
        $svg = $nombre ? self::leer($nombre) : null;

        if (!$svg) {
            return new HtmlString('<i class="' . e(trim(($clases ?: 'bi bi-box') . ' ' . $extra)) . '"></i>');
        }

        $clase = trim('bi bi-' . $nombre . ' nl-svg ' . $extra);
        $svg = preg_replace('/\s(width|height)="16"/', ' $1="1em"', $svg, 2);
        $svg = preg_replace('/\sclass="[^"]*"/', ' class="' . e($clase) . '" aria-hidden="true"', $svg, 1);

        return new HtmlString($svg);
    }

    /** 'bi bi-piggy-bank' / 'bi-piggy-bank' → 'piggy-bank' */
    private static function nombre(?string $clases): ?string
    {
        foreach (preg_split('/\s+/', trim((string) $clases)) as $clase) {
            if (str_starts_with($clase, 'bi-') && preg_match('/^bi-[a-z0-9-]+$/', $clase)) {
                return substr($clase, 3);
            }
        }

        return null;
    }

    private static function leer(string $nombre): ?string
    {
        if (!array_key_exists($nombre, self::$cache)) {
            $ruta = base_path('vendor/twbs/bootstrap-icons/icons/' . $nombre . '.svg');
            self::$cache[$nombre] = is_file($ruta) ? trim(preg_replace('/\s+/', ' ', file_get_contents($ruta))) : null;
        }

        return self::$cache[$nombre];
    }
}
