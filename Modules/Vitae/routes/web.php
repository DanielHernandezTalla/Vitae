<?php

use Illuminate\Support\Facades\Route;
use Modules\Vitae\Http\Controllers\AvisoController;
use Modules\Vitae\Http\Controllers\SettingsController;
use Modules\Vitae\Http\Controllers\TodayController;

// Hoy: la pantalla de inicio. Conserva el nombre home.home, que usan los enlaces "Inicio" del Core.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [TodayController::class, 'index'])->name('home.home');

    // Ajustes: zona horaria, apariencia y frase del día. Las categorías (permiso finanzas) viven en el módulo Finanzas.
    Route::get('/ajustes', [SettingsController::class, 'index'])->name('ajustes.index');
    Route::put('/ajustes/perfil', [SettingsController::class, 'updateProfile'])->name('ajustes.perfil');

    // Centro de avisos (campana de Hoy) y notificaciones push
    Route::get('/avisos', [AvisoController::class, 'index'])->name('avisos.index');
    Route::post('/avisos/celulares', [AvisoController::class, 'suscribir'])->name('avisos.suscribir');
    Route::delete('/avisos/celulares', [AvisoController::class, 'desuscribir'])->name('avisos.desuscribir');
    Route::post('/avisos/prueba', [AvisoController::class, 'probar'])->name('avisos.probar');
    Route::put('/ajustes/avisos', [AvisoController::class, 'ajustes'])->name('ajustes.avisos');
});
