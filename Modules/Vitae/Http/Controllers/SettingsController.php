<?php

namespace Modules\Vitae\Http\Controllers;

use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Controllers\Controller;
use App\Models\Passkey;
use App\Models\PushSubscription;
use App\Services\Avisos;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Finanzas\Entities\Category;

/** Ajustes: zona horaria, apariencia y frase del día; y, con el permiso de Finanzas, las categorías. */
class SettingsController extends Controller
{
    /** Zonas de México primero (las que más se usan); el resto, en la lista completa. */
    public const ZONAS_MEXICO = [
        'America/Hermosillo' => 'Sonora (Hermosillo)',
        'America/Tijuana' => 'Baja California (Tijuana)',
        'America/Mazatlan' => 'Pacífico (Mazatlán, La Paz)',
        'America/Mexico_City' => 'Centro (Ciudad de México)',
        'America/Monterrey' => 'Noreste (Monterrey)',
        'America/Cancun' => 'Quintana Roo (Cancún)',
    ];

    public function index(Request $request): View
    {
        $usuario = $request->user();
        $categorias = $usuario->can('finanzas')
            ? Category::orderBy('position')->orderBy('name')->get()->groupBy('type')
            : null;

        return view('vitae::ajustes', [
            'usuario' => $usuario,
            'zonas' => self::ZONAS_MEXICO,
            'categorias' => $categorias,
            'avisos' => [
                'publica' => config('push.publica'),
                'celulares' => PushSubscription::count(),
                'ajustes' => app(Avisos::class)->ajustes($usuario),
                'tipos' => collect(Avisos::PERMISOS)->filter(fn ($permiso) => $usuario->can($permiso))->keys()->all(),
            ],
            'llaves' => Passkey::latest()->get()->map(fn ($l) => PasskeyController::json($l))->all(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $datos = $request->validate([
            'timezone' => ['required', Rule::in(DateTimeZone::listIdentifiers())],
            'theme' => ['required', Rule::in(['auto', 'light', 'dark'])],
            'daily_tip' => ['nullable', 'string', 'max:255'],
        ], [], ['timezone' => 'zona horaria', 'theme' => 'apariencia', 'daily_tip' => 'frase del día']);

        $datos['daily_tip'] = filled($datos['daily_tip'] ?? null) ? trim($datos['daily_tip']) : null;
        $request->user()->forceFill($datos)->save();

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Ajustes guardados.'])
            : redirect()->route('ajustes.index')->with('success', 'Ajustes guardados.');
    }
}
