<?php

use Illuminate\Support\Facades\Route;
use Modules\Archivos\Http\Controllers\AccionesController;
use Modules\Archivos\Http\Controllers\AdministracionController;
use Modules\Archivos\Http\Controllers\Auth\LoginController;
use Modules\Archivos\Http\Controllers\ExploradorController;
use Modules\Archivos\Http\Middleware\AutenticarArchivos;

/*
|--------------------------------------------------------------------------
| Rutas de MTISS Archivos
|--------------------------------------------------------------------------
|
| Todas viven en el subdominio de Archivos (RouteServiceProvider les pone el dominio de config('domains.archivos')
| y el grupo "web"). En ese subdominio el resto de GSK no responde (middleware global SoloRutasApp).
| Los demás módulos no usan rutas de aquí: usan el contrato Modules\Archivos\Contratos\Archivos y sirven las
| descargas de sus propios registros.
|
*/

Route::redirect('/', '/archivos')->name('archivos.raiz');

Route::prefix('archivos')->name('archivos.')->group(function () {
    // Login con la vista de Archivos, contra los mismos usuarios de GSK (la sesión se comparte por SESSION_DOMAIN)
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.store');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::middleware(AutenticarArchivos::class)->group(function () {
        Route::get('/', [ExploradorController::class, 'index'])->name('index');

        // Listados del explorador (JSON)
        Route::prefix('datos')->name('datos.')->controller(ExploradorController::class)->group(function () {
            Route::get('/carpeta/{carpeta?}', 'carpeta')->whereUuid('carpeta')->name('carpeta');
            Route::get('/compartidos', 'compartidos')->name('compartidos');
            Route::get('/papelera', 'papelera')->name('papelera');
            Route::get('/uso', 'uso')->name('uso');
            Route::get('/origenes', 'origenes')->name('origenes');
            Route::get('/origenes/{tipo}', 'origen')->where('tipo', '[a-z0-9._-]+')->name('origen');
            Route::get('/buscar', 'buscar')->name('buscar');
        });

        // Ver y descargar (con permisos); los archivos nunca tienen URL pública
        Route::get('/ver/{uuid}', [AccionesController::class, 'ver'])->whereUuid('uuid')->name('ver');
        Route::get('/descargar/{uuid}', [AccionesController::class, 'descargar'])->whereUuid('uuid')->name('descargar');

        // Acciones (JSON). PUT/DELETE llegan como POST con X-HTTP-Method-Override (IIS con WebDAV los rechaza)
        Route::controller(AccionesController::class)->group(function () {
            Route::post('/subir', 'subir')->name('subir');
            Route::post('/carpetas', 'crearCarpeta')->name('carpetas.store');
            Route::put('/renombrar', 'renombrar')->name('renombrar');
            Route::put('/mover', 'mover')->name('mover');
            Route::delete('/borrar', 'borrar')->name('borrar');
            Route::put('/restaurar', 'restaurar')->name('restaurar');
            Route::delete('/papelera', 'vaciarPapelera')->name('papelera.vaciar');
            Route::prefix('/versiones/{uuid}')->whereUuid('uuid')->name('versiones.')->group(function () {
                Route::get('/', 'versiones')->name('index');
                Route::post('/', 'subirVersion')->name('store');
                Route::put('/{numero}/restaurar', 'restaurarVersion')->whereNumber('numero')->name('restaurar');
                Route::get('/{numero}/descargar', 'descargarVersion')->whereNumber('numero')->name('descargar');
            });
            Route::get('/compartir/{tipo}/{uuid}', 'compartidoCon')->whereUuid('uuid')->name('compartir.index');
            Route::post('/compartir', 'compartir')->name('compartir.store');
            Route::delete('/compartir/{permiso}', 'dejarDeCompartir')->whereNumber('permiso')->name('compartir.destroy');
            Route::get('/candidatos', 'candidatos')->name('candidatos');
        });

        // Administración (archivos.admin): cuotas y registro de actividad
        Route::prefix('admin')->name('admin.')->controller(AdministracionController::class)->group(function () {
            Route::get('/cuotas', 'cuotas')->name('cuotas');
            Route::post('/cuotas', 'guardarCuota')->name('cuotas.store');
            Route::delete('/cuotas/{cuota}', 'borrarCuota')->whereNumber('cuota')->name('cuotas.destroy');
            Route::get('/actividad', 'actividad')->name('actividad');
        });
    });
});
