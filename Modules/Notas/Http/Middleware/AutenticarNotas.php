<?php

namespace Modules\Notas\Http\Middleware;

use App\Http\Middleware\Authenticate;
use Illuminate\Http\Request;

/**
 * Igual que "auth" de GSK, pero sin sesión manda al login de Notas en lugar del de GSK.
 */
class AutenticarNotas extends Authenticate
{
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('notas.login');
    }
}
