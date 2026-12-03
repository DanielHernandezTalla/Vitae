<?php

use Illuminate\Support\Facades\Route;
use Modules\Finanzas\Http\Controllers\AccountController;
use Modules\Finanzas\Http\Controllers\CapturaController;
use Modules\Finanzas\Http\Controllers\CategoryController;
use Modules\Finanzas\Http\Controllers\NetWorthController;
use Modules\Finanzas\Http\Controllers\TransactionController;
use Modules\Finanzas\Http\Controllers\TransferController;

// Finanzas · protegido con el permiso "finanzas". Los datos de cada usuario son privados (BelongsToUser + DuenoPolicy).
Route::prefix('finanzas')->middleware(['auth', 'verified', 'can:finanzas'])->name('finanzas.')->group(function () {
    Route::get('/', [NetWorthController::class, 'index'])->name('index');
    Route::get('/captura', CapturaController::class)->name('captura');

    // Cuentas
    Route::get('/cuentas', [AccountController::class, 'index'])->name('cuentas');
    Route::post('/cuentas', [AccountController::class, 'store'])->name('cuentas.store');
    Route::get('/cuentas/{account}', [AccountController::class, 'show'])->whereNumber('account')->name('cuentas.show');
    Route::put('/cuentas/{account}', [AccountController::class, 'update'])->whereNumber('account')->name('cuentas.update');
    Route::patch('/cuentas/{account}/archive', [AccountController::class, 'archive'])->whereNumber('account')->name('cuentas.archive');
    Route::post('/cuentas/{account}/conciliar', [AccountController::class, 'reconcile'])->whereNumber('account')->name('cuentas.conciliar');

    // Gastos e ingresos (y la edición de rendimientos y ajustes)
    Route::post('/movimientos', [TransactionController::class, 'store'])->name('movimientos.store');
    Route::put('/movimientos/{transaction}', [TransactionController::class, 'update'])->whereNumber('transaction')->name('movimientos.update');
    Route::delete('/movimientos/{transaction}', [TransactionController::class, 'destroy'])->whereNumber('transaction')->name('movimientos.destroy');
    Route::post('/movimientos/{id}/restaurar', [TransactionController::class, 'restore'])->whereNumber('id')->name('movimientos.restaurar');
    Route::get('/movimientos/{month?}', [TransactionController::class, 'index'])->name('movimientos');

    // Transferencias y pagos de tarjeta o crédito
    Route::post('/transferencias', [TransferController::class, 'store'])->name('transferencias.store');
    Route::put('/transferencias/{group}', [TransferController::class, 'update'])->name('transferencias.update');
    Route::delete('/transferencias/{group}', [TransferController::class, 'destroy'])->name('transferencias.destroy');
    Route::post('/transferencias/{group}/restaurar', [TransferController::class, 'restore'])->name('transferencias.restaurar');
});

// Categorías: se administran en Ajustes, con el permiso de Finanzas
Route::prefix('ajustes/categorias')->middleware(['auth', 'verified', 'can:finanzas'])->name('ajustes.categorias.')->group(function () {
    Route::post('/', [CategoryController::class, 'store'])->name('store');
    Route::put('/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('update');
    Route::patch('/{category}/archive', [CategoryController::class, 'archive'])->whereNumber('category')->name('archive');
});
