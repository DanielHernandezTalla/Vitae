<?php

namespace Modules\Vitae\Providers;

use Illuminate\Support\ServiceProvider;

class VitaeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Vitae', 'resources/views'), 'vitae');
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
