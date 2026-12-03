<?php

use Illuminate\Support\Facades\Route;
use Modules\Diario\Http\Controllers\JournalController;

// Diario · protegido con el permiso "diario". Los datos de cada usuario son privados (BelongsToUser).
Route::prefix('diario')->middleware(['auth', 'verified', 'can:diario'])->name('diario.')->group(function () {
    Route::get('/{date?}', [JournalController::class, 'show'])->where('date', '\d{4}-\d{2}-\d{2}')->name('index');
    Route::put('/{date}', [JournalController::class, 'upsert'])->where('date', '\d{4}-\d{2}-\d{2}')->name('guardar');
});
