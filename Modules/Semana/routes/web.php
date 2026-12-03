<?php

use Illuminate\Support\Facades\Route;

// Mi semana · protegido con el permiso "semana". Los datos de cada usuario son privados (BelongsToUser).
Route::prefix('semana')->middleware(['auth', 'verified', 'can:semana'])->name('semana.')->group(function () {
    // Pantalla provisional hasta la Fase 2
    Route::view('/', 'vitae::proximamente', [
        'titulo' => 'Mi semana',
        'seccion' => 'semana',
        'fase' => 'Fase 2',
        'descripcion' => 'Aquí verás tu semana tipo de lunes a domingo y lo que hiciste cada día.',
    ])->name('index');
});
