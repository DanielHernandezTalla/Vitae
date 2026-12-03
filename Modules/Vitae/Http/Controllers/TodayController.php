<?php

namespace Modules\Vitae\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserClock;
use App\Support\NavegacionVitae;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

/**
 * Hoy: "¿qué tengo hoy y cómo voy?". Fase 0: encabezado (saludo y fecha en la hora local del usuario)
 * y un bloque por cada módulo permitido. Los bloques se llenan en la Fase 5.
 */
class TodayController extends Controller
{
    public function index(UserClock $reloj): View
    {
        $ahora = $reloj->now();

        $saludo = match (true) {
            $ahora->hour < 12 => 'Buenos días',
            $ahora->hour < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };

        return view('vitae::hoy', [
            'saludo' => $saludo,
            // Encabezado: sol de las 5:00 a las 19:00 (Mañana y Durante el día), luna el resto
            'momento' => $ahora->hour >= 5 && $ahora->hour < 19 ? 'manana' : 'noche',
            'nombre' => strtok((string) auth()->user()->name, ' '),
            // "Miércoles 2 de diciembre": solo la primera letra en mayúscula
            'fecha' => Str::ucfirst($ahora->locale('es')->translatedFormat('l j \d\e F')),
            'secciones' => NavegacionVitae::secciones(auth()->user()),
        ]);
    }
}
