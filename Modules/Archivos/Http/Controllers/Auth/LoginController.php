<?php

namespace Modules\Archivos\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

/**
 * Login de MTISS Archivos con su propia vista, contra los mismos usuarios de GSK. La sesión se comparte con GSK y el
 * chat por SESSION_DOMAIN: entrar en uno deja la sesión abierta en los demás, y salir de uno cierra todos.
 */
class LoginController extends Controller
{
    use AuthenticatesUsers;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        return view('archivos::auth.login');
    }

    protected function redirectTo(): string
    {
        return route('archivos.index');
    }

    /** Los usuarios dados de baja (activo = 0) no pueden entrar */
    protected function credentials(Request $request): array
    {
        return [...$request->only($this->username(), 'password'), 'activo' => 1];
    }

    protected function loggedOut(Request $request)
    {
        return redirect()->route('archivos.login');
    }
}
