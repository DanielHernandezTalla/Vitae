<?php

namespace App\Services;

use App\Models\Notice;
use App\Models\PushSubscription;
use App\Models\User;
use App\Support\Dinero;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Services\Cuentas;
use Modules\Finanzas\Services\GastosFijos;
use Modules\Rutina\Entities\Habit;
use Modules\Rutina\Services\RoutineBoard;
use Modules\Tareas\Entities\Task;

/**
 * Notificaciones y centro de avisos (fase R5). Cada tipo se arma una vez al día, a su hora local:
 *   resumen (hora, 08:00 por defecto): pagos de tarjeta de hoy a 3 días, gastos fijos que tocan y pendientes de hoy;
 *   rutina (hora_rutina, 21:00): los pasos del día que faltan.
 * Cada aviso se guarda (campana de Hoy) y se manda como push a los celulares del usuario. Un tipo sin nada que decir
 * no manda nada. Trabaja con el usuario en sesión (BelongsToUser y su reloj): el comando lo pone para cada usuario.
 */
class Avisos
{
    public const DEFECTO = ['pagos' => true, 'fijos' => true, 'tareas' => true, 'rutina' => true, 'hora' => '08:00', 'hora_rutina' => '21:00'];

    /** Qué permiso necesita cada tipo. */
    public const PERMISOS = ['pagos' => 'finanzas', 'fijos' => 'finanzas', 'tareas' => 'tareas', 'rutina' => 'rutina'];

    /** Horas después de la suya en que todavía se manda (si el servidor se atrasó); después ya no. */
    private const VENTANA_HORAS = 3;

    public function __construct(private readonly UserClock $reloj) {}

    public function ajustes(User $usuario): array
    {
        return array_merge(self::DEFECTO, array_intersect_key((array) $usuario->notifications, self::DEFECTO));
    }

    /** Arma los avisos que ya tocan y aún no se mandaron hoy. Regresa los avisos nuevos (ya mandados como push). */
    public function generar(User $usuario, ?CarbonImmutable $ahora = null): Collection
    {
        $ahora ??= $this->reloj->now();
        $ajustes = $this->ajustes($usuario);
        $hoy = $ahora->startOfDay();
        $nuevos = collect();

        foreach (self::PERMISOS as $tipo => $permiso) {
            $hora = $tipo === 'rutina' ? $ajustes['hora_rutina'] : $ajustes['hora'];
            $desde = $hoy->setTimeFromTimeString($hora);
            if (! $ajustes[$tipo] || ! $usuario->can($permiso) || $ahora->lt($desde) || $ahora->gt($desde->addHours(self::VENTANA_HORAS))) {
                continue;
            }
            if (Notice::where('kind', $tipo)->where('day', $hoy->toDateString())->exists()) {
                continue;
            }
            $contenido = $this->{$tipo}($hoy);
            if ($contenido && ($aviso = $this->guardar($tipo, $hoy, ...$contenido))) {
                $nuevos->push($aviso);
            }
        }

        $nuevos->each(fn (Notice $a) => $this->enviar($usuario, $a));

        return $nuevos;
    }

    /** Guarda un aviso; si otro proceso ya guardó el de ese tipo y día, no hace nada. */
    public function guardar(string $tipo, CarbonImmutable $dia, string $titulo, string $texto, ?string $url = null): ?Notice
    {
        try {
            return Notice::create(['kind' => $tipo, 'day' => $dia->toDateString(), 'title' => $titulo, 'body' => mb_substr($texto, 0, 400), 'url' => $url]);
        } catch (QueryException) {
            return null;
        }
    }

    /** Manda el aviso a los celulares del usuario. Sin llaves VAPID no manda nada. Regresa a cuántos llegó. */
    public function enviar(User $usuario, Notice $aviso): int
    {
        $llaves = config('push');
        $celulares = PushSubscription::deUsuario($usuario)->get();
        if (! $llaves['publica'] || ! $llaves['privada'] || $celulares->isEmpty()) {
            return 0;
        }

        $push = new WebPush(['VAPID' => ['subject' => $llaves['contacto'], 'publicKey' => $llaves['publica'], 'privateKey' => $llaves['privada']]], ['TTL' => 6 * 3600]);
        $mensaje = json_encode(['titulo' => $aviso->title, 'texto' => $aviso->body, 'url' => $aviso->url ?: '/', 'tipo' => $aviso->kind], JSON_UNESCAPED_UNICODE);
        foreach ($celulares as $c) {
            $push->queueNotification(Subscription::create(['endpoint' => $c->endpoint, 'publicKey' => $c->p256dh, 'authToken' => $c->auth, 'contentEncoding' => 'aes128gcm']), $mensaje);
        }

        $llegaron = 0;
        foreach ($push->flush() as $reporte) {
            $celular = $celulares->firstWhere('endpoint', $reporte->getEndpoint());
            if ($reporte->isSuccess()) {
                $llegaron++;
                $celular?->forceFill(['last_used_at' => now()])->save();
            } elseif ($reporte->isSubscriptionExpired()) {
                // El celular quitó el permiso o se desinstaló la app: ya no sirve
                $celular?->delete();
            } else {
                Log::warning('Push no enviado: '.$reporte->getReason());
            }
        }

        return $llegaron;
    }

