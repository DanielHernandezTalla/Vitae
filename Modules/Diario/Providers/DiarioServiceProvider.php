<?php

namespace Modules\Diario\Providers;

use App\Policies\DuenoPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Diario\Entities\JournalEntry;

class DiarioServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Diario', 'resources/views'), 'diario');
        Gate::policy(JournalEntry::class, DuenoPolicy::class);
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
