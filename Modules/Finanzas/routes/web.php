<?php

use Illuminate\Support\Facades\Route;

// Finanzas · protegido con el permiso "finanzas". Los datos de cada usuario son privados (BelongsToUser).
Route::prefix('finanzas')->middleware(['auth', 'verified', 'can:finanzas'])->name('finanzas.')->group(function () {
    // Pantalla provisional hasta la Fase 4
    Route::view('/', 'vitae::proximamente', [
        'titulo' => 'Finanzas',
        'seccion' => 'finanzas',
        'fase' => 'Fase 4',
        'descripcion' => 'Aquí llevarás tus cuentas, deudas, inversiones, acciones y patrimonio neto.',
    ])->name('index');
});
