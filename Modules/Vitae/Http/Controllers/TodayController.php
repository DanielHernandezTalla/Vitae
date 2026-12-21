<?php

namespace Modules\Vitae\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Support\NavegacionVitae;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Vitae\Services\Hoy;

/**
 * Hoy: "¿qué tengo hoy y cómo voy?". Un bloque por módulo permitido, en la hora local del usuario. Con JSON
 * responde los mismos datos para refrescar los bloques al volver a la app, sin recargar la página.
 */
class TodayController extends Controller
{
    public function index(Request $request, Hoy $hoy): View|JsonResponse
    {
        $datos = $hoy->datos($request->user());

        if ($request->wantsJson()) {
            return response()->json($datos);
        }

        return view('vitae::hoy', [
            'hoy' => $datos,
            'secciones' => NavegacionVitae::secciones($request->user()),
            // La campana: avisos sin leer (Ajustes › Avisos; los arma vitae:avisos)
            'avisosSinLeer' => Notice::whereNull('read_at')->count(),
        ]);
    }
}
