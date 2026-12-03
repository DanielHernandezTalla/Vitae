<?php

namespace Modules\Semana\Providers;

use Illuminate\Support\ServiceProvider;

class SemanaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Semana', 'resources/views'), 'semana');
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
