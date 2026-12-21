<?php

namespace Modules\Vitae\Services;

use App\Models\User;
use App\Services\UserClock;
use Illuminate\Support\Str;
use Modules\Diario\Services\Journal;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\TermDeposit;
use Modules\Finanzas\Services\Cuentas;
use Modules\Finanzas\Services\GastosFijos;
use Modules\Finanzas\Services\MoneySummary;
use Modules\Finanzas\Services\NetWorth;
use Modules\Finanzas\Services\TermDeposits;
use Modules\Rutina\Entities\Habit;
use Modules\Rutina\Services\RoutineBoard;
use Modules\Semana\Entities\ScheduleEntry;
use Modules\Semana\Entities\ScheduleTag;
use Modules\Semana\Services\WeekPlanner;
use Modules\Tareas\Entities\Task;
use Modules\Tareas\Services\TaskBoard;

/**
 * Hoy: "¿qué tengo hoy y cómo voy?", todo en la fecha y hora local del usuario. Un bloque por módulo permitido
 * (null si no tiene el permiso): ánimo, rutina del momento, lo que sigue en Mi semana, pendientes y finanzas.
 * La misma forma sirve a la vista (@js) y a GET / con JSON (para refrescar al volver a la app).
 */
class Hoy
{
    /** Pendientes que caben en Hoy; el resto en "Ver todos". */
    public const MAX_TAREAS = 7;

    /** Actividades de Mi semana que se ven en "Lo que sigue". */
    public const MAX_AGENDA = 4;

    public function __construct(private readonly UserClock $reloj) {}

    public function datos(User $usuario): array
    {
        $ahora = $this->reloj->now();

        return [
            'fecha' => $ahora->toDateString(),
            'hora' => $ahora->format('H:i'),
            'saludo' => match (true) {
                $ahora->hour < 12 => 'Buenos días',
                $ahora->hour < 19 => 'Buenas tardes',
                default => 'Buenas noches',
            },
            // Encabezado: sol de las 5:00 a las 19:00 (Mañana y Durante el día), luna el resto
            'momento' => $ahora->hour >= 5 && $ahora->hour < 19 ? 'manana' : 'noche',
            'nombre' => strtok((string) $usuario->name, ' '),
            // "Miércoles 2 de diciembre": solo la primera letra en mayúscula
            'fechaTexto' => Str::ucfirst($ahora->locale('es')->translatedFormat('l j \d\e F')),
            'animo' => $usuario->can('diario') ? $this->animo() : null,
            'rutina' => $usuario->can('rutina') ? $this->rutina() : null,
            'agenda' => $usuario->can('semana') ? $this->agenda() : null,
            'tareas' => $usuario->can('tareas') ? $this->tareas() : null,
            'finanzas' => $usuario->can('finanzas') ? $this->finanzas() : null,
        ];
    }

    /** Ánimo de hoy (1–5 o null). */
    public function animo(): array
    {
        return ['mood' => app(Journal::class)->entrada($this->reloj->today())?->mood];
    }

    /** El bloque de la rutina que toca según la hora, con los pasos que aplican hoy y lo hecho. */
    public function rutina(): array
    {
        $tablero = app(RoutineBoard::class);
        $hoy = $this->reloj->today();
        $bloque = $tablero->bloqueDelMomento();
        $todos = $tablero->pasos();
        $marcas = $tablero->marcas($hoy, $hoy, $todos);

        $pasos = $todos->filter(fn (Habit $h) => $h->block === $bloque && $h->appliesOn($hoy->dayOfWeekIso))
            ->map(fn (Habit $h) => [
                'id' => $h->id,
                'name' => $h->name,
                'note' => $h->note,
                'hecho' => $tablero->hecho($h, $hoy, $marcas),
            ])->values()->all();

        return [
            'bloque' => $bloque,
            'nombre' => Habit::BLOQUES[$bloque],
            'pasos' => $pasos,
            // Avance de todo el día (los tres bloques), como en la rutina
            'avanceDia' => $tablero->avance($hoy, $todos, $marcas),
            'hayPasos' => $todos->isNotEmpty(),
        ];
    }

