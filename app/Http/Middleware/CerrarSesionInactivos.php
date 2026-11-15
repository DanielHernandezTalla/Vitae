<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si un usuario se da de baja (users.activo = 0) mientras tiene una sesión abierta, se le cierra en su siguiente
 * petición, en GSK y en sus apps (comparten la sesión).
 */
class CerrarSesionInactivos
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && ! Auth::user()->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tu usuario está dado de baja.'], 401);
            }

            // En el subdominio de una app (chat, archivos), a su propio login
            $app = SoloRutasApp::appDelHost($request->getHost());
            $login = $app ? "{$app}.login" : 'login';

            return redirect()->route($login)->with('status', 'Tu usuario está dado de baja. Si es un error, contacta a Sistemas.');
        }

        return $next($request);
    }
}
