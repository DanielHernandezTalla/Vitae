<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/** Genera las llaves VAPID de las notificaciones push y las escribe en el .env (solo si no hay). */
class LlavesPush extends Command
{
    protected $signature = 'vitae:llaves-push {--forzar : Reemplazar las que ya hay (los celulares tendrán que activarlas de nuevo)}';

    protected $description = 'Genera las llaves de las notificaciones push (VAPID) en el .env';

    public function handle(): int
    {
        $archivo = app()->environmentFilePath();
        $env = file_get_contents($archivo);
        $hay = preg_match('/^VAPID_PUBLIC_KEY=\S+/m', $env) && preg_match('/^VAPID_PRIVATE_KEY=\S+/m', $env);
        if ($hay && ! $this->option('forzar')) {
            $this->info('Ya hay llaves de push en el .env. Nada que hacer.');

            return self::SUCCESS;
        }

        $llaves = VAPID::createVapidKeys();
        foreach (['VAPID_PUBLIC_KEY' => $llaves['publicKey'], 'VAPID_PRIVATE_KEY' => $llaves['privateKey']] as $clave => $valor) {
            $env = preg_match("/^{$clave}=.*$/m", $env)
                ? preg_replace("/^{$clave}=.*$/m", "{$clave}={$valor}", $env)
                : rtrim($env)."\n{$clave}={$valor}\n";
        }
        file_put_contents($archivo, $env);
        $this->info('Llaves de push guardadas en el .env. Corre php artisan config:cache si usas caché de configuración.');

        return self::SUCCESS;
    }
}
