<?php

use Illuminate\Support\Facades\Route;
use Modules\Notas\Http\Controllers\NotasController;

/*
|--------------------------------------------------------------------------
| Panel de notas en las pantallas de GSK
|--------------------------------------------------------------------------
|
| El botón flotante de notas (notas::panel.boton, en x-app-module-layout) trabaja desde el dominio de GSK con la
| sesión de GSK, sin pasar al subdominio de Notas. Mismas acciones que la app (acciones.php), bajo /notas-panel.
| Sin dominio fijo (como el resto de GSK); en los subdominios de las apps no responde (SoloRutasApp).
|
*/

Route::prefix('notas-panel')->name('notas.panel.')->middleware('auth')->controller(NotasController::class)->group(function () {
    require __DIR__.'/acciones.php';
});
