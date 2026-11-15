<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Mail\VerificationEmail;
use App\Models\systems;
use App\Models\systems_has_users;
use App\Models\type_users;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Modules\Core\Events\UsuarioActualizado;
use Modules\Core\Services\DirectorioEmpleados;
use Spatie\Permission\Models\Role;
use Throwable;

class UserController extends Controller
{
    use RegistersUsers;

    // Constructor del controlador
    public function __construct()
    {
        // Middleware para controlar acceso a las funciones del controlador
        $this->middleware('can:datos.users.index')->only('index');
        $this->middleware('can:datos.users.create')->only(['create', 'buscarEmpleado']);
        $this->middleware('can:datos.users.store')->only('store');
        $this->middleware('can:datos.users.show')->only('show');
        $this->middleware('can:datos.users.edit')->only('edit');
        $this->middleware('can:datos.users.update')->only('update');
        $this->middleware('can:datos.users.destroy')->only(['destroy', 'reactivar']);
        // Afiliaciones: no tienen permiso propio; son parte de editar al usuario
        $this->middleware('can:datos.users.update')->only(['afiliaciones', 'destroyAfiliaciones']);
    }

    /**
     * Mostrar una lista de los recursos (usuarios).
     */
    public function index(Request $request)
    {
        // Establecer número de elementos por página
        $paginate = $request->paginate ? $request->paginate : 10;
        $name = $request->name;
        $role = $request->role;
        // Por omisión solo los activos; los dados de baja se ven con estado=inactivos (o todos)
        $estado = in_array($request->estado, ['inactivos', 'todos']) ? $request->estado : 'activos';
        $roles = Role::orderBy('name')->get();

        // Columnas permitidas para ordenar + dirección segura
        $allowedSort = ['id' => 'users.id', 'name' => 'users.name', 'no_nomina' => 'users.no_nomina', 'extension' => 'users.extension'];
        $sortBy = isset($allowedSort[$request->sort_by]) ? $request->sort_by : 'id';
        $direction = strtolower($request->direction) === 'desc' ? 'desc' : 'asc';

        // Obtener usuarios filtrados por nombre y paginados
        $users = User::select('users.*')
            ->with('roles')
            ->when($estado !== 'todos', fn ($query) => $query->where('users.activo', $estado === 'activos'))
            ->when($role, function ($query) use ($role) {
                $query->whereHas('roles', function ($query) use ($role) {
                    $query->where('roles.id', $role);
                });
            })
            ->where(function ($query) use ($name) {
                $query->where('users.name', 'like', '%' . $name . '%')
                    ->orWhere('users.email', 'like', '%' . $name . '%')
                    ->orWhere('users.no_nomina', 'like', '%' . $name . '%')
                    ->orWhere('users.extension', 'like', '%' . $name . '%');
            })
            ->orderBy($allowedSort[$sortBy], $direction)
            ->paginate($paginate)
            ->appends(request()->query());

        // Afiliaciones de los usuarios de esta página (para el modal, sin consultar por usuario)
        $sistemas = systems::orderBy('name')->get(['id', 'name', 'db_name']);
        $afiliaciones = systems_has_users::join('systems', 'systems.id', 'systems_has_users.system_id')
            ->whereIn('systems_has_users.user_id', $users->pluck('id'))
            ->orderBy('systems.name')
            ->get(['systems_has_users.user_id', 'systems_has_users.system_id', 'systems_has_users.serie_filial', 'systems.name', 'systems.db_name'])
            ->groupBy('user_id');

        // Retornar la vista con los usuarios y el nombre filtrado
        return view('core::user.index', compact('roles', 'users', 'sortBy', 'direction', 'sistemas', 'afiliaciones'));
    }

    /**
     * Mostrar el formulario para crear un nuevo recurso.
     */
    public function create()
    {
        // Obtener todos los roles y tipos de usuarios disponibles
        $type_users = type_users::get();
        $roles = Role::get();

        // Retornar la vista para crear un usuario
        return view('core::user.create', compact('roles', 'type_users'));
    }