    /**
     * Lo que sigue hoy en Mi semana: lo que aún no termina (o no tiene hora), lo que está pasando ahora marcado.
     * Lo hecho u omitido ya no se muestra.
     */
    public function agenda(): array
    {
        $planeador = app(WeekPlanner::class);
        $hoy = $this->reloj->today();
        $hora = $this->reloj->now()->format('H:i');
        $planeador->ensureWeek($this->reloj->mondayOf($hoy));

        $colores = ScheduleTag::pluck('color', 'id');
        $deHoy = $planeador->ordenar(ScheduleEntry::whereDate('date', $hoy->toDateString())->get())
            ->map(fn (ScheduleEntry $e) => $planeador->entradaJson($e));

        $siguen = $deHoy->filter(function (array $e) use ($hora) {
            if ($e['status'] !== 'planned') {
                return false;
            }
            $fin = $e['end_time'] ?? $e['start_time'];

            return $fin === null || $fin > $hora;
        })->map(fn (array $e) => $e + [
            'color' => $e['tag_id'] ? ($colores[$e['tag_id']] ?? null) : null,
            'ahora' => $e['start_time'] !== null && $e['start_time'] <= $hora && ($e['end_time'] === null || $e['end_time'] > $hora),
        ])->values();

        return [
            'entradas' => $siguen->take(self::MAX_AGENDA)->all(),
            'mas' => max(0, $siguen->count() - self::MAX_AGENDA),
            'deHoy' => $deHoy->count(),
        ];
    }

    /** Atrasados, los de hoy y los sin fecha (en ese orden), máximo 7. */
    public function tareas(): array
    {
        $tablero = app(TaskBoard::class);
        $orden = ['atrasadas' => 0, 'hoy' => 1, 'sin_fecha' => 2];

        $lista = $tablero->ordenar(Task::whereNull('completed_at')->get())
            ->map(fn (Task $t) => $tablero->json($t))
            ->filter(fn (array $t) => isset($orden[$t['grupo']]))
            ->sortBy(fn (array $t, int $i) => [$orden[$t['grupo']], $i])
            ->values();

        return [
            'lista' => $lista->take(self::MAX_TAREAS)->all(),
            'total' => $lista->count(),
            'pendientes' => Task::whereNull('completed_at')->count(),
        ];
    }

    /** Gastado hoy, patrimonio neto, inversiones por liquidar o por cobrar, pagos de tarjeta de los próximos 10 días y gastos fijos que tocan. */
    public function finanzas(): array
    {
        $cuentas = app(Cuentas::class);
        $plazos = app(TermDeposits::class);
        $hoy = $this->reloj->today();
        $plazos->refrescarEstados();
        $activas = $cuentas->activas();

        $inversiones = TermDeposit::with('account')->whereIn('status', ['active', 'matured'])->orderBy('matures_on')->get()
            ->map(fn ($i) => $plazos->json($i, $hoy));

        $pagos = $activas->where('kind', 'credit_card')
            ->map(fn (Account $c) => ['id' => $c->id, 'nombre' => $c->name] + $cuentas->tarjeta($c))
            ->filter(fn ($p) => $p['pago'] && $p['deuda'] > 0 && $p['diasParaPago'] <= 10)
            ->sortBy('pago')->values()
            ->map(fn ($p) => ['id' => $p['id'], 'nombre' => $p['nombre'], 'deuda' => $p['deuda'], 'pago' => $p['pago'], 'dias' => $p['diasParaPago']])
            ->all();

        return [
            'hayCuentas' => $activas->isNotEmpty(),
            'gastadoHoy' => app(MoneySummary::class)->gastadoEl($hoy),
            'neto' => app(NetWorth::class)->calcular()['neto'],
            'porLiquidar' => $inversiones->where('estado', 'matured')
                ->map(fn ($i) => ['id' => $i['id'], 'nombre' => $i['nombre'], 'capital' => $i['capital']])->values()->all(),
            'porCobrar' => $inversiones->filter(fn ($i) => $i['mensual']['porCobrar'] ?? false)
                ->map(fn ($i) => ['id' => $i['id'], 'nombre' => $i['nombre'], 'capital' => $i['capital']])->values()->all(),
            'pagos' => $pagos,
            // Gastos fijos atrasados, de hoy o de mañana (se confirman en Finanzas › Gastos fijos)
            'fijos' => collect(app(GastosFijos::class)->mes()['items'])->where('estado', 'toca')
                ->map(fn ($f) => ['id' => $f['id'], 'nombre' => $f['nombre'], 'monto' => $f['monto'], 'cuando' => $f['cuando'], 'atrasado' => $f['atrasado']])
                ->values()->all(),
        ];
    }
}
