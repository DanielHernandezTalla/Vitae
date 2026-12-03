<?php

use Illuminate\Support\Facades\Route;

// Tareas · protegido con el permiso "tareas". Los datos de cada usuario son privados (BelongsToUser).
Route::prefix('tareas')->middleware(['auth', 'verified', 'can:tareas'])->name('tareas.')->group(function () {
    // Pantalla provisional hasta la Fase 1
    Route::view('/', 'vitae::proximamente', [
        'titulo' => 'Tareas',
        'seccion' => 'tareas',
        'fase' => 'Fase 1',
        'descripcion' => 'Aquí vivirán tus pendientes por grupos: atrasadas, hoy, mañana, próximas y sin fecha.',
    ])->name('index');
});
