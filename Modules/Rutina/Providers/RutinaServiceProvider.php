<?php

namespace Modules\Rutina\Providers;

use App\Policies\DuenoPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Rutina\Entities\Habit;

class RutinaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Rutina', 'resources/views'), 'rutina');
        Gate::policy(Habit::class, DuenoPolicy::class);
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
