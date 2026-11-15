<?php

namespace Modules\Core\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Routing\Router;

class ModuleServiceProvider extends ServiceProvider
{
    public function boot(Router $router)
    {
        // Registrar middlewares del módulo
        $router->aliasMiddleware('auth', \App\Http\Middleware\Authenticate::class);
        $router->aliasMiddleware('can', \Illuminate\Auth\Middleware\Authorize::class);
        // ... otros middlewares necesarios
    }
}
