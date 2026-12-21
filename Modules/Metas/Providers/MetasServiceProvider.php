<?php

namespace Modules\Metas\Providers;

use App\Policies\DuenoPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Metas\Entities\Goal;

class MetasServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Metas', 'resources/views'), 'metas');
        Gate::policy(Goal::class, DuenoPolicy::class);
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
