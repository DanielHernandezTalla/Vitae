<?php

use Illuminate\Support\Facades\Route;
use Modules\Finanzas\Http\Controllers\AccountController;
use Modules\Finanzas\Http\Controllers\AccountPocketController;
use Modules\Finanzas\Http\Controllers\AccountRateController;
use Modules\Finanzas\Http\Controllers\CapturaController;
use Modules\Finanzas\Http\Controllers\CategoryController;
use Modules\Finanzas\Http\Controllers\FijoController;
use Modules\Finanzas\Http\Controllers\IngresoController;
use Modules\Finanzas\Http\Controllers\NetWorthController;
use Modules\Finanzas\Http\Controllers\PortfolioController;
use Modules\Finanzas\Http\Controllers\PresupuestoController;
use Modules\Finanzas\Http\Controllers\TermDepositController;
use Modules\Finanzas\Http\Controllers\TransactionController;
use Modules\Finanzas\Http\Controllers\TransferController;

// Finanzas · protegido con el permiso "finanzas". Los datos de cada usuario son privados (BelongsToUser + DuenoPolicy).
Route::prefix('finanzas')->middleware(['auth', 'verified', 'can:finanzas'])->name('finanzas.')->group(function () {
    Route::get('/', [NetWorthController::class, 'index'])->name('index');
    Route::get('/captura', CapturaController::class)->name('captura');

    // Cuentas
    Route::get('/cuentas', [AccountController::class, 'index'])->name('cuentas');
    Route::post('/cuentas', [AccountController::class, 'store'])->name('cuentas.store');
    Route::put('/cuentas/orden', [AccountController::class, 'order'])->name('cuentas.orden');
    Route::patch('/cuentas/{account}/visible', [AccountController::class, 'visibility'])->whereNumber('account')->name('cuentas.visible');
    Route::get('/cuentas/{account}', [AccountController::class, 'show'])->whereNumber('account')->name('cuentas.show');
    Route::put('/cuentas/{account}', [AccountController::class, 'update'])->whereNumber('account')->name('cuentas.update');
    Route::patch('/cuentas/{account}/archive', [AccountController::class, 'archive'])->whereNumber('account')->name('cuentas.archive');
    Route::get('/cuentas/{account}/simular', [AccountController::class, 'simular'])->whereNumber('account')->name('cuentas.simular');
    Route::post('/cuentas/{account}/conciliar', [AccountController::class, 'reconcile'])->whereNumber('account')->name('cuentas.conciliar');

    // Apartados (dinero separado dentro de una cuenta; el saldo no cambia)
    Route::post('/cuentas/{account}/apartados', [AccountPocketController::class, 'store'])->whereNumber('account')->name('apartados.store');
    Route::put('/apartados/{pocket}', [AccountPocketController::class, 'update'])->whereNumber('pocket')->name('apartados.update');
    Route::post('/apartados/{pocket}/mover', [AccountPocketController::class, 'move'])->whereNumber('pocket')->name('apartados.mover');
    Route::delete('/apartados/{pocket}', [AccountPocketController::class, 'destroy'])->whereNumber('pocket')->name('apartados.destroy');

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

    // Presupuesto por categoría (semana, quincena o mes) y su historial
    Route::get('/presupuesto', [PresupuestoController::class, 'index'])->name('presupuesto');
    Route::get('/presupuesto/historial', [PresupuestoController::class, 'historial'])->name('presupuesto.historial');
    Route::put('/presupuesto/{category}', [PresupuestoController::class, 'update'])->whereNumber('category')->name('presupuesto.update');
    Route::delete('/presupuesto/{category}', [PresupuestoController::class, 'destroy'])->whereNumber('category')->name('presupuesto.destroy');

    // Ingresos: fuentes, su reparto (porcentaje o cantidad hacia cuentas o apartados) y aprobarlo
    Route::get('/ingresos', [IngresoController::class, 'index'])->name('ingresos');
    Route::post('/ingresos', [IngresoController::class, 'store'])->name('ingresos.store');
    Route::get('/ingresos/{source}', [IngresoController::class, 'show'])->whereNumber('source')->name('ingresos.show');
    Route::put('/ingresos/{source}', [IngresoController::class, 'update'])->whereNumber('source')->name('ingresos.update');
    Route::delete('/ingresos/{source}', [IngresoController::class, 'destroy'])->whereNumber('source')->name('ingresos.destroy');
    Route::post('/ingresos/{source}/reglas', [IngresoController::class, 'storeRule'])->whereNumber('source')->name('ingresos.reglas.store');
    Route::put('/ingresos/reglas/{rule}', [IngresoController::class, 'updateRule'])->whereNumber('rule')->name('ingresos.reglas.update');
    Route::delete('/ingresos/reglas/{rule}', [IngresoController::class, 'destroyRule'])->whereNumber('rule')->name('ingresos.reglas.destroy');
    Route::post('/ingresos/repartos/{split}/aprobar', [IngresoController::class, 'approve'])->whereNumber('split')->name('ingresos.aprobar');

    // Gastos fijos: el mes en curso, confirmar o deshacer el pago
    Route::get('/fijos', [FijoController::class, 'index'])->name('fijos');
    Route::post('/fijos', [FijoController::class, 'store'])->name('fijos.store');
    Route::put('/fijos/{fixed}', [FijoController::class, 'update'])->whereNumber('fixed')->name('fijos.update');
    Route::delete('/fijos/{fixed}', [FijoController::class, 'destroy'])->whereNumber('fixed')->name('fijos.destroy');
    Route::post('/fijos/{fixed}/pagar', [FijoController::class, 'pagar'])->whereNumber('fixed')->name('fijos.pagar');
    Route::post('/fijos/{fixed}/deshacer', [FijoController::class, 'deshacer'])->whereNumber('fixed')->name('fijos.deshacer');

    // Tasas de las cuentas a la vista
    Route::post('/cuentas/{account}/tasas', [AccountRateController::class, 'store'])->whereNumber('account')->name('cuentas.tasas');
    Route::delete('/cuentas/{account}/tasas/{rate}', [AccountRateController::class, 'destroy'])->whereNumber(['account', 'rate'])->name('cuentas.tasas.destroy');

    // Inversiones a plazo
    Route::get('/plazos', [TermDepositController::class, 'index'])->name('plazos');
    Route::post('/plazos', [TermDepositController::class, 'store'])->name('plazos.store');
    Route::get('/plazos/{deposit}', [TermDepositController::class, 'show'])->whereNumber('deposit')->name('plazos.show');
    Route::post('/plazos/{deposit}/liquidar', [TermDepositController::class, 'settle'])->whereNumber('deposit')->name('plazos.liquidar');
    Route::post('/plazos/{deposit}/cobrar', [TermDepositController::class, 'collect'])->whereNumber('deposit')->name('plazos.cobrar');
    Route::delete('/plazos/{deposit}', [TermDepositController::class, 'destroy'])->whereNumber('deposit')->name('plazos.destroy');

    // Acciones y ETFs
    Route::get('/acciones', [PortfolioController::class, 'index'])->name('acciones');
    Route::get('/acciones/{security}', [PortfolioController::class, 'show'])->whereNumber('security')->name('acciones.show');
    Route::post('/instrumentos', [PortfolioController::class, 'storeSecurity'])->name('instrumentos.store');
    Route::post('/operaciones', [PortfolioController::class, 'storeTrade'])->name('operaciones.store');
    Route::put('/operaciones/{trade}', [PortfolioController::class, 'updateTrade'])->whereNumber('trade')->name('operaciones.update');
    Route::delete('/operaciones/{trade}', [PortfolioController::class, 'destroyTrade'])->whereNumber('trade')->name('operaciones.destroy');
    Route::post('/dividendos', [PortfolioController::class, 'storeDividend'])->name('dividendos.store');
    Route::get('/precios', [PortfolioController::class, 'prices'])->name('precios');
    Route::post('/precios', [PortfolioController::class, 'storePrices'])->name('precios.store');
});

// Categorías: se administran en Ajustes, con el permiso de Finanzas
Route::prefix('ajustes/categorias')->middleware(['auth', 'verified', 'can:finanzas'])->name('ajustes.categorias.')->group(function () {
    Route::post('/', [CategoryController::class, 'store'])->name('store');
    Route::put('/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('update');
    Route::patch('/{category}/archive', [CategoryController::class, 'archive'])->whereNumber('category')->name('archive');
});
