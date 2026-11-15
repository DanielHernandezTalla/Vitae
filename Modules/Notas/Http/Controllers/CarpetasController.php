<?php

namespace Modules\Notas\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Notas\Services\CarpetasService;

/**
 * Carpetas de notas (JSON). Los permisos (dueño / editar / ver, heredados a lo de adentro) se validan en
 * CarpetasService; aquí solo la forma de los datos.
 */
class CarpetasController extends Controller
{
    public function __construct(private CarpetasService $carpetas)
    {
        $this->middleware('can:notas.index');
    }

    /** Mis carpetas y las compartidas conmigo, con sus totales (barra lateral) */
    public function index(): JsonResponse
    {
        return response()->json($this->carpetas->arbol(auth()->id()));
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'color' => ['nullable', Rule::in(array_keys(config('notas.colores_carpeta')))],
            'padre_id' => ['nullable', 'integer'],
        ]);

        return response()->json($this->carpetas->crear(auth()->id(), trim($datos['nombre']), $datos['color'] ?? null, $datos['padre_id'] ?? null), 201);
    }

    public function update(Request $request, int $carpeta): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['sometimes', 'string', 'max:100'],
            'color' => ['sometimes', Rule::in(array_keys(config('notas.colores_carpeta')))],
        ]);
        $this->carpetas->actualizar(auth()->id(), $carpeta, $datos);

        return response()->json(['ok' => true]);
    }

    public function destroy(int $carpeta): JsonResponse
    {
        $this->carpetas->borrar(auth()->id(), $carpeta);

        return response()->json(['ok' => true]);
    }

    public function compartidaCon(int $carpeta): JsonResponse
    {
        return response()->json($this->carpetas->compartidaCon(auth()->id(), $carpeta));
    }

    public function compartir(Request $request, int $carpeta): JsonResponse
    {
        $datos = $request->validate([
            'usuario_id' => ['required', 'integer'],
            'nivel' => ['required', Rule::in(['ver', 'editar'])],
        ]);

        return response()->json($this->carpetas->compartir(auth()->id(), $carpeta, (int) $datos['usuario_id'], $datos['nivel']));
    }

    public function dejarDeCompartir(int $carpeta, int $usuario): JsonResponse
    {
        return response()->json($this->carpetas->dejarDeCompartir(auth()->id(), $carpeta, $usuario));
    }
}
