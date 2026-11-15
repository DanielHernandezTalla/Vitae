<?php

namespace Modules\Archivos\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Archivos\Services\CuotasService;
use Modules\Archivos\Services\ExploradorService;

/**
 * Pantalla del explorador y los listados que pide (JSON). Los permisos se validan en ExploradorService, en el
 * servidor, en cada listado.
 */
class ExploradorController extends Controller
{
    public function __construct(private ExploradorService $explorador)
    {
        $this->middleware('can:archivos.index');
    }

    public function index()
    {
        return view('archivos::explorador.index');
    }

    /** Mis archivos: la raíz o una carpeta (propia o compartida) */
    public function carpeta(?string $carpeta = null): JsonResponse
    {
        return response()->json($this->explorador->contenido(auth()->id(), $carpeta));
    }

    public function compartidos(): JsonResponse
    {
        return response()->json($this->explorador->compartidos(auth()->id()));
    }

    /** Espacio usado y límite del usuario (barra de uso) */
    public function uso(CuotasService $cuotas): JsonResponse
    {
        return response()->json($cuotas->resumen(auth()->id()));
    }

    public function papelera(): JsonResponse
    {
        return response()->json($this->explorador->papelera(auth()->id()));
    }

    public function origenes(): JsonResponse
    {
        return response()->json($this->explorador->origenes(auth()->id()));
    }

    /** ?grupo= para los tipos agrupados (conversación del chat); ?de=todos|mios|otros */
    public function origen(Request $request, string $tipo): JsonResponse
    {
        $datos = $request->validate([
            'grupo' => 'nullable|string|max:50',
            'de' => 'nullable|in:todos,mios,otros',
        ]);

        return response()->json($this->explorador->origen(auth()->id(), $tipo, $datos['grupo'] ?? null, $datos['de'] ?? 'todos'));
    }

    public function buscar(Request $request): JsonResponse
    {
        $datos = $request->validate(['q' => 'required|string|max:100']);

        return response()->json($this->explorador->buscar(auth()->id(), $datos['q']));
    }
}
