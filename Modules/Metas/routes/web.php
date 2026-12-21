<?php

use Illuminate\Support\Facades\Route;
use Modules\Metas\Http\Controllers\MetaController;

// Metas · protegido con el permiso "metas". Los datos de cada usuario son privados (BelongsToUser + DuenoPolicy).
Route::prefix('metas')->middleware(['auth', 'verified', 'can:metas'])->name('metas.')->group(function () {
    Route::get('/', [MetaController::class, 'index'])->name('index');
    Route::post('/', [MetaController::class, 'store'])->name('store');
    Route::get('{goal}', [MetaController::class, 'show'])->whereNumber('goal')->name('show');
    Route::put('{goal}', [MetaController::class, 'update'])->whereNumber('goal')->name('update');
    Route::delete('{goal}', [MetaController::class, 'destroy'])->whereNumber('goal')->name('destroy');
    Route::post('{goal}/sumar', [MetaController::class, 'sumar'])->whereNumber('goal')->name('sumar');
    Route::post('{goal}/pasos', [MetaController::class, 'storeStep'])->whereNumber('goal')->name('pasos.store');
    Route::patch('{goal}/pasos/{step}', [MetaController::class, 'toggleStep'])->whereNumber(['goal', 'step'])->name('pasos.toggle');
    Route::delete('{goal}/pasos/{step}', [MetaController::class, 'destroyStep'])->whereNumber(['goal', 'step'])->name('pasos.destroy');
});