    // ---------- Lo que dice cada tipo: [título, texto, url] o null si no hay nada ----------

    private function pagos(CarbonImmutable $hoy): ?array
    {
        $cuentas = app(Cuentas::class);
        $pagos = $cuentas->activas()->where('kind', 'credit_card')
            ->map(fn (Account $c) => ['nombre' => $c->name] + $cuentas->tarjeta($c))
            ->filter(fn ($p) => $p['pago'] && $p['deuda'] > 0 && $p['diasParaPago'] >= 0 && $p['diasParaPago'] <= 3)
            ->sortBy('diasParaPago')->values();
        if ($pagos->isEmpty()) {
            return null;
        }
        $partes = $pagos->map(fn ($p) => $p['nombre'].' '.$this->cuando($p['diasParaPago'], $hoy).' ('.Dinero::formato($p['deuda']).')')->all();

        return [$pagos->count() === 1 ? 'Pago de tarjeta' : 'Pagos de tarjeta', 'Paga '.$this->lista($partes).'.', '/finanzas/cuentas'];
    }

    private function fijos(CarbonImmutable $hoy): ?array
    {
        $toca = collect(app(GastosFijos::class)->mes()['items'])->where('estado', 'toca')->values();
        if ($toca->isEmpty()) {
            return null;
        }
        $partes = $toca->map(fn ($f) => $f['nombre'].' ('.Dinero::formato($f['monto']).($f['atrasado'] ? ', atrasado' : ', '.mb_strtolower($f['cuando'])).')')->all();

        return ['Gastos fijos', 'Toca pagar '.$this->lista($partes).'. Confírmalo cuando lo pagues.', '/finanzas/fijos'];
    }

    private function tareas(CarbonImmutable $hoy): ?array
    {
        $pendientes = Task::whereNull('completed_at')->whereNotNull('due_date')->where('due_date', '<=', $hoy->toDateString())
            ->orderByDesc('priority')->orderBy('due_date')->orderBy('position')->get();
        if ($pendientes->isEmpty()) {
            return null;
        }
        $atrasados = $pendientes->filter(fn (Task $t) => $t->due_date->toDateString() < $hoy->toDateString())->count();
        $nombres = $pendientes->take(3)->pluck('title')->all();
        if ($pendientes->count() > 3) {
            $nombres[] = ($pendientes->count() - 3).' más';
        }
        $titulo = $pendientes->count() === 1 ? 'Un pendiente para hoy' : $pendientes->count().' pendientes para hoy';

        return [$titulo, $this->lista($nombres).'.'.($atrasados ? ' '.($atrasados === 1 ? '1 viene atrasado.' : "$atrasados vienen atrasados.") : ''), '/tareas'];
    }

    private function rutina(CarbonImmutable $hoy): ?array
    {
        $tablero = app(RoutineBoard::class);
        $pasos = $tablero->pasos()->filter(fn (Habit $h) => ! $h->isWeekly() && $h->appliesOn($hoy->dayOfWeekIso));
        $marcas = $tablero->marcas($hoy, $hoy, $pasos);
        $faltan = $pasos->reject(fn (Habit $h) => $tablero->hecho($h, $hoy, $marcas))->values();
        if ($faltan->isEmpty()) {
            return null;
        }
        $nombres = $faltan->take(3)->pluck('name')->all();
        if ($faltan->count() > 3) {
            $nombres[] = ($faltan->count() - 3).' más';
        }

        return ['Tu rutina de hoy', ($faltan->count() === 1 ? 'Te falta 1 paso: ' : 'Te faltan '.$faltan->count().' pasos: ').$this->lista($nombres).'.', '/rutina'];
    }

    private function cuando(int $dias, CarbonImmutable $hoy): string
    {
        return match ($dias) {
            0 => 'hoy',
            1 => 'mañana',
            default => 'el '.$hoy->addDays($dias)->locale('es')->dayName,
        };
    }

    /** "a", "a y b", "a, b y c" */
    private function lista(array $partes): string
    {
        $ultima = array_pop($partes);

        return $partes ? implode(', ', $partes).' y '.$ultima : (string) $ultima;
    }
}
