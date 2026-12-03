<?php

use Illuminate\Support\Facades\Route;
use Modules\Semana\Http\Controllers\ScheduleEntryController;
use Modules\Semana\Http\Controllers\ScheduleItemController;
use Modules\Semana\Http\Controllers\ScheduleRowController;
use Modules\Semana\Http\Controllers\ScheduleTagController;
use Modules\Semana\Http\Controllers\WeekController;
use Modules\Semana\Http\Controllers\WeekNoteController;

// Mi semana · protegido con el permiso "semana". Los datos de cada usuario son privados (BelongsToUser).
// Rutas fijas (plantilla, entradas, filas…) antes de /{monday}.
Route::prefix('semana')->middleware(['auth', 'verified', 'can:semana'])->name('semana.')->group(function () {
    Route::get('/plantilla', [WeekController::class, 'plantilla'])->name('plantilla');

    Route::name('plantilla.')->prefix('plantilla/actividades')->group(function () {
        Route::post('/', [ScheduleItemController::class, 'store'])->name('store');
        Route::put('/{item}', [ScheduleItemController::class, 'update'])->whereNumber('item')->name('update');
        Route::delete('/{item}', [ScheduleItemController::class, 'destroy'])->whereNumber('item')->name('destroy');
    });

    Route::post('/entradas', [ScheduleEntryController::class, 'store'])->name('entradas.store');
    Route::patch('/entradas/{entry}', [ScheduleEntryController::class, 'update'])->whereNumber('entry')->name('entradas.update');
    Route::delete('/entradas/{entry}', [ScheduleEntryController::class, 'destroy'])->whereNumber('entry')->name('entradas.destroy');

    Route::post('/filas', [ScheduleRowController::class, 'store'])->name('filas.store');
    Route::post('/filas/reorder', [ScheduleRowController::class, 'reorder'])->name('filas.reorder');
    Route::put('/filas/{row}', [ScheduleRowController::class, 'update'])->whereNumber('row')->name('filas.update');
    Route::delete('/filas/{row}', [ScheduleRowController::class, 'destroy'])->whereNumber('row')->name('filas.destroy');

    Route::post('/etiquetas', [ScheduleTagController::class, 'store'])->name('etiquetas.store');
    Route::put('/etiquetas/{tag}', [ScheduleTagController::class, 'update'])->whereNumber('tag')->name('etiquetas.update');
    Route::delete('/etiquetas/{tag}', [ScheduleTagController::class, 'destroy'])->whereNumber('tag')->name('etiquetas.destroy');

    Route::post('/notas', [WeekNoteController::class, 'store'])->name('notas.store');
    Route::put('/notas/{note}', [WeekNoteController::class, 'update'])->whereNumber('note')->name('notas.update');
    Route::delete('/notas/{note}', [WeekNoteController::class, 'destroy'])->whereNumber('note')->name('notas.destroy');

    Route::get('/{monday?}', [WeekController::class, 'show'])->where('monday', '\d{4}-\d{2}-\d{2}')->name('index');
});
