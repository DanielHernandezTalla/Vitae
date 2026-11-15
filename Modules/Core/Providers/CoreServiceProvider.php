<?php

namespace Modules\Core\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Entities\Modulo;

class CoreServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Core';

    protected string $moduleNameLower = 'core';

    /**
     * Boot the application events.
     */
    public function boot(): void
    {
        $this->registerCommands();
        $this->registerCommandSchedules();
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        View::composer('*', function ($view) {
            if (!Auth::check()) {
                return;
            }

            $view->with($this->menuCompartido());
        });
    }

    /**
     * $modulo (el de la URL, con sus categorías y pantallas permitidas) y $modulos (los del usuario).
     * El composer '*' corre en cada vista y componente de la página, así que se calcula una sola vez
     * por petición y se guarda en los atributos del request.
     */
    private function menuCompartido(): array
    {
        $request = request();

        if (!$request->attributes->has('gsk.menu')) {
            $alias = $request->segment(1);
            $userRoleIds = Auth::user()->roles->pluck('id');

            // Solo las categorías y pantallas a las que el usuario tiene permiso
            $permitidas = [
                'categorias' => function ($query) use ($userRoleIds) {
                    $query->whereHas('typePermissions.permissions.roles', function ($q) use ($userRoleIds) {
                        $q->whereIn('roles.id', $userRoleIds);
                    });
                },
                'categorias.typePermissions' => function ($query) use ($userRoleIds) {
                    $query->whereHas('permissions.roles', function ($q) use ($userRoleIds) {
                        $q->whereIn('roles.id', $userRoleIds);
                    });
                },
            ];

            // Con sus pantallas ya cargadas: el home las usa para cambiar de módulo sin recargar
            $modulos = Modulo::where('activo', true)
                ->whereHas('categorias.typePermissions.permissions', function ($query) use ($userRoleIds) {
                    $query->whereHas('roles', function ($q) use ($userRoleIds) {
                        $q->whereIn('roles.id', $userRoleIds);
                    });
                })
                ->with($permitidas)
                ->orderBy('orden')
                ->get();

            // El de la URL se toma de la lista si está activo; si no, se consulta aparte
            $modulo = $alias
                ? ($modulos->first(fn ($m) => mb_strtolower($m->name) === mb_strtolower($alias))
                    ?? Modulo::whereRaw('LOWER(name) = ?', [strtolower($alias)])->with($permitidas)->first())
                : null;

            $request->attributes->set('gsk.menu', [
                'modulo' => $modulo,
                'modulos' => $modulos,
            ]);
        }

        return $request->attributes->get('gsk.menu');
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    /**
     * Register commands in the format of Command::class
     */
    protected function registerCommands(): void
    {
        // $this->commands([]);
    }

    /**
     * Register command Schedules.
     */
    protected function registerCommandSchedules(): void
    {
        // $this->app->booted(function () {
        //     $schedule = $this->app->make(Schedule::class);
        //     $schedule->command('inspire')->hourly();
        // });
    }

    /**
     * Register translations.
     */
    public function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/' . $this->moduleNameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
            $this->loadJsonTranslationsFrom($langPath);
        } else {
            $this->loadTranslationsFrom(module_path($this->moduleName, 'lang'), $this->moduleNameLower);
            $this->loadJsonTranslationsFrom(module_path($this->moduleName, 'lang'));
        }
    }

    /**
     * Register config.
     */
    protected function registerConfig(): void
    {
        $this->publishes([module_path($this->moduleName, 'config/config.php') => config_path($this->moduleNameLower . '.php')], 'config');
        $this->mergeConfigFrom(module_path($this->moduleName, 'config/config.php'), $this->moduleNameLower);
    }

    /**
     * Register views.
     */
    public function registerViews(): void
    {
        $viewPath = resource_path('views/modules/' . $this->moduleNameLower);
        $sourcePath = module_path($this->moduleName, 'resources/views');

        $this->publishes([$sourcePath => $viewPath], ['views', $this->moduleNameLower . '-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->moduleNameLower);

        $componentNamespace = str_replace('/', '\\', config('modules.namespace') . '\\' . $this->moduleName . '\\' . ltrim(config('modules.paths.generator.component-class.path'), config('modules.paths.app_folder', '')));
        Blade::componentNamespace($componentNamespace, $this->moduleNameLower);
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [];
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (config('view.paths') as $path) {
            if (is_dir($path . '/modules/' . $this->moduleNameLower)) {
                $paths[] = $path . '/modules/' . $this->moduleNameLower;
            }
        }

        return $paths;
    }
}