    /**
     * Almacenar un nuevo recurso en almacenamiento.
     */
    public function store(UserRequest $request)
    {
        DB::beginTransaction();
        try {
            // Obtener roles como array de IDs (cambiar de idRols a roles)
            $roles = $request->roles ?? [];

            // Obtener IDs de roles válidos que existen en la base de datos
            $validRoleIds = Role::whereIn('id', $roles)->pluck('id')->toArray();

            $password = $this->generatePassword();

            // Crear el usuario
            $user = User::create([
                // Nombre con la primera letra de cada palabra en mayúscula, aunque se escriba a mano
                'name' => DirectorioEmpleados::nombrePropio($request->name),
                'no_nomina' => $request->no_nomina,
                'extension' => $request->extension,
                'email' => $request->email,
                'email_heads' => $request->email_heads,
                'password' => bcrypt($password),
                'remember_token' => Str::random(10),
            ]);

            // Sincronizar roles, solo con IDs válidos
            if (! empty($validRoleIds)) {
                $user->syncRoles($validRoleIds);
            }

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return $request->expectsJson()
                ? response()->json(['message' => 'No se pudo crear el usuario.'], 500)
                : back()->with('error', 'Error en la transacción.');
        }

        UsuarioActualizado::dispatch($user->id);

        // El correo va fuera de la transacción: si falla, el usuario ya quedó guardado.
        // La contraseña generada solo viaja en este correo, así que hay que avisar para asignarla a mano.
        try {
            Mail::to($user->email)->send(new VerificationEmail($user, $password, $request->email));
        } catch (\Throwable $th) {
            report($th);

            $aviso = "Usuario creado, pero no se pudo enviar el correo a {$user->email}. "
                . 'Asígnale una contraseña con "Cambiar contraseña" y pídele que verifique su correo.';

            // También en sesión: el modal recarga la página a los 1.5 s y así el aviso sigue a la vista
            session()->flash('warning', $aviso);

            return $request->expectsJson()
                ? response()->json(['message' => $aviso, 'tipo' => 'warning', 'correo_enviado' => false])
                : back();
        }

        $mensaje = 'Usuario creado con éxito!';

        return $request->expectsJson()
            ? response()->json(['message' => $mensaje, 'correo_enviado' => true])
            : back()->with('success', $mensaje);
    }

    /**
     * Mostrar el recurso especificado.
     */
    public function show(string $id)
    {
        // Obtener todos los roles disponibles
        $type_users = type_users::get();
        $roles = Role::get();
        $sistemas = systems::get();
        $afiliaciones = User::leftjoin('systems_has_users', 'systems_has_users.user_id', 'users.id')
            ->leftjoin('systems', 'systems_has_users.system_id', 'systems.id')
            ->where('users.id', $id)
            ->whereNotNull('systems_has_users.system_id')
            ->get();

        // Obtener el usuario por ID, junto con sus roles
        $user = User::with('roles')
            ->where('id', $id)
            ->first();

        // Retornar la vista con el usuario y los roles
        return view('core::user.[id]', compact('user', 'type_users', 'roles', 'sistemas', 'afiliaciones'));
    }

