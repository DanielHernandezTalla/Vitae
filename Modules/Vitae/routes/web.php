<?php

use Illuminate\Support\Facades\Route;
use Modules\Vitae\Http\Controllers\TodayController;

// Hoy: la pantalla de inicio. Conserva el nombre home.home, que usan los enlaces "Inicio" del Core.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [TodayController::class, 'index'])->name('home.home');

    // Ajustes: pantalla provisional hasta la Fase 4a (perfil, zona horaria, frase del día y categorías)
    Route::view('/ajustes', 'vitae::proximamente', [
        'titulo' => 'Ajustes',
        'seccion' => 'ajustes',
        'fase' => 'Fase 4a',
        'descripcion' => 'Aquí cambiarás tu zona horaria, la frase del día, la apariencia y tus categorías.',
    ])->name('ajustes.index');
});
