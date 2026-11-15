<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\category_type_permissions;
use App\Models\type_permissions;
use Illuminate\Http\Request;
use Modules\Core\Entities\Modulo;
use Throwable;

class CategoryTypePermisosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:datos.categorytypepermissions.index')->only('index');
        $this->middleware('can:datos.categorytypepermissions.store')->only('store');
        $this->middleware('can:datos.categorytypepermissions.update')->only('update');
        $this->middleware('can:datos.categorytypepermissions.destroy')->only('destroy');
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $paginate = $request->paginate ? $request->paginate : 10;
        $name = $request->name;
        $modulo_id = $request->modulo_id;
        $modulos_loc = Modulo::orderBy('name')->get();

        $type_permissions = category_type_permissions::select(
            'category_type_permissions.id',
            'category_type_permissions.name',
            'category_type_permissions.route_name',
            'category_type_permissions.orden',
            'category_type_permissions.modulo_id',
            'category_type_permissions.icono',
            'category_type_permissions.color',
            'modulos.name as modulo_name'
        )
            ->leftJoin('modulos', 'category_type_permissions.modulo_id', '=', 'modulos.id')
            ->when($modulo_id, function ($query) use ($modulo_id) {
                $query->where('category_type_permissions.modulo_id', $modulo_id);
            })
            ->where('category_type_permissions.name', 'like', '%' . $name . '%')
            ->paginate($paginate)
            ->appends($request->query());

        return view('core::categorytypepermisos.index', compact('name', 'type_permissions', 'modulos_loc'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // return $request;
        $request->validate([
            'name' => 'required|string|max:255',
            'route_name' => 'required|string|max:255|unique:category_type_permissions,route_name',
            'orden' => 'nullable|integer|min:0',
            'modulo_id' => 'nullable|exists:modulos,id',
            'icono' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:50',
        ], [
            'name.required' => 'El nombre de la categoría es obligatorio.',
            'name.max' => 'El nombre no debe exceder 255 caracteres.',
            'route_name.required' => 'El nombre de la ruta es obligatorio.',
            'route_name.unique' => 'Esta ruta ya está registrada.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden no puede ser negativo.',
            'modulo_id.exists' => 'El módulo seleccionado no existe.',
            'icono.max' => 'El icono no debe exceder 100 caracteres.',
            'color.max' => 'El color no debe exceder 50 caracteres.',
        ]);

        try {
            $maxOrden = category_type_permissions::max('orden') ?? 0;
            $categoria = category_type_permissions::create([
                'name' => $request->name,
                'route_name' => $request->route_name,
                'orden' => $request->orden ?? ($maxOrden + 1),
                'modulo_id' => $request->modulo_id,
                'icono' => $request->icono,
                'color' => $request->color,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'action' => 'store',
                    'message' => 'Categoría creada correctamente.',
                    'categoria' => $categoria,
                ]);
            }
            return back()->with('success', 'Categoría creada correctamente.');
        } catch (Throwable $e) {
            return back()->with('error', 'Error al crear la categoría: ' . $e->getMessage());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'route_name' => 'required|string|max:255|unique:category_type_permissions,route_name,' . $id,
            'orden' => 'nullable|integer|min:0',
            'modulo_id' => 'nullable|exists:modulos,id',
            'icono' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:50',
        ], [
            'name.required' => 'El nombre de la categoría es obligatorio.',
            'name.max' => 'El nombre no debe exceder 255 caracteres.',
            'route_name.required' => 'El nombre de la ruta es obligatorio.',
            'route_name.unique' => 'Esta ruta ya está registrada.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden no puede ser negativo.',
            'modulo_id.exists' => 'El módulo seleccionado no existe.',
            'icono.max' => 'El icono no debe exceder 100 caracteres.',
            'color.max' => 'El color no debe exceder 50 caracteres.',
        ]);

        try {
            $category = category_type_permissions::findOrFail($id);
            $category->update([
                'name' => $request->name,
                'route_name' => $request->route_name,
                'orden' => $request->orden,
                'modulo_id' => $request->modulo_id,
                'icono' => $request->icono,
                'color' => $request->color,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                // Obtener los datos actualizados
                $categories = category_type_permissions::orderBy('orden')->paginate(10);
                // Aquí podrías traer permisos de usuario si aplica
                // $userPermissions = ...;

                return response()->json([
                    'success' => true,
                    'action' => 'update',
                    'message' => 'Categoría actualizada correctamente.',
                    'categoria' => $category
                ]);
            }

            return back()->with('success', 'Categoría actualizada correctamente.');
        } catch (Throwable $e) {
            return back()->with('error', 'Error al actualizar la categoria: ' . $e->getMessage());
        }
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        try {
            $category = category_type_permissions::find($id);

            if (!$category) {
                return $this->destroyResponse($request, false, 'Categoría no encontrada.', 404);
            }

            if (type_permissions::where('category_type_permissions_id', $category->id)->exists()) {
                return $this->destroyResponse(
                    $request,
                    false,
                    'La categoría cuenta con pantallas asignadas y no puede eliminarse.',
                    409
                );
            }

            $category->delete();

            return $this->destroyResponse($request, true, 'Categoría eliminada correctamente.');
        } catch (Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar la categoría.',
                    'error' => $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Error al eliminar la categoría.');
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
