<?php

use Illuminate\Support\Facades\Route;
use Modules\Notas\Http\Controllers\CarpetasController;

/*
|--------------------------------------------------------------------------
| Acciones de las notas (JSON)
|--------------------------------------------------------------------------
|
| Se registran dos veces, dentro de un grupo con NotasController:
|   - web.php: en el subdominio de Notas (la app), nombres notas.*
|   - panel.php: en GSK, bajo /notas-panel (el botón de notas de cada pantalla), nombres notas.panel.*
| PUT/DELETE llegan como POST con X-HTTP-Method-Override (IIS con WebDAV los rechaza).
|
*/

Route::get('/datos', 'listar')->name('datos');
Route::get('/contar', 'contar')->name('contar');
Route::get('/usuarios', 'candidatos')->name('candidatos');
Route::put('/orden', 'ordenar')->name('orden');

// Carpetas (árbol, crear, renombrar/color, borrar, compartir)
Route::prefix('/carpetas')->name('carpetas.')->controller(CarpetasController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::prefix('/{carpeta}')->whereNumber(['carpeta', 'usuario'])->group(function () {
        Route::put('/', 'update')->name('update');
        Route::delete('/', 'destroy')->name('destroy');
        Route::get('/compartir', 'compartidaCon')->name('compartir.index');
        Route::post('/compartir', 'compartir')->name('compartir.store');
        Route::delete('/compartir/{usuario}', 'dejarDeCompartir')->name('compartir.destroy');
    });
});

Route::post('/', 'store')->name('store');
Route::prefix('/{nota}')->whereNumber(['nota', 'usuario'])->group(function () {
    Route::put('/', 'update')->name('update');
    Route::delete('/', 'destroy')->name('destroy');
    Route::put('/preferencias', 'preferencias')->name('preferencias');
    Route::put('/lista/{elemento}', 'marcar')->where('elemento', '[A-Za-z0-9_-]{1,20}')->name('marcar');
    Route::put('/pantalla', 'ligar')->name('ligar');
    Route::delete('/pantalla', 'desligar')->name('desligar');
    Route::put('/carpeta', 'mover')->name('mover');
    Route::get('/compartir', 'compartidaCon')->name('compartir.index');
    Route::post('/compartir', 'compartir')->name('compartir.store');
    Route::delete('/compartir/{usuario}', 'dejarDeCompartir')->name('compartir.destroy');
});
