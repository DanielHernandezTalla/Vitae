<?php

namespace Modules\Vitae\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\PushSubscription;
use App\Services\Avisos;
use App\Services\UserClock;
use Illuminate\Http\Request;

/**
 * Centro de avisos (campana de Hoy) y notificaciones push: activar o quitar este celular, qué tipos manda y a qué
 * hora, y mandar una de prueba.
 */
class AvisoController extends Controller
{
    public function __construct(private readonly Avisos $avisos) {}

    /** Los avisos de los últimos 30 días. Abrir la pantalla los marca como leídos. */
    public function index()
    {
        $hoy = app(UserClock::class)->today();
        $avisos = Notice::where('day', '>=', $hoy->subDays(30)->toDateString())->orderByDesc('day')->orderByDesc('id')->get();
        $nuevos = $avisos->whereNull('read_at')->pluck('id')->all();
        Notice::whereNull('read_at')->update(['read_at' => now()]);

        $grupos = $avisos->groupBy(fn (Notice $a) => match (true) {
            $a->day->isSameDay($hoy) => 'Hoy',
            $a->day->isSameDay($hoy->subDay()) => 'Ayer',
            default => 'Antes',
        });

        return view('vitae::avisos', ['grupos' => $grupos, 'nuevos' => $nuevos]);
    }

    /** Guarda (o renueva) este celular para mandarle push. */
    public function suscribir(Request $request)
    {
        $datos = $request->validate([
            'endpoint' => ['required', 'url', 'starts_with:https://', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100'],
        ]);
        $hash = hash('sha256', $datos['endpoint']);

        // Si el mismo navegador estaba ligado a otra cuenta, pasa a esta
        PushSubscription::withoutGlobalScopes()->where('endpoint_hash', $hash)->where('user_id', '!=', $request->user()->id)->delete();
        PushSubscription::updateOrCreate(['endpoint_hash' => $hash], [
            'endpoint' => $datos['endpoint'],
            'p256dh' => $datos['keys']['p256dh'],
            'auth' => $datos['keys']['auth'],
            'device' => mb_substr((string) $request->userAgent(), 0, 120),
        ]);

        return response()->json(['mensaje' => 'Listo: este celular recibirá tus avisos.', 'celulares' => PushSubscription::count()]);
    }

    public function desuscribir(Request $request)
    {
        $endpoint = $request->validate(['endpoint' => ['required', 'string', 'max:2000']])['endpoint'];
        PushSubscription::where('endpoint_hash', hash('sha256', $endpoint))->delete();

        return response()->json(['mensaje' => 'Este celular ya no recibirá avisos.', 'celulares' => PushSubscription::count()]);
    }

    public function ajustes(Request $request)
    {
        $datos = $request->validate([
            'pagos' => ['boolean'], 'fijos' => ['boolean'], 'tareas' => ['boolean'], 'rutina' => ['boolean'],
            'hora' => ['required', 'date_format:H:i'],
            'hora_rutina' => ['required', 'date_format:H:i'],
        ], [], ['hora' => 'hora del resumen', 'hora_rutina' => 'hora de la rutina']);
        foreach (array_keys(Avisos::PERMISOS) as $tipo) {
            $datos[$tipo] = $request->boolean($tipo);
        }
        $request->user()->forceFill(['notifications' => $datos])->save();

        return $request->wantsJson()
            ? response()->json(['mensaje' => 'Avisos guardados.'])
            : redirect()->route('ajustes.index')->with('success', 'Avisos guardados.');
    }

    /** Manda una notificación de prueba a los celulares del usuario (no se guarda en la campana). */
    public function probar(Request $request)
    {
        $prueba = new Notice(['kind' => 'prueba', 'title' => 'Vitae', 'body' => '¡Así te llegarán tus avisos!', 'url' => '/']);
        $llegaron = $this->avisos->enviar($request->user(), $prueba);

        return response()->json(['mensaje' => $llegaron ? 'Te mandé una notificación de prueba.' : 'No pude mandarla: activa los avisos en este celular primero.'], $llegaron ? 200 : 422);
    }
}
