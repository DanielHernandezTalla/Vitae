<?php

namespace Modules\Archivos\Http\Middleware;

use App\Http\Middleware\Authenticate;
use Illuminate\Http\Request;

/**
 * Igual que "auth" de GSK, pero sin sesión manda al login de Archivos en lugar del de GSK.
 */
class AutenticarArchivos extends Authenticate
{
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('archivos.login');
    }
}
