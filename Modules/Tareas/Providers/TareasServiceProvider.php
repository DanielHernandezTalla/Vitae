<?php

namespace Modules\Tareas\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Tareas\Entities\Task;
use Modules\Tareas\Policies\TaskPolicy;

class TareasServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Tareas', 'resources/views'), 'tareas');
        Gate::policy(Task::class, TaskPolicy::class);
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
