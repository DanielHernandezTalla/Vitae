<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Contracts\Role;
use App\Services\UserClock;
use App\Services\VitaeStarterKit;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */

    public $timestamps = false;

    protected $fillable = [
        'name',
        'no_nomina',
        'extension',
        'email',
        'email_heads',
        'password',
        'activo',
        'desactivado_at',
        'desactivado_por',
        // Vitae
        'timezone',
        'currency',
        'locale',
        'daily_tip',
        'theme',
    ];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'activo' => 'boolean',
        'desactivado_at' => 'datetime',
        // Qué avisos manda y a qué hora (App\Services\Avisos::ajustes)
        'notifications' => 'array',
    ];

    /**
     * SQL Server en español lee "2026-12-17" como año-día-mes en las columnas `datetime` heredadas (email_verified_at):
     * "20261217" no depende del idioma. En MySQL se queda el formato normal.
     */
    public function getDateFormat(): string
    {
        return $this->getConnection()->getDriverName() === 'sqlsrv' ? 'Ymd H:i:s.v' : parent::getDateFormat();
    }

    public function verificationUrl()
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $this->id, 'hash' => sha1($this->email)]
        );
    }

    /**
     * Cambia la contraseña y cierra las sesiones abiertas en otros equipos: el middleware AuthenticateSession las saca
     * en su siguiente petición, y el token nuevo anula "Mantener sesión". Si es la cuenta en sesión, este equipo sigue dentro.
     */
    public function cambiarContrasena(string $nueva): void
    {
        $this->forceFill(['password' => Hash::make($nueva), 'remember_token' => Str::random(60)])->save();

        if ((string) Auth::id() === (string) $this->id && request()->cookies->has(Auth::guard()->getRecallerName())) {
            Auth::login($this, true);
        }
    }

    /** Hora y día del usuario en su zona horaria (Vitae nunca usa now() directo). */
    public function clock(): UserClock
    {
        return UserClock::for($this);
    }

    protected static function booted(): void
    {
        // Cada usuario nuevo empieza con sus categorías de finanzas, filas y etiquetas de Mi semana
        static::created(fn (User $usuario) => app(VitaeStarterKit::class)->sembrar($usuario));
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /** Ruta de la foto de perfil en el disco public (no hay columna en users: el archivo se nombra con el id) */
    public function rutaFoto(): string
    {
        return 'avatars/' . $this->id . '.jpg';
    }

    /** URL de la foto de perfil, o null si no tiene. ?v= evita que el navegador muestre la anterior al cambiarla */
    public function fotoUrl(): ?string
    {
        $disco = Storage::disk('public');

        return $disco->exists($this->rutaFoto())
            ? asset('storage/' . $this->rutaFoto()) . '?v=' . $disco->lastModified($this->rutaFoto())
            : null;
    }

    /**
     * Puesto del empleado, leído de Vacaciones (DatJefeEmpleados) con su número de nómina; ahí lo
     * mantiene RH. Se guarda 12 horas en caché por usuario, así que la barra superior no consulta la
     * base en cada página. Si Vacaciones no responde regresa null sin guardar, para reintentar después.
     */
    public function puesto(): ?string
    {
        $noNomina = trim((string) $this->no_nomina);
        if ($noNomina === '') {
            return null;
        }

        $clave = 'usuario.puesto.' . $noNomina;
        if (($puesto = Cache::get($clave)) !== null) {
            return $puesto ?: null;
        }

        try {
            $puesto = trim((string) DB::connection('VACACIONES')
                ->table('DatJefeEmpleados')
                ->where('Empleado', $noNomina)
                ->value('PUESTOS'));
        } catch (\Throwable $e) {
            Log::warning('No se pudo leer el puesto en Vacaciones', ['no_nomina' => $noNomina, 'error' => $e->getMessage()]);

            return null;
        }

        // "" también se guarda (no está en Vacaciones): así no se consulta en cada página
        Cache::put($clave, $puesto, now()->addHours(12));

        return $puesto ?: null;
    }
}
