<?php

use Illuminate\Support\Facades\Route;
use Modules\Notas\Http\Controllers\Auth\LoginController;
use Modules\Notas\Http\Controllers\NotasController;
use Modules\Notas\Http\Middleware\AutenticarNotas;

/*
|--------------------------------------------------------------------------
| Rutas de MTISS Notas (la app)
|--------------------------------------------------------------------------
|
| Todas viven en el subdominio de Notas (RouteServiceProvider les pone el dominio de config('domains.notas') y el
| grupo "web"). En ese subdominio el resto de GSK no responde (middleware global SoloRutasApp).
| Las acciones (JSON) están en acciones.php; el panel de notas de las pantallas de GSK usa las mismas (panel.php).
|
*/

Route::redirect('/', '/notas')->name('notas.raiz');

Route::prefix('notas')->name('notas.')->group(function () {
    // Login con la vista de Notas, contra los mismos usuarios de GSK (la sesión se comparte por SESSION_DOMAIN)
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.store');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::middleware(AutenticarNotas::class)->controller(NotasController::class)->group(function () {
        Route::get('/', 'index')->name('index');

        require __DIR__.'/acciones.php';
    });
});
