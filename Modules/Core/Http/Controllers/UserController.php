<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Mail\VerificationEmail;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $allowedSort = ['id' => 'users.id', 'name' => 'users.name', 'no_nomina' => 'users.no_nomina'];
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
                    ->orWhere('users.no_nomina', 'like', '%' . $name . '%');
            })
            ->orderBy($allowedSort[$sortBy], $direction)
            ->paginate($paginate)
            ->appends(request()->query());

        // Retornar la vista con los usuarios y el nombre filtrado
        return view('core::user.index', compact('roles', 'users', 'sortBy', 'direction'));
    }

    /**
     * Mostrar el formulario para crear un nuevo recurso.
     */
    public function create()
    {
        // Roles disponibles
        $roles = Role::get();

        // Retornar la vista para crear un usuario
        return view('core::user.create', compact('roles'));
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
                'email' => $request->email,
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
     * Un usuario se ve y se edita en la ventana del catálogo; la dirección /core/users/{id} lleva ahí.
     */
    public function show(string $id)
    {
        return redirect()->route('datos.users.index');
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
            'email' => 'required|string|email|max:255|unique:users,email,' . $id,
            'roles' => 'nullable|array', // Cambiado de idRols a roles como array
            'roles.*' => 'exists:roles,id', // Validar que cada rol exista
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
                'email' => $request->email,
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
            'password_confirmation' => ['required', 'same:password'],
        ], [], ['password' => 'contraseña nueva', 'password_confirmation' => 'confirmar contraseña']);

        try {
            // Actualizar la contraseña del usuario
            $propia = (string) $request->user()->id === $id;
            ($propia ? $request->user() : User::findOrFail($id))->cambiarContrasena($request['password']);
            $mensaje = $propia
                ? 'Contraseña actualizada. Se cerró tu sesión en los demás equipos.'
                : 'Contraseña actualizada. Se cerraron sus sesiones abiertas.';

            return $request->wantsJson()
                ? response()->json(['message' => $mensaje])
                : back()->with('success', $mensaje);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'No se pudo cambiar la contraseña. Intenta de nuevo.'], 500);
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
