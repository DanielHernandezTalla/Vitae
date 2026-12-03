<?php

use Illuminate\Support\Facades\Route;

// Diario · protegido con el permiso "diario". Los datos de cada usuario son privados (BelongsToUser).
Route::prefix('diario')->middleware(['auth', 'verified', 'can:diario'])->name('diario.')->group(function () {
    // Pantalla provisional hasta la Fase 3
    Route::view('/', 'vitae::proximamente', [
        'titulo' => 'Diario',
        'seccion' => 'diario',
        'fase' => 'Fase 3',
        'descripcion' => 'Aquí escribirás una entrada por día, con tu estado de ánimo.',
    ])->name('index');
});
