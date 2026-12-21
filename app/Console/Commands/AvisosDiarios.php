<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Avisos;
use App\Services\UserClock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

/** Arma y manda los avisos que ya tocan a cada usuario, a su hora local (en el scheduler cada 5 minutos). */
class AvisosDiarios extends Command
{
    protected $signature = 'vitae:avisos';

    protected $description = 'Notificaciones del día: pagos de tarjeta, gastos fijos, pendientes y rutina';

    public function handle(): int
    {
        $total = 0;
        User::query()->where(fn ($q) => $q->where('activo', true)->orWhereNull('activo'))->get()->each(function (User $usuario) use (&$total) {
            // Los servicios trabajan con el usuario en sesión (BelongsToUser) y su reloj
            Auth::setUser($usuario);
            app()->forgetScopedInstances();
            app()->forgetInstance(UserClock::class);

            try {
                $total += app(Avisos::class)->generar($usuario)->count();
            } catch (\Throwable $e) {
                report($e);
            }
        });

        Auth::forgetUser();
        $this->info("Avisos nuevos: {$total}.");

        return self::SUCCESS;
    }
}
