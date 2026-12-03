<?php

use Illuminate\Support\Facades\Route;
use Modules\Vitae\Http\Controllers\SettingsController;
use Modules\Vitae\Http\Controllers\TodayController;

// Hoy: la pantalla de inicio. Conserva el nombre home.home, que usan los enlaces "Inicio" del Core.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [TodayController::class, 'index'])->name('home.home');

    // Ajustes: zona horaria, apariencia y frase del día. Las categorías (permiso finanzas) viven en el módulo Finanzas.
    Route::get('/ajustes', [SettingsController::class, 'index'])->name('ajustes.index');
    Route::put('/ajustes/perfil', [SettingsController::class, 'updateProfile'])->name('ajustes.perfil');
});
