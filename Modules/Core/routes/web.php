<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Controllers\CategoryTypePermisosController;
use Modules\Core\Http\Controllers\HomeController;
use Modules\Core\Http\Controllers\ModulosController;
use Modules\Core\Http\Controllers\PerfilController;
use Modules\Core\Http\Controllers\PermisosController;
use Modules\Core\Http\Controllers\RolesController;
use Modules\Core\Http\Controllers\RolesYPermisosController;
use Modules\Core\Http\Controllers\SistemasController;
use Modules\Core\Http\Controllers\TipoUsuariosController;
use Modules\Core\Http\Controllers\TypePermisosController;
use Modules\Core\Http\Controllers\UserController;

Route::get('/', [HomeController::class, 'index'])->name('home.home');
Route::get('/home/search-screens', [HomeController::class, 'searchScreens'])->name('home.searchScreens');
Route::get('/home/shortcuts', [HomeController::class, 'shortcuts'])->name('home.shortcuts');
// Favoritos del usuario en sesión (estrella en el menú lateral y en el home); sin permiso propio, como shortcuts
Route::get('/home/favoritos', [HomeController::class, 'favoritos'])->name('home.favoritos');
Route::post('/home/favoritos/importar', [HomeController::class, 'importarFavoritos'])->name('home.favoritos.importar');
Route::post('/home/favoritos/{pantalla}', [HomeController::class, 'alternarFavorito'])->whereNumber('pantalla')->name('home.favoritos.alternar');
Route::get('/core', [HomeController::class, 'core'])->name('home.index');
Route::get('/herramientas', [HomeController::class, 'herramientas'])->middleware('verified')->name('herramientas.index');

// MI PERFIL (usuario en sesión)
Route::prefix('perfil')->middleware('verified')->name('perfil.')->group(function () {
    Route::get('/', [PerfilController::class, 'index'])->name('index');
    Route::post('foto', [PerfilController::class, 'foto'])->name('foto');
    Route::delete('foto', [PerfilController::class, 'eliminarFoto'])->name('eliminarFoto');
    Route::put('password', [PerfilController::class, 'password'])->name('password');
    Route::put('extension', [PerfilController::class, 'extension'])->name('extension');
});

// ROLES Y PERMISOS
Route::prefix('core')->middleware('verified')->name('datos.')->group(function () {

    Route::get('search-users', [HomeController::class, 'searchUsers'])->name('searchUsers');

    Route::get('user-permissions-tree/{id}', [HomeController::class, 'userPermissionsTree'])->name('userPermissionsTree');

    // Buscar empleados (Vacaciones) para el alta: antes del resource, si no lo toma como users/{user}
    Route::get('users/buscar-empleado', [UserController::class, 'buscarEmpleado'])->name('users.buscarEmpleado');
    Route::resource('users', UserController::class);
    Route::put('users/password/{id}', [UserController::class, 'changePassword'])->name('users.password');
    Route::put('users/reactivar/{id}', [UserController::class, 'reactivar'])->name('users.reactivar');
    Route::post('users/afiliaciones/{id}', [UserController::class, 'afiliaciones'])->name('users.afiliaciones');
    Route::delete('users/afiliaciones/{id}', [UserController::class, 'destroyAfiliaciones'])->name('users.destroyAfiliaciones');

    Route::resource('roles', RolesController::class)->except(['create', 'edit']);
    Route::delete('roles/permisos/{id}', [RolesController::class, 'destroyPermissions'])->name('destroyPermissions');
    Route::delete('roles/afiliacion/{role_id}/{system_id}', [RolesController::class, 'destroyAfiliacion'])->name('destroyAfiliacion');

    Route::resource('sistemas', SistemasController::class)->except(['create', 'show', 'edit']);

    Route::resource('modulos', ModulosController::class)->except(['create', 'show', 'edit']);
    Route::resource('categorytypepermissions', CategoryTypePermisosController::class)->except(['create', 'show', 'edit']); //Categorias
    Route::resource('typepermissions', TypePermisosController::class)->except(['create', 'show', 'edit']); //Pantallas
    Route::resource('permissions', PermisosController::class)->except(['create', 'show', 'edit']); //Eventos
    Route::get('rolesypermisos/navegar', [RolesYPermisosController::class, 'navegar'])->name('rolesypermisos.navegar');
    Route::resource('rolesypermisos', RolesYPermisosController::class)->except(['create', 'show', 'edit']);
    Route::resource('typeusers', TipoUsuariosController::class)->except(['create', 'show', 'edit']);
});
