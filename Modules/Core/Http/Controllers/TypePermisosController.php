<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\category_type_permissions;
use App\Models\type_permissions;
use Illuminate\Http\Request;
use Modules\Core\Entities\Modulo;
use Spatie\Permission\Models\Permission;
use Throwable;

class TypePermisosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:datos.typepermissions.index')->only('index');
        $this->middleware('can:datos.typepermissions.store')->only('store');
        $this->middleware('can:datos.typepermissions.update')->only('update');
        $this->middleware('can:datos.typepermissions.destroy')->only('destroy');
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $paginate = $request->paginate ? $request->paginate : 10;
        $name = $request->name;
        $modulo_id = $request->modulo_id;
        $categoria_id = $request->categoria_id;

        $modulos_loc = Modulo::orderBy('name')->get();
        $categorias = category_type_permissions::orderBy('name')->get();

        $type_permissions = type_permissions::select(
            'type_permissions.*',
            'category_type_permissions.name as categoria',
            'category_type_permissions.modulo_id'
        )
            ->leftJoin('category_type_permissions', 'category_type_permissions.id', 'type_permissions.category_type_permissions_id')
            ->when($name, function ($query) use ($name) {
                $query->where('type_permissions.name', 'like', '%' . $name . '%');
            })
            ->when($modulo_id, function ($query) use ($modulo_id) {
                $query->where('category_type_permissions.modulo_id', $modulo_id);
            })
            ->when($categoria_id, function ($query) use ($categoria_id) {
                $query->where('type_permissions.category_type_permissions_id', $categoria_id);
            })
            ->paginate($paginate)
            ->appends($request->query());

        return view('core::typepermisos.index', compact('type_permissions', 'categorias', 'modulos_loc'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255',
            'route_name' => 'required|string|max:255|unique:type_permissions,route_name',
            'categoria_id' => 'required|exists:category_type_permissions,id',
            'orden' => 'nullable|integer|min:0',
            'icon' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:255',
            'target' => 'nullable|string|in:_self,_blank',
        ], [
            'name.required' => 'El nombre de la pantalla es obligatorio.',
            'name.min' => 'El nombre debe tener al menos 3 caracteres.',
            'name.max' => 'El nombre no debe exceder 255 caracteres.',
            'route_name.required' => 'El nombre de la ruta es obligatorio.',
            'route_name.unique' => 'Esta ruta ya está registrada.',
            'categoria_id.required' => 'Debes seleccionar una categoría.',
            'categoria_id.exists' => 'La categoría seleccionada no existe.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden no puede ser negativo.',
            'icon.max' => 'El icono no debe exceder 100 caracteres.',
            'color.max' => 'El color no debe exceder 50 caracteres.',
            'description.max' => 'La descripción no debe exceder 255 caracteres.',
            'target.in' => 'El destino debe ser "_self" o "_blank".',
        ]);

        try {
            $pantalla = type_permissions::create([
                'name' => $request->name,
                'route_name' => $request->route_name,
                'category_type_permissions_id' => $request->categoria_id,
                'orden' => $request->orden,
                'icon' => $request->icon,
                'color' => $request->color,
                'description' => $request->description,
                'target' => $request->target ?: '_self',
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'action' => 'store',
                    'message' => 'Pantalla agregada correctamente.',
                    'pantalla' => $pantalla,
                ]);
            }

            return back()->with('success', 'Pantalla agregada correctamente.');
        } catch (Throwable $e) {
            return back()->withErrors(['La pantalla no pudo ser insertada correctamente, intente de nuevo.', $e->getMessage()]);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255',
            'route_name' => 'required|string|max:255|unique:type_permissions,route_name,' . $id,
            'categoria_id' => 'required|exists:category_type_permissions,id',
            'orden' => 'nullable|integer|min:0',
            'icon' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:255',
            'target' => 'nullable|string|in:_self,_blank',
        ], [
            'name.required' => 'El nombre de la pantalla es obligatorio.',
            'name.min' => 'El nombre debe tener al menos 3 caracteres.',
            'name.max' => 'El nombre no debe exceder 255 caracteres.',
            'route_name.required' => 'El nombre de la ruta es obligatorio.',
            'route_name.unique' => 'Esta ruta ya está registrada.',
            'categoria_id.required' => 'Debes seleccionar una categoría.',
            'categoria_id.exists' => 'La categoría seleccionada no existe.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden no puede ser negativo.',
            'icon.max' => 'El icono no debe exceder 100 caracteres.',
            'color.max' => 'El color no debe exceder 50 caracteres.',
            'description.max' => 'La descripción no debe exceder 255 caracteres.',
            'target.in' => 'El destino debe ser "_self" o "_blank".',
        ]);

        try {
            type_permissions::where('id', $id)->update([
                'name' => $request->name,
                'route_name' => $request->route_name,
                'category_type_permissions_id' => $request->categoria_id,
                'orden' => $request->orden,
                'icon' => $request->icon,
                'color' => $request->color,
                'description' => $request->description,
                'target' => $request->target ?: '_self',
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'action' => 'update',
                    'message' => 'Pantalla actualizada correctamente.',
                    'pantalla' => type_permissions::where('id', $id)->first(),
                ]);
            }

            return back()->with('success', 'Pantalla actualizada correctamente.');
        } catch (Throwable $e) {
            return back()->withErrors(['La pantalla no pudo ser actualizada correctamente, intente de nuevo.', $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        try {
            $typePermission = type_permissions::find($id);

            if (!$typePermission) {
                return $this->destroyResponse($request, false, 'Pantalla no encontrada.', 404);
            }

            if (Permission::where('type_permissions_id', $typePermission->id)->exists()) {
                return $this->destroyResponse(
                    $request,
                    false,
                    'La pantalla cuenta con permisos asignados y no puede eliminarse.',
                    409
                );
            }

            $typePermission->delete();

            return $this->destroyResponse($request, true, 'La pantalla se eliminó correctamente.');
        } catch (Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar la pantalla.',
                    'error' => $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Error al eliminar la pantalla.');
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
