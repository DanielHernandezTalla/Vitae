<?php

namespace Modules\Core\Http\Controllers;

use App\Helpers\PermissionHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Core\Entities\Modulo;
use Throwable;

class ModulosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:datos.modulos.index')->only('index');
        $this->middleware('can:datos.modulos.store')->only('store');
        $this->middleware('can:datos.modulos.update')->only('update');
        $this->middleware('can:datos.modulos.destroy')->only('destroy');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $paginate = $request->paginate ? $request->paginate : 10;
        $name = $request->name;

        $modulosCat = Modulo::where('name', 'like', '%' . $name . '%')
            ->orderBy('orden')
            ->paginate($paginate)
            ->appends(request()->query());

        return view('core::modulos.index', compact('modulosCat'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255',
            'route_name' => 'required|string|max:255|unique:modulos,route_name',
            'icono' => 'nullable|string|max:100',
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'codigo' => 'nullable|alpha|size:2',
            'orden' => 'nullable|integer|min:0',
        ], [
            'name.required' => 'El nombre del módulo es obligatorio.',
            'name.min' => 'El nombre debe tener al menos 3 caracteres.',
            'name.max' => 'El nombre no debe exceder 255 caracteres.',
            'route_name.required' => 'El nombre de la ruta es obligatorio.',
            'route_name.unique' => 'Esta ruta ya está registrada.',
            'icono.max' => 'El icono no debe exceder 100 caracteres.',
            'color.regex' => 'El color debe ir en formato #RRGGBB (p. ej. #c93c1e).',
            'codigo.alpha' => 'El código solo lleva letras.',
            'codigo.size' => 'El código debe tener 2 letras.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden no puede ser negativo.',
        ]);

        try {
            $maxOrden = Modulo::max('orden') ?? 0;
            $modulo = Modulo::create([
                'name' => $request->name,
                'route_name' => $request->route_name,
                'icono' => $request->icono,
                'color' => $request->color ? strtoupper($request->color) : null,
                'codigo' => $request->codigo ? mb_strtoupper($request->codigo) : null,
                'orden' => $request->orden ?? ($maxOrden + 1),
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'action' => 'store',
                    'message' => 'Módulo creado correctamente.',
                    'modulo' => $modulo,
                ]);
            }

            return back()->with('success', 'Módulo creado correctamente.');
        } catch (Throwable $th) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear el módulo: ' . $th->getMessage(),
                ], 500);
            }
            return back()->with('error', 'Error al crear el módulo: ' . $th->getMessage());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255',
            // 'route_name' => 'required|string|max:255|unique:modulos,route_name,' . $id,
            'icono' => 'nullable|string|max:100',
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'codigo' => 'nullable|alpha|size:2',
            'orden' => 'nullable|integer|min:1',
        ]);

        try {
            $modulo = Modulo::findOrFail($id);
            $modulo->update([
                'name'       => $request->name,
                'route_name' => $request->route_name,
                'icono'      => $request->icono,
                'color'      => $request->color ? strtoupper($request->color) : null,
                'codigo'     => $request->codigo ? mb_strtoupper($request->codigo) : null,
                'orden'      => $request->orden,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                // Obtener los datos actualizados
                $modulosCat = Modulo::orderBy('orden')->paginate(10);
                $userPermissions = PermissionHelper::getUserPermissions();

                return response()->json([
                    'success' => true,
                    'action' => 'update',
                    'message' => 'Módulo actualizado correctamente.',
                    'modulo' => $modulo,
                    'html' => view('core::modulos._table', [
                        'modulosCat' => $modulosCat,
                        'userPermissions' => $userPermissions
                    ])->render()
                ]);
            }

            return redirect()->route('datos.modulos.index')->with('success', 'Módulo actualizado correctamente.');
        } catch (Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'errors' => ['general' => [$e->getMessage()]]], 500);
            }
            return back()->with('error', 'Error al actualizar: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        try {
            $modulo = Modulo::with('categorias')->find($id);

            if (!$modulo) {
                return $this->destroyResponse($request, false, 'Módulo no encontrado.', 404);
            }

            if ($modulo->categorias->isNotEmpty()) {
                return $this->destroyResponse(
                    $request,
                    false,
                    'El módulo cuenta con categorías asignadas y no puede eliminarse.',
                    409
                );
            }

            $modulo->delete();

            return $this->destroyResponse($request, true, 'Módulo eliminado correctamente.');
        } catch (Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar el módulo.',
                    'error' => $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Error al eliminar el módulo.');
        }
    }

    private function destroyResponse(Request $request, bool $success, string $message, int $status = 200)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
            ], $status);
        }

        return back()->with($success ? 'success' : 'error', $message);
    }
}
// --The DELETE method is not supported for route core/rolesypermisos. Supported methods: GET, HEAD, POST.
