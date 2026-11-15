<?php

namespace Modules\Archivos\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Archivos\Entities\Actividad;
use Modules\Archivos\Services\AdministracionService;

/**
 * Administración de MTISS Archivos (JSON): cuotas y registro de actividad. Solo con el permiso archivos.admin.
 */
class AdministracionController extends Controller
{
    public function __construct(private AdministracionService $admin)
    {
        $this->middleware('can:archivos.index');
        $this->middleware('can:archivos.admin');
    }

    public function cuotas(): JsonResponse
    {
        return response()->json($this->admin->cuotas());
    }

    public function guardarCuota(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'ambito' => 'required|in:general,rol,usuario,modulo',
            'ambito_id' => 'required_unless:ambito,general|nullable|string|max:50',
            'limite_gb' => 'nullable|numeric|min:0|max:100000',
            'modo' => 'required|in:bloqueo,aviso',
        ], [], ['ambito_id' => 'a quién aplica', 'limite_gb' => 'límite']);

        $this->admin->guardarCuota($datos['ambito'], $datos['ambito_id'] ?? null, isset($datos['limite_gb']) ? (float) $datos['limite_gb'] : null, $datos['modo'], auth()->id());

        return response()->json($this->admin->cuotas());
    }

    public function borrarCuota(int $cuota): JsonResponse
    {
        $this->admin->borrarCuota($cuota);

        return response()->json($this->admin->cuotas());
    }

    public function actividad(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'usuario' => 'nullable|integer',
            'accion' => 'nullable|in:' . implode(',', array_keys(Actividad::ACCIONES)),
            'modulo' => 'nullable|string|max:30',
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => 'nullable|date_format:Y-m-d',
            'q' => 'nullable|string|max:100',
            'pagina' => 'nullable|integer|min:1',
        ]);

        return response()->json($this->admin->actividad($filtros));
    }
}
