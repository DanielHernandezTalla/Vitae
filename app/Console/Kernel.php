<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Artisan;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Finanzas: vencimientos de inversiones y foto del patrimonio (a las 23:55–23:59 de cada usuario).
        // Con call() corre dentro del mismo proceso: ->command() abre otro con proc_open, que Hostinger tiene deshabilitado.
        $schedule->call(fn () => Artisan::call('vitae:finanzas-diario'))
            ->name('vitae:finanzas-diario')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        // Notificaciones: el resumen de la mañana y el recordatorio de la rutina, a la hora de cada usuario
        $schedule->call(fn () => Artisan::call('vitae:avisos'))
            ->name('vitae:avisos')
            ->everyFiveMinutes()
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
