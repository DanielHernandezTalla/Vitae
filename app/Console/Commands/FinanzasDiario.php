<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UserClock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Modules\Finanzas\Services\NetWorth;
use Modules\Finanzas\Services\TermDeposits;

/**
 * Tarea del scheduler (cada 5 minutos): para cada usuario con Finanzas, pasa a "Por liquidar" las inversiones que
 * vencieron hoy en su zona y, a partir de las 23:55 de su hora, guarda la foto del patrimonio del día.
 * Con --foto la guarda ya, a cualquier hora.
 */
class FinanzasDiario extends Command
{
    protected $signature = 'vitae:finanzas-diario {--foto : Guardar la foto del patrimonio aunque no sea de noche}';

    protected $description = 'Vencimientos de inversiones a plazo y foto diaria del patrimonio de cada usuario';

    public function handle(): int
    {
        $fotos = 0;
        $vencidas = 0;

        User::query()->get()->filter(fn (User $u) => $u->can('finanzas'))->each(function (User $usuario) use (&$fotos, &$vencidas) {
            // Los servicios trabajan con el usuario en sesión (BelongsToUser) y su reloj
            Auth::setUser($usuario);
            app()->forgetScopedInstances();
            app()->forgetInstance(UserClock::class);
            $reloj = app(UserClock::class);

            $vencidas += app(TermDeposits::class)->refrescarEstados($reloj->today());

            $ahora = $reloj->now();
            if ($this->option('foto') || ($ahora->hour === 23 && $ahora->minute >= 55)) {
                app(NetWorth::class)->tomarFoto($reloj->today());
                $fotos++;
            }
        });

        Auth::forgetUser();
        $this->info("Inversiones por liquidar: {$vencidas}. Fotos de patrimonio: {$fotos}.");

        return self::SUCCESS;
    }
}
