<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En el subdominio de una app (chat, archivos: config/domains.php) solo responden sus rutas (/<app>/...) y el tiempo
 * real; cualquier otra ruta de GSK (incluidas las de api y el login de GSK) se manda al inicio de la app.
 * Es global (Kernel) porque corre antes de resolver la ruta.
 */
class SoloRutasApp
{
    public function handle(Request $request, Closure $next): Response
    {
        $app = self::appDelHost($request->getHost());
        if (! $app) {
            return $next($request);
        }

        // La raíz va directo a la app: la ruta "/" de GSK no tiene dominio y, según el orden en que carguen los
        // módulos (Notas carga después de Core), le ganaría a la "/" del subdominio y abriría el inicio de GSK
        if ($request->is('/')) {
            return redirect("/{$app}");
        }

        if ($request->is($app, "{$app}/*", 'broadcasting/*')) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'No encontrado.'], 404)
            : redirect("/{$app}");
    }

    /** La app (chat, archivos...) cuyo subdominio es $host, o null si es GSK u otro nombre */
    public static function appDelHost(string $host): ?string
    {
        foreach (config('domains') as $app => $dominio) {
            if ($app !== 'gsk' && $dominio && strcasecmp($host, $dominio) === 0) {
                return $app;
            }
        }

        return null;
    }
}
