<?php

namespace Modules\Core\Http\Controllers;

use App\Helpers\PermissionHelper;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\type_users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Entities\CategoryTypePermission;
use Modules\Core\Entities\Modulo;
use Modules\Core\Entities\PantallaFavorita;
use Modules\Core\Entities\TypePermission;
use Spatie\Permission\Models\Permission;

class HomeController extends Controller
{
    /**
     * Módulos cuya página de inicio (/core, /rutas, …) abre este home con el módulo seleccionado,
     * en lugar de su vista propia con x-module-home. Clave = nombre del módulo en minúsculas.
     */
    public const MODULOS_EN_INICIO = [
        'core', 'herramientas',
    ];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return $this->vistaInicio();
    }

    /**
     * Inicio con un módulo ya seleccionado (sus pantallas se muestran en la misma vista del
     * home, sin recargar al cambiar de módulo). $modulo es el nombre en minúsculas, igual que
     * el primer segmento de su URL (p. ej. 'core').
     */
    private function vistaInicio(?string $modulo = null)
    {
        // Módulos, categorías y pantallas del usuario los comparte CoreServiceProvider ($modulos)
        return view('core::home', [
            'moduloInicial' => $modulo,
            'modulosEnInicio' => self::MODULOS_EN_INICIO,
        ]);
    }

    /**
     * Página de inicio de un módulo: el home con ese módulo seleccionado.
     * Se llama desde el index de cada módulo (sus middleware, p. ej. can:, ya se aplicaron).
     */
    public function inicioModulo(string $modulo)
    {
        return $this->vistaInicio(mb_strtolower($modulo));
    }

    /**
     * Busca pantallas (type_permissions) por nombre para el buscador del home.
     * Devuelve solo las pantallas a las que el usuario tiene acceso.
     */
    public function searchScreens(Request $request)
    {
        $query = trim((string) $request->q);

        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        $userRoleIds = Auth::user()->roles->pluck('id');

        $pantallas = Modulo::where('activo', true)
            ->with([
                'categorias' => function ($q) {
                    $q->orderBy('orden');
                },
                'categorias.typePermissions' => function ($q) {
                    $q->orderBy('orden');
                },
            ])
            ->orderBy('orden')
            ->get()
            ->flatMap(function ($modulo) use ($userRoleIds, $query) {
                return $modulo->categorias->flatMap(function ($categoria) use ($modulo, $query, $userRoleIds) {
                    return $categoria->typePermissions
                        ->filter(function ($pantalla) use ($query, $userRoleIds) {
                            if (empty($pantalla->route_name) || !\Illuminate\Support\Facades\Route::has($pantalla->route_name)) {
                                return false;
                            }

                            $nombre = mb_strtolower($pantalla->name . ' ' . ($pantalla->description ?? '') . ' ' . ($pantalla->title ?? ''));
                            if (!str_contains($nombre, mb_strtolower($query))) {
                                return false;
                            }

                            // Validar acceso del usuario a la pantalla
                            return $pantalla->permissions()
                                ->whereHas('roles', function ($q) use ($userRoleIds) {
                                    $q->whereIn('roles.id', $userRoleIds);
                                })
                                ->exists();
                        })
                        ->map(function ($pantalla) use ($modulo, $categoria) {
                            return [
                                'id' => $pantalla->id,
                                'name' => $pantalla->name,
                                'description' => $pantalla->description ?? ($pantalla->title ?? null),
                                'icon' => $pantalla->icon,
                                'color' => $pantalla->color,
                                'modulo' => $modulo->name,
                                'categoria' => $categoria->name,
                                'url' => route($pantalla->route_name),
                                'target' => ($pantalla->target ?? '_self') === '_blank' ? '_blank' : '_self',
                            ];
                        });
                });
            })
            ->take(12)
            ->values();

        return response()->json($pantallas);
    }

    /**
     * Valida los accesos directos guardados en el navegador del usuario.
     * Recibe ids de pantallas (type_permissions) y devuelve, con datos actualizados,
     * solo las que siguen existiendo, tienen ruta registrada, pertenecen a un módulo
     * activo y a las que el usuario tiene permiso.
     */
    public function shortcuts(Request $request)
    {
        $ids = collect((array) $request->input('ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(50);

        return response()->json($this->pantallasValidas($ids));
    }

    /**
     * Favoritos del usuario (pantallas con estrella), con los mismos datos que shortcuts().
     */
    public function favoritos()
    {
        return response()->json($this->pantallasValidas(PantallaFavorita::idsDe(Auth::id())));
    }

    /**
     * Pone o quita la estrella de una pantalla. Solo se puede marcar una pantalla a la que el usuario
     * tiene acceso. Devuelve si quedó como favorita y la lista completa.
     */
    public function alternarFavorito(int $pantalla)
    {
        $userId = Auth::id();
        $existente = PantallaFavorita::where('user_id', $userId)->where('type_permission_id', $pantalla)->first();

        if ($existente) {
            $existente->delete();
            $favorito = false;
        } else {
            if ($this->pantallasValidas(collect([$pantalla]))->isEmpty()) {
                return response()->json(['message' => 'No tienes acceso a esa pantalla.'], 403);
            }
            PantallaFavorita::create([
                'user_id' => $userId,
                'type_permission_id' => $pantalla,
                'orden' => (int) PantallaFavorita::where('user_id', $userId)->max('orden') + 1,
            ]);
            $favorito = true;
        }

        return response()->json([
            'favorito' => $favorito,
            'favoritos' => $this->pantallasValidas(PantallaFavorita::idsDe($userId)),
        ]);
    }

    /**
     * Pasa a la base los accesos directos que el usuario tenía guardados en el navegador (una sola vez).
     * Agrega al final los que no estén ya y a los que tenga acceso; devuelve la lista completa.
     */
    public function importarFavoritos(Request $request)
    {
        $userId = Auth::id();
        $ids = collect((array) $request->input('ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(50);

        $actuales = PantallaFavorita::idsDe($userId);
        $nuevas = $this->pantallasValidas($ids->diff($actuales)->values())->pluck('id');
        $orden = (int) PantallaFavorita::where('user_id', $userId)->max('orden');

        foreach ($nuevas as $id) {
            PantallaFavorita::firstOrCreate(
                ['user_id' => $userId, 'type_permission_id' => $id],
                ['orden' => ++$orden]
            );
        }

        return response()->json($this->pantallasValidas(PantallaFavorita::idsDe($userId)));
    }

    /**
     * De una lista de ids de pantallas (type_permissions), las que siguen existiendo, tienen ruta
     * registrada, pertenecen a un módulo activo y a las que el usuario tiene permiso. Respeta el orden
     * de la lista recibida.
     */
    private function pantallasValidas(\Illuminate\Support\Collection $ids): \Illuminate\Support\Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        $userRoleIds = Auth::user()->roles->pluck('id');

        $pantallas = TypePermission::whereIn('id', $ids)
            ->whereHas('permissions.roles', function ($q) use ($userRoleIds) {
                $q->whereIn('roles.id', $userRoleIds);
            })
            ->get();

        $categorias = CategoryTypePermission::whereIn('id', $pantallas->pluck('category_type_permissions_id'))->get()->keyBy('id');
        $modulos = Modulo::where('activo', true)->whereIn('id', $categorias->pluck('modulo_id'))->get()->keyBy('id');

        $validas = $pantallas
            ->filter(function ($pantalla) use ($categorias, $modulos) {
                $categoria = $categorias->get($pantalla->category_type_permissions_id);

                return $categoria
                    && $modulos->has($categoria->modulo_id)
                    && !empty($pantalla->route_name)
                    && \Illuminate\Support\Facades\Route::has($pantalla->route_name);
            })
            ->map(function ($pantalla) use ($categorias, $modulos) {
                $categoria = $categorias->get($pantalla->category_type_permissions_id);

                return [
                    'id' => $pantalla->id,
                    'name' => $pantalla->name,
                    'description' => $pantalla->description ?? ($pantalla->title ?? null),
                    'icon' => $pantalla->icon,
                    'color' => $pantalla->color,
                    'modulo' => $modulos->get($categoria->modulo_id)->name,
                    'categoria' => $categoria->name,
                    'url' => route($pantalla->route_name),
                    'target' => ($pantalla->target ?? '_self') === '_blank' ? '_blank' : '_self',
                ];
            })
            ->keyBy('id');

        return $ids->map(fn ($id) => $validas->get((int) $id))->filter()->values();
    }

    /**
     * Busca usuarios por nombre, correo o número de nómina para el buscador del home.
     */
    public function searchUsers(Request $request)
    {
        $permissions = PermissionHelper::getUserPermissions()->toArray();

        if (!in_array('datos.users.index', $permissions) && !in_array('datos.users.show', $permissions)) {
            return response()->json([
                'message' => 'No tienes permisos para consultar usuarios.',
            ], 403);
        }

        $query = trim((string) $request->q);

        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        $typeUsers = type_users::pluck('name', 'id');

        $users = User::with('roles')
            ->where(function ($q) use ($query) {
                $q->where('users.name', 'like', '%' . $query . '%')
                    ->orWhere('users.email', 'like', '%' . $query . '%')
                    ->orWhere('users.no_nomina', 'like', '%' . $query . '%');
            })
            ->orderBy('users.name')
            ->limit(8)
            ->get()
            ->map(function (User $user) use ($typeUsers) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'no_nomina' => $user->no_nomina,
                    'email' => $user->email,
                    'email_heads' => $user->email_heads,
                    'type_user' => $typeUsers[$user->type_user_id] ?? 'Sin tipo',
                    'roles' => $user->roles->pluck('name')->values(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->sort()->values(),
                ];
            });

        return response()->json($users);
    }

    /**
     * Devuelve el árbol de permisos de un usuario (Módulo → Categoría → Pantalla → Evento).
     */
    public function userPermissionsTree(string $id)
    {
        $permissions = PermissionHelper::getUserPermissions()->toArray();

        if (!in_array('datos.users.index', $permissions) && !in_array('datos.users.show', $permissions)) {
            return response()->json([
                'message' => 'No tienes permisos para consultar usuarios.',
            ], 403);
        }

        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'Usuario no encontrado.',
            ], 404);
        }

        $permissionIds = $user->getAllPermissions()->pluck('id');

        $permisos = Permission::select(
            'permissions.id',
            'permissions.name as permission_name',
            'type_permissions.id as pantalla_id',
            'type_permissions.name as pantalla_name',
            'category_type_permissions.id as categoria_id',
            'category_type_permissions.name as categoria_name',
            'modulos.id as modulo_id',
            'modulos.name as modulo_name',
            'modulos.icono as modulo_icon'
        )
            ->leftJoin('type_permissions', 'type_permissions.id', 'permissions.type_permissions_id')
            ->leftJoin('category_type_permissions', 'category_type_permissions.id', 'type_permissions.category_type_permissions_id')
            ->leftJoin('modulos', 'modulos.id', 'category_type_permissions.modulo_id')
            ->whereIn('permissions.id', $permissionIds)
            ->orderBy('modulos.orden')
            ->orderBy('category_type_permissions.orden')
            ->orderBy('type_permissions.orden')
            ->orderBy('permissions.orden')
            ->get()
            ->filter(fn ($row) => $row->modulo_id && $row->categoria_id && $row->pantalla_id)
            ->values();

        $tree = $permisos->groupBy('modulo_id')->map(function ($modPerms) {
            $modulo = $modPerms->first();

            return [
                'modulo_id' => $modulo->modulo_id,
                'modulo_name' => $modulo->modulo_name,
                'modulo_icon' => $modulo->modulo_icon,
                'categorias' => $modPerms->groupBy('categoria_id')->map(function ($catPerms) {
                    $categoria = $catPerms->first();

                    return [
                        'categoria_id' => $categoria->categoria_id,
                        'categoria_name' => $categoria->categoria_name,
                        'pantallas' => $catPerms->groupBy('pantalla_id')->map(function ($pantPerms) {
                            $pantalla = $pantPerms->first();

                            return [
                                'pantalla_id' => $pantalla->pantalla_id,
                                'pantalla_name' => $pantalla->pantalla_name,
                                'permisos' => $pantPerms->map(fn ($p) => [
                                    'id' => $p->id,
                                    'name' => $p->permission_name,
                                ])->values(),
                            ];
                        })->values(),
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'tree' => $tree,
            'total' => $permissionIds->count(),
        ]);
    }

    /** /core: en lugar de la vista core::core, abre el inicio con el módulo Core seleccionado. */
    public function core()
    {
        return $this->inicioModulo('core');
    }

    /**
     * Herramientas: módulo que solo agrupa en el home apps y utilerías generales (Chat, Archivos,
     * Notas, …) para no tener un módulo por cada una. No tiene pantallas propias.
     */
    public function herramientas()
    {
        return $this->inicioModulo('herramientas');
    }
}
