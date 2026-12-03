<?php

namespace Modules\Finanzas\Providers;

use Illuminate\Support\ServiceProvider;

class FinanzasServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Finanzas', 'resources/views'), 'finanzas');
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
