<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Catálogos con AJAX: cuando un formulario se envía por fetch (Accept: application/json) y el controlador responde
 * con la forma de siempre (redirect()->back()->with('success'|'error', '...') o ->withErrors([...])), esa redirección
 * se convierte aquí en JSON: {success, message} con 200 (éxito) o 422 (error).
 *
 * Así los controladores no cambian: el mismo store/update/destroy sirve para el formulario normal (redirige) y para
 * x-modal-ajax / el borrado de x-tablas.delete-row (reciben JSON y la pantalla solo refresca la tabla).
 * Solo actúa en peticiones que no son GET y que piden JSON; el mensaje se saca de la sesión para que no vuelva a
 * aparecer en la siguiente página. Receta completa: docs/CATALOGOS-AJAX.md.
 */
class RespuestaAjax
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$response instanceof RedirectResponse || $request->isMethod('GET') || !$request->expectsJson() || !$request->hasSession()) {
            return $response;
        }

        $sesion = $request->session();

        if ($sesion->has('error')) {
            return $this->json(false, (string) $sesion->pull('error'), 422);
        }

        if ($sesion->has('errors')) {
            $bolsa = $sesion->pull('errors')->getBag('default');
            // Errores de campo (llave = nombre del input): el modal los pinta junto a cada campo
            $deCampo = array_filter($bolsa->toArray(), fn ($llave) => is_string($llave), ARRAY_FILTER_USE_KEY);

            return $this->json(false, implode(' ', $bolsa->all()) ?: 'No se pudo guardar.', 422, $deCampo);
        }

        $mensaje = $sesion->pull('success') ?? $sesion->pull('status') ?? 'Operación realizada correctamente.';

        return $this->json(true, (string) $mensaje);
    }

    private function json(bool $exito, string $mensaje, int $estado = 200, array $errores = []): JsonResponse
    {
        $datos = ['success' => $exito, 'message' => $mensaje];
        if ($errores) {
            $datos['errors'] = $errores;
        }

        return response()->json($datos, $estado);
    }
}
