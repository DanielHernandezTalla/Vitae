<?php

namespace App\Providers;

use App\Models\Passkey;
use App\Policies\DuenoPolicy;
use App\Services\UserClock;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // La hora y el día del usuario en sesión (Vitae nunca usa now() directo). Uno por petición.
        $this->app->scoped(UserClock::class, fn () => new UserClock(auth()->user()));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Carbon::setUTF8(true);
        Carbon::setLocale(config('app.locale'));
        setlocale(LC_ALL, 'es_MX', 'es', 'ES', 'es_MX.utf8');
        Gate::policy(Passkey::class, DuenoPolicy::class);
    }
}
