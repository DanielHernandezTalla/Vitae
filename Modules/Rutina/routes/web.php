<?php

use Illuminate\Support\Facades\Route;
use Modules\Rutina\Http\Controllers\HabitController;
use Modules\Rutina\Http\Controllers\RoutineController;

// Rutina · protegido con el permiso "rutina". Los datos de cada usuario son privados (BelongsToUser).
Route::prefix('rutina')->middleware(['auth', 'verified', 'can:rutina'])->name('rutina.')->group(function () {
    Route::get('/', [RoutineController::class, 'today'])->name('index');
    Route::get('/semana/{monday?}', [RoutineController::class, 'week'])
        ->where('monday', '\d{4}-\d{2}-\d{2}')->name('semana');
    Route::put('/frase', [RoutineController::class, 'frase'])->name('frase');

    // Rutas fijas antes de las que llevan {habit}
    Route::post('/pasos', [HabitController::class, 'store'])->name('pasos.store');
    Route::post('/pasos/reorder', [HabitController::class, 'reorder'])->name('pasos.reorder');
    Route::put('/pasos/{habit}', [HabitController::class, 'update'])->whereNumber('habit')->name('pasos.update');
    Route::post('/pasos/{habit}/toggle', [HabitController::class, 'toggle'])->whereNumber('habit')->name('pasos.toggle');
    Route::patch('/pasos/{habit}/archive', [HabitController::class, 'archive'])->whereNumber('habit')->name('pasos.archive');
});
