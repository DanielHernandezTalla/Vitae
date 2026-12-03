<?php

namespace Modules\Tareas\Providers;

use Illuminate\Support\ServiceProvider;

class TareasServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Tareas', 'resources/views'), 'tareas');
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
