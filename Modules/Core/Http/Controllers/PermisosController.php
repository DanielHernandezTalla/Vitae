<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\category_type_permissions;
use App\Models\type_permissions;
use Illuminate\Http\Request;
use Modules\Core\Entities\Modulo;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Throwable;

class PermisosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:datos.permissions.index')->only('index');
        $this->middleware('can:datos.permissions.store')->only('store');
        $this->middleware('can:datos.permissions.update')->only('update');
        $this->middleware('can:datos.permissions.destroy')->only('destroy');
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $paginate = $request->paginate ? $request->paginate : 10;
        $name = $request->name;
        $type = $request->type;
        $modulo_id = $request->modulo_id;
        $categoria_id = $request->categoria_id;

        $modulos_loc = Modulo::orderBy('name')->get();
        $categorias = category_type_permissions::orderBy('name')->get();
        $pantallas = type_permissions::orderBy('name')->get();

        $permissions = Permission::select(
            'permissions.id',
            'permissions.name',
            'permissions.route_name',
            'permissions.orden',
            'permissions.created_at',
            'permissions.updated_at',
            'type_permissions.name as type',
            'category_type_permissions.name as categoria',
            'modulos.name as modulo'
        )
            ->leftjoin('type_permissions', 'type_permissions.id', 'permissions.type_permissions_id')
            ->leftjoin('category_type_permissions', 'category_type_permissions.id', 'type_permissions.category_type_permissions_id')
            ->leftjoin('modulos', 'modulos.id', 'category_type_permissions.modulo_id')
            ->when($modulo_id, function ($query) use ($modulo_id) {
                $query->where('category_type_permissions.modulo_id', $modulo_id);
            })
            ->when($categoria_id, function ($query) use ($categoria_id) {
                $query->where('type_permissions.category_type_permissions_id', $categoria_id);
            })
            ->when($type, function ($query) use ($type) {
                $query->where('type_permissions.id', $type);
            })
            ->where(function ($query) use ($name) {
                $query->where('permissions.name', 'like', '%' . $name . '%')
                    ->orWhere('type_permissions.name', 'like', '%' . $name . '%');
            })
            ->orderby('permissions.route_name')
            ->paginate($paginate)
            ->appends($request->query());

        return view('core::permisos.index', compact('modulos_loc', 'categorias', 'pantallas', 'permissions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255|unique:permissions,name',
            'type_permissions_id' => 'required|exists:type_permissions,id',
            'route_name' => 'required|string|max:255',
            'orden' => 'nullable|integer|min:0',
        ], [
            'name.required' => 'La ruta es obligatoria.',
            'name.min' => 'La ruta debe tener al menos 3 caracteres.',
            'name.max' => 'La ruta no debe exceder 255 caracteres.',
            'name.unique' => 'Esta ruta ya está registrada.',
            'type_permissions_id.required' => 'Debes seleccionar una pantalla.',
            'type_permissions_id.exists' => 'La pantalla seleccionada no existe.',
            'route_name.required' => 'El nombre del evento es obligatorio.',
            'route_name.max' => 'El nombre no debe exceder 255 caracteres.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden no puede ser negativo.',
        ]);

        try {
            $evento = Permission::create([
                'name' => $request->name,
                'type_permissions_id' => $request->type_permissions_id,
                'route_name' => $request->route_name,
                'guard_name' => 'web',
                'orden' => $request->orden,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'action' => 'store',
                    'message' => 'Evento agregado correctamente.',
                    'evento' => $evento,
                ]);
            }

            return back()->with('success', 'Evento agregado correctamente.');
        } catch (Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear el evento.',
                    'error' => $e->getMessage(),
                ], 500);
            }
            return back()->with('error', 'Error al crear el evento: ' . $e->getMessage());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255|unique:permissions,name,' . $id,
            'type_permissions_id' => 'required|exists:type_permissions,id',
            'route_name' => 'required|string|max:255',
            'orden' => 'nullable|integer|min:0',
        ], [
            'name.required' => 'La ruta es obligatoria.',
            'name.min' => 'La ruta debe tener al menos 3 caracteres.',
            'name.max' => 'La ruta no debe exceder 255 caracteres.',
            'name.unique' => 'Esta ruta ya está registrada.',
            'type_permissions_id.required' => 'Debes seleccionar una pantalla.',
            'type_permissions_id.exists' => 'La pantalla seleccionada no existe.',
            'route_name.required' => 'El nombre del evento es obligatorio.',
            'route_name.max' => 'El nombre no debe exceder 255 caracteres.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden no puede ser negativo.',
        ]);

        try {
            $evento = Permission::findOrFail($id);

            $evento->update([
                'name' => $request->name,
                'type_permissions_id' => $request->type_permissions_id,
                'route_name' => $request->route_name,
                'orden' => $request->orden,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'action' => 'update',
                    'message' => 'Evento actualizado correctamente.',
                    'evento' => $evento->fresh(),
                ]);
            }

            return back()->with('success', 'Evento actualizado correctamente.');
        } catch (Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar el evento.',
                    'error' => $e->getMessage(),
                ], 500);
            }
            return back()->with('error', 'Error al actualizar el evento: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $permiso = Permission::with('roles', 'users')->where('id', $id)->first();

            if (!$permiso) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Evento no encontrado.',
                    ], 404);
                }
                return back()->with('error', 'Evento no encontrado.');
            }

            if ($permiso->roles && $permiso->roles->isNotEmpty()) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El evento cuenta con roles asignados.',
                    ], 400);
                }
                return back()->with('error', 'El evento cuenta con roles asignados.');
            }

            if ($permiso->users && $permiso->users->isNotEmpty()) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El evento cuenta con usuarios asignados.',
                    ], 400);
                }
                return back()->with('error', 'El evento cuenta con usuarios asignados.');
            }

            $permiso->delete();

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'El evento se eliminó correctamente.',
                ]);
            }

            return back()->with('success', 'El evento se eliminó correctamente.');
        } catch (Throwable $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar el evento.',
                    'error' => $e->getMessage(),
                ], 500);
            }
            return back()->with('error', 'Error al eliminar el evento: ' . $e->getMessage());
        }
    }
}
