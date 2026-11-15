<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\category_type_permissions;
use App\Models\type_permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Core\Entities\Modulo;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class RolesYPermisosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:datos.rolesypermisos.index')->only('index');
        $this->middleware('can:datos.rolesypermisos.store')->only('store');
        $this->middleware('can:datos.rolesypermisos.update')->only('update');
        $this->middleware('can:datos.rolesypermisos.destroy')->only('destroy');
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // return Auth::user()->roles;
        // // return Auth::user()->permissions;
        // return $role = Role::where('id', Auth::user()->roles)->get();
        // return $permisosAsignados = Permission::whereIn('id', Auth::user()->permissions->pluck('id'))
        //     ->get();

        // Variables generales
        $rol = $request->rol;
        $modulo_id = $request->modulo_id;
        $categoria_id = $request->categoria;
        $pantalla = $request->pantalla;

        // Datos
        // Dentro de un módulo: solo los roles de ese módulo y los generales (sin módulo). El rol ya
        // seleccionado se conserva aunque sea de otro módulo, para no perderlo del select.
        $roles = Role::orderBy('name')
            ->when($modulo_id, fn ($q) => $q->where(fn ($w) => $w
                ->where('modulo_id', $modulo_id)
                ->orWhereNull('modulo_id')
                ->when($rol, fn ($o) => $o->orWhere('id', $rol))))
            ->get();
        $modulos_loc =  Modulo::orderBy('orden')->get();
        $categorias = category_type_permissions::where('modulo_id', $modulo_id)->orderBy('orden')->get();
        $pantallas = type_permissions::where('category_type_permissions_id', $categoria_id)->orderBy('orden')->get();

        // Relacion entre roles y permisos
        $role = Role::where('id', $rol)->first();
        // return $todosLosPermisos =  $rol ? category_type_permissions::with('type_permissions_all')
        //     ->orderBy('orden')
        //     ->get() : collect();

        // return
        $todosLosPermisos =  $rol ? Permission::select(
            'permissions.*',
            'modulos.name as modulo_name',
            'type_permissions.name as type_permissions_name',
            'category_type_permissions.name as category_type_permissions_name'
        )
            ->leftJoin('type_permissions', 'type_permissions.id', 'permissions.type_permissions_id')
            ->leftJoin('category_type_permissions', 'category_type_permissions.id', 'type_permissions.category_type_permissions_id')
            ->leftJoin('modulos', 'modulos.id', 'category_type_permissions.modulo_id')
            ->whereIn('permissions.id', $role->permissions->pluck('id'))
            ->orderBy('modulos.orden')
            ->orderBy('category_type_permissions.orden')
            ->orderBy('type_permissions.orden')
            ->orderBy('permissions.orden')
            ->get() : collect();

        $permisosAsignados =  $rol ? Permission::where('type_permissions_id', $pantalla)
            ->whereIn('id', $role->permissions->pluck('id'))
            ->orderBy('orden')
            ->get() : collect();

        $permisosNoAsignados = $rol ? Permission::where('type_permissions_id', $pantalla)
            ->whereNotIn('id', $role->permissions->pluck('id'))
            ->orderBy('orden')
            ->get() : collect();

        return view('core::rolesypermisos.index', compact('rol', 'roles', 'modulo_id', 'modulos_loc', 'categoria_id', 'categorias', 'pantalla', 'pantallas', 'todosLosPermisos', 'permisosAsignados', 'permisosNoAsignados'));
    }

    public function navegar(Request $request)
    {
        $rol = $request->rol;
        $modulo_id = $request->modulo_id;
        $categoria_id = $request->categoria;
        $pantalla = $request->pantalla;

        // Si no hay rol, no hacer nada
        if (!$rol) {
            return response()->json([
                'success' => false,
                'html' => 'Selecciona un rol',
            ]);
        }

        // Determinar qué nivel mostrar
        if (!$modulo_id) {
            // Nivel 1: Módulos
            $modulos_loc = Modulo::orderBy('orden')->orderBy('name')->get();
            $html = view('core::rolesypermisos._step-modulos', compact('rol', 'modulos_loc', 'modulo_id'))->render();
        } elseif (!$categoria_id) {
            // Nivel 2: Categorías
            $categorias = category_type_permissions::where('modulo_id', $modulo_id)
                ->orderBy('orden')->orderBy('name')->get();
            $html = view('core::rolesypermisos._step-categorias', compact('rol', 'modulo_id', 'categorias', 'categoria_id'))->render();
        } elseif (!$pantalla) {
            // Nivel 3: Pantallas
            $pantallas = type_permissions::where('category_type_permissions_id', $categoria_id)
                ->orderBy('orden')->orderBy('name')->get();
            $html = view('core::rolesypermisos._step-pantallas', compact('rol', 'modulo_id', 'categoria_id', 'pantallas', 'pantalla'))->render();
        } else {
            $role = Role::where('id', $rol)->first();
            $permisosAsignados =  $rol ? Permission::where('type_permissions_id', $pantalla)
                ->whereIn('id', $role->permissions->pluck('id'))
                ->orderBy('orden')
                ->get() : collect();

            $permisosNoAsignados = $rol ? Permission::where('type_permissions_id', $pantalla)
                ->whereNotIn('id', $role->permissions->pluck('id'))
                ->orderBy('orden')
                ->get() : collect();
            $html = view('core::rolesypermisos._step-eventos', compact('rol', 'modulo_id', 'categoria_id', 'pantalla', 'permisosAsignados', 'permisosNoAsignados'))->render();
        }

        return response()->json([
            'success' => true,
            'html' => $html,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction(); // Iniciar transacción

            $rol_id = $request->rol ?? null; // El rol al que se le va a quitar o asignar los permisos
            $sinasignar = $request->permisos['sinasignar'] ?? []; //Estos son los que se le van a agregar al usuario
            $asignados = $request->permisos['asignados'] ?? []; // Son los que le vamos a quitar al usuario

            $rol = Role::where('id', $rol_id)->first(); // Obtenermos el rol

            foreach ($sinasignar as $permiso) {
                $permiso = Permission::where('id', $permiso)->first(); // obtenemos el permiso
                $permiso->assignRole($rol); // Asignamos el rol al permiso
            }

            foreach ($asignados as $permiso) {
                $permiso = Permission::where('id', $permiso)->first(); // obtenemos el permiso
                $permiso->removeRole($rol); // removemos el rol del permiso
            }

            DB::commit(); // Confirmar transacción
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            // Desde el explorador (fetch): JSON y la pantalla vuelve a pintar el nivel sin recargar
            $mensaje = $sinasignar ? 'Permiso asignado al rol.' : ($asignados ? 'Permiso quitado del rol.' : 'Acción realizada correctamente.');
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => $mensaje]);
            }

            return back()->with('success', $mensaje);
        } catch (\Throwable $th) {
            DB::rollBack(); // Revertir transacción en caso de error
            report($th);

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'No se pudo guardar el permiso. Intenta de nuevo.'], 500);
            }

            return back()->with('error', $th->getMessage());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        if ($request->updateName == 1) {
            Role::where('id', $id)->update(['name' => $request->name]);
        } else {
            $rol = Role::where('id', $id)->first();
            $permiso = Permission::where('id', $request->permiso)->first();

            $permiso->assignRole($rol);
        }
        return back()->with('success', 'Actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // $rol = Role::where('id', $id)->first();
        $role = Role::with('permissions', 'users')->where('id', $id)->first();

        if (count($role->permissions) > 0) {
            return back()->with('error', 'El rol cuenta con permisos asignados.');
        }

        if (count($role->users) > 0) {
            return back()->with('error', 'El rol cuenta con usuarios asignados.');
        }

        $role->delete();
        return back()->with('success', 'El rol se elimino correctamente.');
    }

    /**
     * Remove permissions the specified resource from storage.
     */
    public function destroyPermissions(Request $request, string $id)
    {
        try {
            $rol = Role::where('id', $id)->first();
            $permiso = Permission::where('id', $request->permission)->first();

            $permiso->removeRole($rol);
            return back()->with('success', 'Permiso eliminado correctamente.');
        } catch (Throwable $e) {
            return back()->with('error', 'Error al eliminar el permiso.', $e->getMessage());
        }
    }
}
