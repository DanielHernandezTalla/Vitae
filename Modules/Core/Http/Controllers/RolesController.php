<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\systems;
use App\Models\systems_has_roles;
use App\Models\type_permissions;
use Illuminate\Http\Request;
use Modules\Core\Entities\Modulo;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Throwable;

class RolesController extends Controller
{
    /**
     * Constructor del RolesController.
     *
     * Aplica middleware de autenticación y permisos a las acciones del controlador.
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:datos.roles.index')->only('index');
        $this->middleware('can:datos.roles.store')->only('store');
        $this->middleware('can:datos.roles.show')->only('show');
        $this->middleware('can:datos.roles.update')->only('update');
        $this->middleware('can:datos.roles.destroy')->only('destroy');
        // Quitar permisos / afiliaciones del rol (mismos permisos que muestran esos botones en la vista)
        $this->middleware('can:datos.destroyPermissions')->only('destroyPermissions');
        $this->middleware('can:datos.roles.update')->only('destroyAfiliacion');
    }

    /**
     * Muestra una lista de roles con opción de paginación y búsqueda por nombre.
     */
    public function index(Request $request)
    {
        $paginate = $request->paginate ? $request->paginate : 10;
        $name = $request->name;

        // Obtener los roles filtrados
        $roles = Role::where('name', 'like', '%' . $name . '%')->paginate($paginate);

        // Asignar los sistemas a cada rol
        foreach ($roles as $role) {
            $role->systems = systems::whereIn('id', function ($query) use ($role) {
                $query->select('system_id')
                    ->from('systems_has_roles')
                    ->where('role_id', $role->id);
            })->get();
        }

        // Módulo de cada rol (roles.modulo_id; vacío = rol general, se ve en todos los módulos)
        $modulos = Modulo::orderBy('orden')->orderBy('name')->get();

        return view('core::roles.index', compact('name', 'roles', 'modulos'));
    }

    /**
     * Almacena un nuevo rol en la base de datos.
     */
    public function store(Request $request)
    {
        $request->validate(['modulo_id' => 'nullable|integer|exists:modulos,id']);

        try {
            Role::create(['name' => $request->name, 'modulo_id' => $request->modulo_id ?: null]);
            return back()->with('success', 'Rol creado correctamente.');
        } catch (\Throwable $th) {
            return back()->with('error', $th->getMessage());
        }
    }

    /**
     * Muestra los detalles de un rol específico, incluyendo sus permisos y sistemas asociados.
     */
    public function show(Request $request, string $id)
    {
        $paginate = $request->paginate ? $request->paginate : 10;
        $name = $request->name;
        $type = $request->type;

        $role = Role::where('id', $id)->first();

        $afiliaciones = Role::leftjoin('systems_has_roles', 'systems_has_roles.role_id', 'roles.id')
            ->leftjoin('systems', 'systems_has_roles.system_id', 'systems.id')
            ->where('roles.id', $id)
            ->whereNotNull('systems_has_roles.system_id')
            ->get();

        $sistemas = systems::get();

        $permisos = Permission::whereNotIn('id', $role->permissions->pluck('id'))->get();

        $rolespermisos = Permission::whereIn('id', $role->permissions->pluck('id'))
            ->paginate($paginate);

        $type_permissions = type_permissions::get();
        $modulos = Modulo::orderBy('orden')->orderBy('name')->get();

        $rolespermisos = Permission::select(
            'permissions.id',
            'permissions.name',
            'permissions.created_at',
            'permissions.updated_at',
            'type_permissions.name as type'
        )
            ->leftjoin('type_permissions', 'type_permissions.id', 'type_permissions_id')
            ->whereIn('permissions.id', $role->permissions->pluck('id'))
            ->where('permissions.name', 'like', '%' . $name . '%')
            ->when($type, function ($query) use ($type) {
                $query->where('type_permissions.id', $type);
            })
            ->orderby('type_permissions.name')
            ->orderby('permissions.name')
            ->paginate($paginate)
            ->appends(request()->query());

        return view('core::roles.[id]', compact('role', 'name', 'type', 'permisos', 'rolespermisos', 'type_permissions', 'sistemas', 'afiliaciones', 'modulos'));
    }

    /**
     * Actualiza un rol existente o gestiona sus permisos y afiliaciones.
     */
    public function update(Request $request, string $id)
    {
        $request->validate(['modulo_id' => 'nullable|integer|exists:modulos,id']);

        try {
            if ($request->updateName == 1) {
                Role::where('id', $id)->update([
                    'name' => $request->name,
                    'modulo_id' => $request->modulo_id ?: null,
                ]);
            } else if ($request->updateName == 2) {
                if (!systems_has_roles::where([
                    ['system_id', $request->sitema_id],
                    ['role_id', $id]
                ])->exists()) {
                    systems_has_roles::create([
                        'system_id' => $request->sitema_id,
                        'role_id' => $id,
                        'serie_filial' => $request->serie_filial
                    ]);
                    return back()->with('success', 'Afiliación agregada correctamente.');
                } else {
                    return back()->with('error', 'Afiliacion existente.');
                }
            } else {
                $rol = Role::where('id', $id)->first();
                $permiso = Permission::where('id', $request->permiso)->first();

                $permiso->assignRole($rol);
            }
            return back()->with('success', 'Actualizado correctamente.');
        } catch (Throwable $e) {
            return back()->with('error', 'Error al actualizar: ' . $e->getMessage());
        }
    }

    /**
     * Elimina un rol de la base de datos si no tiene permisos o usuarios asociados.
     */
    public function destroy(string $id)
    {
        $role = Role::with('permissions', 'users')->where('id', $id)->first();

        if (count($role->permissions) > 0) {
            return back()->with('error', 'El rol cuenta con permisos asignados.');
        }

        if (count($role->users) > 0) {
            return back()->with('error', 'El rol cuenta con usuarios asignados.');
        }

        $role->delete();
        return back()->with('success', 'El rol se eliminó correctamente.');
    }

    /**
     * Elimina un permiso asignado a un rol específico.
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

    /**
     * Elimina una afiliación de un rol a un sistema específico.
     */
    public function destroyAfiliacion(Request $request, string $role_id, string $system_id)
    {
        try {
            systems_has_roles::where('role_id', $role_id)
                ->where('system_id', $system_id)
                ->delete();
            return back()->with('success', 'Eliminado correctamente.');
        } catch (Throwable $e) {
            return back()->with('error', 'Error al eliminar la afiliación.', $e->getMessage());
        }
    }
}
