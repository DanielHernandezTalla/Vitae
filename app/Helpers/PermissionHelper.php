<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;

class PermissionHelper
{
    /**
     * Nombres de los permisos del usuario (por sus roles), ordenados por 'orden'.
     * Se calcula una vez por petición: lo llaman varios componentes de la misma página.
     */
    public static function getUserPermissions()
    {
        $request = request();
        $clave = 'gsk.permisos.' . Auth::id();

        if (!$request->attributes->has($clave)) {
            // roles.permissions en una sola carga (antes: una consulta por rol)
            $ids = Auth::user()->loadMissing('roles.permissions')->roles
                ->flatMap(fn ($role) => $role->permissions->pluck('id'))
                ->unique()
                ->values();

            $request->attributes->set($clave, Permission::whereIn('id', $ids)
                ->orderBy('orden')
                ->pluck('name'));
        }

        return $request->attributes->get($clave);
    }
}
