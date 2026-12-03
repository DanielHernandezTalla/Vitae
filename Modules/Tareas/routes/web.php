<?php

use Illuminate\Support\Facades\Route;
use Modules\Tareas\Http\Controllers\TaskController;

// Tareas · protegido con el permiso "tareas". Los datos de cada usuario son privados (BelongsToUser + TaskPolicy).
Route::prefix('tareas')->middleware(['auth', 'verified', 'can:tareas'])->name('tareas.')->group(function () {
    Route::get('/', [TaskController::class, 'index'])->name('index');
    Route::post('/', [TaskController::class, 'store'])->name('store');

    // Rutas fijas antes de las que llevan {task}
    Route::post('reorder', [TaskController::class, 'reorder'])->name('reorder');
    Route::delete('completadas', [TaskController::class, 'clearCompleted'])->name('clearCompleted');

    Route::put('{task}', [TaskController::class, 'update'])->whereNumber('task')->name('update');
    Route::patch('{task}/toggle', [TaskController::class, 'toggle'])->whereNumber('task')->name('toggle');
    Route::delete('{task}', [TaskController::class, 'destroy'])->whereNumber('task')->name('destroy');
    Route::post('{id}/restore', [TaskController::class, 'restore'])->whereNumber('id')->name('restore');
});
