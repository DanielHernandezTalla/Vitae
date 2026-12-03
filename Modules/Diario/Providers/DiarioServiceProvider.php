<?php

namespace Modules\Diario\Providers;

use Illuminate\Support\ServiceProvider;

class DiarioServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Diario', 'resources/views'), 'diario');
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
