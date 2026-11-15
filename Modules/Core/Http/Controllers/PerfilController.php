<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\type_users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Modules\Core\Services\FotoPerfilService;
use Spatie\Permission\Models\Permission;
use RuntimeException;
use Throwable;

/**
 * Mi perfil: datos generales del usuario en sesión, sus roles y permisos, y su foto.
 * Solo trabaja con Auth::user(); no recibe ids.
 */
class PerfilController extends Controller
{
    public function __construct()
    {
        // $this->middleware('can:perfil.index')->only('index');
        // $this->middleware('can:perfil.foto')->only(['foto', 'eliminarFoto']);
        $this->middleware('can:perfil.password')->only('password');
        $this->middleware('can:perfil.extension')->only('extension');
    }

    public function index()
    {
        $user = Auth::user()->load(['roles' => fn ($q) => $q->withCount('permissions')->orderBy('name')]);

        $permissionIds = $user->getAllPermissions()->pluck('id');

        // Permisos agrupados Módulo → Pantalla; los que no cuelgan de una pantalla van a "Otros"
        $permisos = Permission::select(
            'permissions.id',
            'permissions.name',
            'permissions.route_name as evento',
            'type_permissions.name as pantalla',
            'modulos.name as modulo',
            'modulos.icono as modulo_icono'
        )
            ->leftJoin('type_permissions', 'type_permissions.id', 'permissions.type_permissions_id')
            ->leftJoin('category_type_permissions', 'category_type_permissions.id', 'type_permissions.category_type_permissions_id')
            ->leftJoin('modulos', 'modulos.id', 'category_type_permissions.modulo_id')
            ->whereIn('permissions.id', $permissionIds)
            ->orderBy('modulos.orden')
            ->orderBy('category_type_permissions.orden')
            ->orderBy('type_permissions.orden')
            ->orderBy('permissions.orden')
            ->get();

        // Arreglo plano para el buscador de la pestaña Permisos (Alpine)
        $permisosPorModulo = $permisos
            ->groupBy(fn ($p) => $p->modulo ?? 'Otros')
            ->map(fn ($perms, $modulo) => [
                'nombre' => $modulo,
                'icono' => $perms->first()->modulo_icono ?: 'bi-grid',
                'pantallas' => $perms->groupBy(fn ($p) => $p->pantalla ?? 'Sin pantalla')
                    ->map(fn ($pp, $pantalla) => [
                        'nombre' => $pantalla,
                        'permisos' => $pp->map(fn ($p) => [
                            'name' => $p->name,
                            'evento' => $p->evento ?: $p->name,
                        ])->values(),
                    ])
                    ->values(),
            ])
            ->values();

        return view('core::perfil.index', [
            'user' => $user,
            'puesto' => $user->puesto(),
            'permisosPorModulo' => $permisosPorModulo,
            'totalPermisos' => $permissionIds->count(),
        ]);
    }

    /** Guarda la foto de perfil: recorte cuadrado al centro, 320×320, JPG */
    public function foto(Request $request, FotoPerfilService $fotos)
    {
        // Si PHP no pudo recibir el archivo, decir por qué (la regla 'uploaded' de Laravel da un mensaje genérico)
        $archivo = $request->file('foto');
        if ($archivo && !$archivo->isValid()) {
            $motivo = match ($archivo->getError()) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen pesa más de lo que permite el servidor (' . ini_get('upload_max_filesize') . '). Elige una más pequeña.',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo escribir el archivo temporal (revisar upload_tmp_dir en php.ini y sus permisos).',
                UPLOAD_ERR_PARTIAL => 'La imagen llegó incompleta. Intenta de nuevo.',
                default => 'El servidor rechazó la imagen: ' . $archivo->getErrorMessage(),
            };
            Log::warning('Perfil: subida de foto rechazada', ['user' => Auth::id(), 'error' => $archivo->getError(), 'detalle' => $archivo->getErrorMessage()]);

            return back()->with('error', $motivo);
        }

        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'foto.required' => 'Selecciona una imagen.',
            'foto.image' => 'El archivo debe ser una imagen.',
            'foto.mimes' => 'La imagen debe ser JPG, PNG o WebP.',
            'foto.max' => 'La imagen no debe pesar más de 5 MB.',
            // PHP rechaza el archivo antes de llegar aquí si pasa de upload_max_filesize (php.ini)
            'foto.uploaded' => 'La imagen pesa más de lo que permite el servidor (' . ini_get('upload_max_filesize') . '). Elige una más pequeña.',
        ]);

        try {
            // Recorte, guardado y aviso a los módulos con copia del usuario (p. ej. el chat)
            $fotos->guardar(Auth::user(), $request->file('foto'));

            // Se guardó, pero el navegador solo la ve a través del enlace public/storage (php artisan storage:link)
            if (!file_exists(public_path('storage/' . Auth::user()->rutaFoto()))) {
                return back()->with('warning', 'La foto se guardó, pero no se puede mostrar: falta el enlace public/storage en el servidor (php artisan storage:link).');
            }

            return back()->with('success', 'Foto de perfil actualizada.');
        } catch (RuntimeException $e) {
            // Mensaje ya pensado para el usuario (imagen ilegible, sin GD, sin permiso de escritura)
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Perfil: error al guardar la foto', ['user' => Auth::id(), 'error' => $e->getMessage()]);

            return back()->with('error', 'No se pudo guardar la foto: ' . $e->getMessage());
        }
    }

    public function eliminarFoto(FotoPerfilService $fotos)
    {
        $fotos->eliminar(Auth::user());

        return back()->with('success', 'Foto de perfil eliminada.');
    }

    /** Cambia la contraseña del usuario en sesión; pide la actual. Errores en el bag 'password' (abre la pestaña Seguridad) */
    public function password(Request $request)
    {
        $request->validateWithBag('password', [
            'password_actual' => ['required', 'current_password'],
            'password' => ['required', 'max:50', 'confirmed', 'different:password_actual', Password::min(8)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()],
        ], [
            'password_actual.required' => 'Escribe tu contraseña actual.',
            'password_actual.current_password' => 'La contraseña actual no es correcta.',
            'password.required' => 'Escribe la contraseña nueva.',
            'password.confirmed' => 'La confirmación no coincide con la contraseña nueva.',
            'password.different' => 'La contraseña nueva debe ser distinta de la actual.',
        ]);

        Auth::user()->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Contraseña actualizada.')->with('perfil_tab', 'seguridad');
    }

    /** El usuario corrige su propia extensión telefónica (el admin también la edita en el catálogo de usuarios) */
    public function extension(Request $request)
    {
        $datos = $request->validate(
            ['extension' => ['nullable', 'regex:/^[0-9]{1,10}$/']],
            ['extension.regex' => 'La extensión solo lleva números (hasta 10 dígitos).']
        );

        Auth::user()->update(['extension' => $datos['extension'] ?? null]);

        return back()->with('success', 'Extensión actualizada.')->with('perfil_tab', 'datos');
    }
}
