<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Finanzas\Services\Cuentas;

/** Datos de la hoja de captura rápida (cuentas y categorías). Se piden al abrirla, desde cualquier pantalla. */
class CapturaController extends Controller
{
    public function __invoke(Cuentas $cuentas)
    {
        return response()->json($cuentas->catalogo());
    }
}