    /**
     * Buscador del alta: empleados de Vacaciones por nombre o número de nómina (JSON).
     * Indica si el empleado ya tiene usuario en GSK.
     */
    public function buscarEmpleado(Request $request, DirectorioEmpleados $directorio)
    {
        try {
            return response()->json(['empleados' => $directorio->buscar((string) $request->query('q', ''))]);
        } catch (Throwable $e) {
            Log::warning('Alta de usuario: no se pudo buscar en Vacaciones', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'No se pudo consultar la base de Vacaciones. Captura los datos a mano o intenta más tarde.'], 503);
        }
    }

    /**
     * Mostrar el formulario para editar el recurso especificado.
     */
    public function edit(string $id)
    {
        // Implementación de la lógica para editar un usuario
    }

    /**
     * Actualizar el recurso especificado en almacenamiento.
     */
    public function update(Request $request, string $id)
    {
        // Validar la solicitud
        $request->validate([
            'name' => 'required|string|max:255',
            'no_nomina' => 'nullable|numeric|max:999999|unique:users,no_nomina,' . $id,
            'extension' => ['nullable', 'regex:/^[0-9]{1,10}$/'],
            'email' => 'required|string|email|max:255|unique:users,email,' . $id,
            'roles' => 'nullable|array', // Cambiado de idRols a roles como array
            'roles.*' => 'exists:roles,id', // Validar que cada rol exista
        ], [
            'extension.regex' => 'La extensión solo lleva números (hasta 10 dígitos).',
        ]);

        try {
            // Obtener roles como array de IDs directamente
            $roles = $request->roles ?? [];

            // Buscar usuario por ID
            $user = User::with(['roles'])->findOrFail($id);

            // Actualizar información del usuario
            $user->update([
                'name' => $request->name,
                'no_nomina' => $request->no_nomina,
                'extension' => $request->extension,
                'email' => $request->email,
                'email_heads' => $request->email_heads,
            ]);

            // Obtener IDs de roles válidos
            $validRoleIds = Role::whereIn('id', $roles)->pluck('id')->toArray();

            // Sincronizar roles, solo con IDs válidos
            $user->syncRoles($validRoleIds);

            UsuarioActualizado::dispatch($user->id);

            // Redirigir o retornar respuesta
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'action' => 'update',
                    'message' => 'Usuario actualizado exitosamente!',
                ]);
            }

            return back()->with('success', 'Usuario actualizado exitosamente!');
        } catch (Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Error al actualizar: ' . $e->getMessage());
        }
    }

    /**
     * Agrega una afiliación (usuario ↔ sistema externo, con su serie/id en ese sistema).
     * Responde JSON al modal del catálogo; a la vista de detalle le sigue redirigiendo.
     * La tabla no tiene id: una afiliación es system_id + user_id, así que no se permite
     * repetir el sistema (al eliminar se borrarían las dos).
     */
    public function afiliaciones(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $datos = $request->validate([
            'sitema_id' => 'required|exists:systems,id',
            'serie_filial' => 'required|string|max:100',
        ], [
            'sitema_id.required' => 'Selecciona un sistema.',
            'sitema_id.exists' => 'El sistema seleccionado no existe.',
            'serie_filial.required' => 'La serie filial es obligatoria.',
            'serie_filial.max' => 'La serie filial no debe pasar de 100 caracteres.',
        ]);

        $serie = trim($datos['serie_filial']);

        if (systems_has_users::where('system_id', $datos['sitema_id'])->where('user_id', $user->id)->exists()) {
            $mensaje = 'El usuario ya tiene una afiliación con ese sistema. Elimínala primero si quieres cambiar la serie.';

            return $request->expectsJson()
                ? response()->json(['message' => $mensaje, 'errors' => ['sitema_id' => [$mensaje]]], 422)
                : back()->with('error', $mensaje);
        }

        try {
            systems_has_users::create([
                'system_id' => $datos['sitema_id'],
                'user_id' => $user->id,
                'serie_filial' => $serie,
            ]);
        } catch (Throwable $e) {
            report($e);

            return $request->expectsJson()
                ? response()->json(['message' => 'No se pudo guardar la afiliación.'], 500)
                : back()->with('error', 'Error al actualizar.');
        }

        if ($request->expectsJson()) {
            $sistema = systems::find($datos['sitema_id']);

            return response()->json([
                'message' => 'Afiliación agregada.',
                'afiliacion' => [
                    'system_id' => (string) $sistema->id,
                    'name' => $sistema->name,
                    'db_name' => $sistema->db_name,
                    'serie_filial' => $serie,
                ],
            ]);
        }

        return redirect()->back()->with('success', 'Operación realizada con éxito!');
    }

    /**
     * Elimina la afiliación del usuario con un sistema (IdAfiliacion = system_id).
     */
    public function destroyAfiliaciones(Request $request, string $id)
    {
        if (empty($request->IdAfiliacion)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Falta indicar la afiliación a eliminar.'], 422)
                : back()->with('error', 'El campo serie_filial no puede ser nulo.');
        }

        try {
            // Buscamos y eliminamos el registro
            $borradas = systems_has_users::where([
                ['system_id', '=', $request->IdAfiliacion],
                ['user_id', '=', $id],
            ])->delete();
        } catch (Throwable $e) {
            report($e);

            return $request->expectsJson()
                ? response()->json(['message' => 'No se pudo eliminar la afiliación.'], 500)
                : back()->with('error', 'Error al actualizar.');
        }

        if ($request->expectsJson()) {
            return $borradas
                ? response()->json(['message' => 'Afiliación eliminada.'])
                : response()->json(['message' => 'La afiliación ya no existe.'], 404);
        }

        return redirect()->back()->with('success', 'Operación realizada con éxito!');
    }

    /**
     * Dar de baja al usuario: se desactiva en lugar de borrarlo, para conservar su historial (p. ej. en el chat).
     * Un usuario inactivo no puede iniciar sesión y, si tenía una abierta, se le cierra. Conserva sus roles.
     */
    public function destroy(string $id)
    {
        // Verificar si el usuario logueado intenta darse de baja a sí mismo
        if (auth()->id() == $id) {
            return back()->with('error', 'No puedes dar de baja tu propia cuenta.');
        }

        $usuario = User::findOrFail($id);
        $usuario->update(['activo' => false, 'desactivado_at' => now(), 'desactivado_por' => auth()->id()]);

        UsuarioActualizado::dispatch($usuario->id);

        return back()->with('success', 'El usuario se dio de baja correctamente.');
    }

    /**
     * Reactivar a un usuario dado de baja.
     */
    public function reactivar(string $id)
    {
        $usuario = User::findOrFail($id);
        $usuario->update(['activo' => true, 'desactivado_at' => null, 'desactivado_por' => null]);

        UsuarioActualizado::dispatch($usuario->id);

        return back()->with('success', 'El usuario se reactivó correctamente.');
    }

    /**
     * Cambiar la contraseña del usuario especificado.
     */
    public function changePassword(string $id, Request $request)
    {
        // Cada quien puede cambiar la suya (modal "mi contraseña" del layout x-app);
        // la de otro usuario requiere el permiso del catálogo.
        abort_unless(
            (string) $request->user()->id === $id ||$request->user()->can('datos.users.password'),
            403
        );

        // Validar la solicitud de cambio de contraseña
        $request->validate([
            'password' => ['required', 'max:50', Password::min(8)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised(),],
            'password_confirmation' => ['required', 'min:5', 'max:50', 'same:password'],
        ]);
        // return $request;

        try {
            // Actualizar la contraseña del usuario
            User::where('id', $id)->update([
                'password' => Hash::make($request['password']),
            ]);

            return back()->with('success', 'Actualizado correctamente.');
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Error al actualizar.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function generatePassword($length = 10)
    {
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $numbers = '0123456789';
        $specialChars = '!@#$%^&*()-_=+[]{};:,.<>?';

        $allChars = $uppercase . $lowercase . $numbers;

        // Asegurarse de que la contraseña contenga al menos un carácter de cada tipo
        $password = '';
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $specialChars[random_int(0, strlen($specialChars) - 1)];

        // Rellenar el resto de la contraseña con caracteres aleatorios
        for ($i = 4; $i < $length; $i++) {
            $password .= $allChars[random_int(0, strlen($allChars) - 1)];
        }

        // Mezclar la contraseña para mayor seguridad
        return str_shuffle($password);
    }
}
