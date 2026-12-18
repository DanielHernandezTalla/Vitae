<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Passkey;
use App\Providers\RouteServiceProvider;
use App\Services\LlavesDeAcceso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Entrar con huella: activar en un celular (Ajustes), quitarla y entrar con ella desde el login. */
class PasskeyController extends Controller
{
    public function __construct(private readonly LlavesDeAcceso $llaves) {}

    // ---------- Login (sin sesión) ----------

    public function loginOptions(Request $request)
    {
        return response()->json($this->llaves->opcionesEntrada($request));
    }

    public function login(Request $request)
    {
        $usuario = $this->llaves->validar($request, $request->validate(['id' => ['required', 'string', 'max:1024'], 'clientDataJSON' => ['required', 'string'], 'authenticatorData' => ['required', 'string'], 'signature' => ['required', 'string']]));
        Auth::login($usuario, true);
        $request->session()->regenerate();

        return response()->json(['ir' => redirect()->intended(RouteServiceProvider::HOME)->getTargetUrl()]);
    }

    // ---------- Ajustes ----------

    public function options(Request $request)
    {
        return response()->json($this->llaves->opcionesRegistro($request, $request->user()));
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'name' => ['nullable', 'string', 'max:60'],
            'clientDataJSON' => ['required', 'string'],
            'attestationObject' => ['required', 'string'],
        ]);
        $llave = $this->llaves->registrar($request, $request->user(), $datos, trim($datos['name'] ?? '') ?: 'Mi celular');

        return response()->json(['llave' => $this->json($llave), 'mensaje' => 'Listo: ya puedes entrar con tu huella en este celular.'], 201);
    }

    public function destroy(Request $request, Passkey $passkey)
    {
        $this->authorize('delete', $passkey);
        $passkey->delete();

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Se quitó la huella de '.$passkey->name.'.'])
            : back()->with('success', 'Se quitó la huella de '.$passkey->name.'.');
    }

    public static function json(Passkey $llave): array
    {
        return [
            'id' => $llave->id,
            'nombre' => $llave->name,
            'creada' => $llave->created_at?->toIso8601String(),
            'usada' => $llave->last_used_at?->toIso8601String(),
        ];
    }
}
