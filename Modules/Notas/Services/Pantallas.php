<?php

namespace Modules\Notas\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

/**
 * La pantalla de GSK a la que se liga una nota. Se identifica por el nombre de la ruta (datos.users.show): cuenta la
 * pantalla, no el registro. Guarda también la URL exacta (enlace "ir") y una etiqueta para mostrar (Core · Usuarios).
 */
class Pantallas
{
    /**
     * @param  string  $ruta  nombre de la ruta de la pantalla
     * @param  string  $url  URL completa donde está el usuario (debe ser del mismo sitio que la petición)
     * @param  string|null  $titulo  título de la página, para la etiqueta cuando la pantalla no está en el catálogo
     * @return array{ruta: string, url: string, etiqueta: string}
     */
    public function resolver(string $ruta, string $url, ?string $titulo, string $host): array
    {
        if (! Route::has($ruta)) {
            throw ValidationException::withMessages(['pantalla' => 'Esa pantalla no existe.']);
        }
        // Solo URLs de este mismo sitio (el enlace se muestra después a otras personas)
        $partes = parse_url($url);
        if (! in_array($partes['scheme'] ?? '', ['http', 'https'], true) || strcasecmp($partes['host'] ?? '', $host) !== 0) {
            throw ValidationException::withMessages(['pantalla' => 'La dirección de la pantalla no es válida.']);
        }

        return ['ruta' => $ruta, 'url' => mb_substr($url, 0, 1000), 'etiqueta' => mb_substr($this->etiqueta($ruta, $partes['path'] ?? '/', $titulo), 0, 200)];
    }

    /**
     * Del catálogo de pantallas (type_permissions): "Módulo · Pantalla". Si la ruta exacta no está (p. ej. el detalle
     * datos.users.show), se usa la pantalla hermana (datos.users.index) más el título de la página. Si tampoco, el
     * módulo de la URL más el título.
     */
    private function etiqueta(string $ruta, string $path, ?string $titulo): string
    {
        $titulo = trim((string) $titulo);
        $catalogo = fn () => DB::table('type_permissions as tp')
            ->leftJoin('category_type_permissions as c', 'c.id', '=', 'tp.category_type_permissions_id')
            ->leftJoin('modulos as m', 'm.id', '=', 'c.modulo_id')
            ->select('tp.name', 'tp.route_name', 'm.name as modulo');

        if ($exacta = $catalogo()->where('tp.route_name', $ruta)->first()) {
            return $this->unir($exacta->modulo, $exacta->name);
        }

        $base = str_contains($ruta, '.') ? substr($ruta, 0, strrpos($ruta, '.')) : $ruta;
        $hermana = $catalogo()->where('tp.route_name', 'like', str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $base).'.%')
            ->orderByRaw("CASE WHEN tp.route_name LIKE '%.index' THEN 0 ELSE 1 END")->first();
        if ($hermana) {
            return $this->unir($hermana->modulo, $hermana->name, $titulo !== $hermana->name ? $titulo : null);
        }

        $segmento = strtolower(explode('/', trim($path, '/'))[0] ?? '');
        $modulo = $segmento !== '' ? DB::table('modulos')->whereRaw('LOWER(name) = ?', [$segmento])->value('name') : null;

        return $this->unir($modulo ?? 'ERP MTISS', $titulo !== '' ? $titulo : $ruta);
    }

    private function unir(?string ...$partes): string
    {
        return implode(' · ', array_filter($partes, fn ($p) => $p !== null && $p !== ''));
    }
}
