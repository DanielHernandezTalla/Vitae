<?php

namespace Modules\Rutina\Providers;

use Illuminate\Support\ServiceProvider;

class RutinaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Rutina', 'resources/views'), 'rutina');
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
