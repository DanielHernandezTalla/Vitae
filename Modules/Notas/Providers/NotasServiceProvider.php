<?php

namespace Modules\Notas\Providers;

use Illuminate\Support\ServiceProvider;

class NotasServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Notas';

    protected string $moduleNameLower = 'notas';

    public function boot(): void
    {
        $this->mergeConfigFrom(module_path($this->moduleName, 'config/config.php'), $this->moduleNameLower);
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), $this->moduleNameLower);
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    public function provides(): array
    {
        return [];
    }
}
