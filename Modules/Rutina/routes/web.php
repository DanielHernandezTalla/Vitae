<?php

use Illuminate\Support\Facades\Route;

// Rutina · protegido con el permiso "rutina". Los datos de cada usuario son privados (BelongsToUser).
Route::prefix('rutina')->middleware(['auth', 'verified', 'can:rutina'])->name('rutina.')->group(function () {
    // Pantalla provisional hasta la Fase 2
    Route::view('/', 'vitae::proximamente', [
        'titulo' => 'Rutina',
        'seccion' => 'rutina',
        'fase' => 'Fase 2',
        'descripcion' => 'Aquí marcarás tu rutina por bloques: mañana, durante el día, noche y semanal.',
    ])->name('index');
});
