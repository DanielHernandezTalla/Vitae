<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class ModeOffline
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $mode = env('APP_MODE');

        if ($mode != 'Offline') {
            // Si el proyecto no es Offline, que no te deje acceder
            Session::flash('error_message', 'Esta ruta solo está disponible en modo Offline.');
            abort(403, 'Acceso denegado. Esta ruta solo está disponible en modo Offline.');
        }
        return $next($request);
    }
}
