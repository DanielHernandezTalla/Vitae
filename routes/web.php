<?php


use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Auth::routes();
Auth::routes(['verify' => true, 'register' => false]);

// Archivos del disco public (fotos de perfil) cuando no existe el enlace public/storage: en Hostinger cada
// despliegue vuelve a clonar el proyecto y el enlace se pierde. Con el enlace, el servidor web los sirve directo.
Route::get('storage/{ruta}', function (string $ruta) {
    $disco = Illuminate\Support\Facades\Storage::disk('public');
    abort_unless($disco->exists($ruta), 404);

    return $disco->response($ruta, null, ['Cache-Control' => 'public, max-age=2592000']);
})->where('ruta', '.*')->name('storage.publico');

Route::fallback(function () {
    return view('errors.404');
});
