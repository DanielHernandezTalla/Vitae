<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\VitaeStarterKit;
use Illuminate\Console\Command;

/**
 * Siembra la configuración inicial de Vitae a un usuario que no se creó desde la app
 * (p. ej. el administrador del script 02_VITAE_datos_iniciales.sql). Repetible.
 */
class PrepararUsuarioVitae extends Command
{
    protected $signature = 'vitae:preparar-usuario {email : Correo del usuario}';

    protected $description = 'Siembra categorías de finanzas y filas y etiquetas de Mi semana a un usuario existente';

    public function handle(VitaeStarterKit $kit): int
    {
        $usuario = User::where('email', $this->argument('email'))->first();

        if (! $usuario) {
            $this->error('No existe un usuario con ese correo.');

            return self::FAILURE;
        }

        $kit->sembrar($usuario);
        $this->info("Listo: {$usuario->name} tiene su configuración inicial de Vitae.");

        return self::SUCCESS;
    }
}
