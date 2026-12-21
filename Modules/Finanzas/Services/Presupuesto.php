<?php

namespace Modules\Finanzas\Services;

use App\Services\UserClock;
use App\Support\Dinero;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\CategoryBudget;
use Modules\Finanzas\Entities\Transaction;

/**
 * Presupuesto por categoría de gasto (docs/spec.md, "Rediseño móvil", fase R4).
 *
 * Cada categoría tiene su periodo: semana (lunes a domingo), quincena (1 al 15 y 16 a fin de mes) o mes, y se reinicia
 * sola. Un cambio de monto o de periodo vale desde el inicio del periodo de hoy (fila nueva en category_budgets), así el
 * historial compara cada periodo con el presupuesto que tenía. Lo gastado son los movimientos de tipo gasto de la
 * categoría dentro del periodo (sin transferencias). Avisa al 85 % y al pasarse.
 */
class Presupuesto
{
    public const UMBRAL = 85;

    /** [nombre, plural, "esta semana", "por semana", título del grupo] */
    public const TEXTOS = [
        'week' => ['Semanal', 'semanas', 'esta semana', 'por semana', 'Esta semana'],
        'fortnight' => ['Quincenal', 'quincenas', 'esta quincena', 'por quincena', 'Esta quincena'],
        'month' => ['Mensual', 'meses', 'este mes', 'al mes', 'Este mes'],
    ];

    public function __construct(private readonly UserClock $reloj) {}

    /** Primer día del periodo que contiene $dia. */
    public static function inicio(string $periodo, CarbonImmutable $dia): CarbonImmutable
    {
        $dia = $dia->startOfDay();

        return match ($periodo) {
            'week' => $dia->startOfWeek(CarbonInterface::MONDAY),
            'fortnight' => $dia->day <= 15 ? $dia->startOfMonth() : $dia->setDate($dia->year, $dia->month, 16),
            default => $dia->startOfMonth(),
        };
    }

    /** Último día del periodo que empieza en $inicio. */
    public static function fin(string $periodo, CarbonImmutable $inicio): CarbonImmutable
    {
        return match ($periodo) {
            'week' => $inicio->addDays(6),
            'fortnight' => $inicio->day <= 15 ? $inicio->setDate($inicio->year, $inicio->month, 15) : $inicio->endOfMonth()->startOfDay(),
            default => $inicio->endOfMonth()->startOfDay(),
        };
    }

    /**
     * Los periodos con presupuesto de una categoría hasta $hasta, a partir de sus filas (ordenadas por starts_on).
     * Cada fila vale hasta el día antes de la siguiente; un periodo que la siguiente corta queda más corto.
     *
     * @return list<array{inicio: CarbonImmutable, fin: CarbonImmutable, periodo: string, centavos: int}>
     */
    public function periodos(Collection $filas, CarbonImmutable $hasta): array
    {
        $filas = $filas->values();
        $lista = [];
        foreach ($filas as $i => $fila) {
            $tope = isset($filas[$i + 1]) ? $filas[$i + 1]->starts_on->subDay() : null;
            $cursor = $fila->starts_on;
            while ($cursor->lte($hasta) && (! $tope || $cursor->lte($tope))) {
                $natural = self::inicio($fila->period, $cursor);
                $finNatural = self::fin($fila->period, $natural);
                $fin = $tope && $finNatural->gt($tope) ? $tope : $finNatural;
                if ($fila->amount_cents > 0) {
                    // Un periodo que un cambio corta lleva la parte de sus días
                    $dias = (int) $cursor->diffInDays($fin) + 1;
                    $total = (int) $natural->diffInDays($finNatural) + 1;
                    $lista[] = ['inicio' => $cursor, 'fin' => $fin, 'periodo' => $fila->period, 'centavos' => intdiv($fila->amount_cents * $dias, $total)];
                }
                $cursor = $fin->addDay();
            }
        }

        return $lista;
    }

    /** Cambia el presupuesto de una categoría desde el periodo de hoy. 0 lo quita. */
    public function fijar(Category $categoria, string $periodo, int $centavos): void
    {
        $inicio = self::inicio($periodo, $this->reloj->today());

        DB::transaction(function () use ($categoria, $periodo, $centavos, $inicio) {
            CategoryBudget::where('category_id', $categoria->id)->where('starts_on', '>=', $inicio->toDateString())->delete();
            $antes = CategoryBudget::where('category_id', $categoria->id)->orderByDesc('starts_on')->first();
            // Sin nada antes, quitarlo es no tener filas; igual que lo de antes, no hace falta otra fila
            if (($centavos === 0 && (! $antes || $antes->amount_cents === 0))
                || ($antes && $antes->period === $periodo && $antes->amount_cents === $centavos)) {
                return;
            }
            CategoryBudget::create([
                'category_id' => $categoria->id, 'period' => $periodo, 'amount_cents' => $centavos, 'starts_on' => $inicio->toDateString(),
            ]);
        });
    }

    /**
     * El presupuesto de hoy: cada categoría con su periodo actual, lo gastado y cuánto queda; lo que queda hasta fin de
     * mes (contando los periodos que faltan) y la nota para Finanzas.
     */
    public function actual(): array
    {
        $hoy = $this->reloj->today();
        $categorias = Category::active()->where('type', 'expense')->with('budgets')->orderBy('position')->orderBy('name')->get();

        $actuales = [];
        foreach ($categorias as $c) {
            $p = collect($this->periodos($c->budgets, $hoy))->last();
            if ($p && $p['fin']->gte($hoy)) {
                $actuales[$c->id] = [$c, $p];
            }
        }

        $gastos = $actuales ? $this->gastosPorDia(
            array_keys($actuales),
            collect($actuales)->min(fn ($x) => $x[1]['inicio']),
            collect($actuales)->max(fn ($x) => $x[1]['fin']),
        ) : [];

        $finMes = $hoy->endOfMonth()->startOfDay();
        $items = [];
        $quedaMes = 0;
        foreach ($actuales as $id => [$c, $p]) {
            $gastado = $this->suma($gastos[$id] ?? [], $p['inicio'], $p['fin']);
            $item = $this->item($c, $p, $gastado);
            $items[] = $item;

            $quedaMes += max(0, $item['queda']);
            if ($p['fin']->lt($finMes)) {
                $dias = (int) $p['fin']->diffInDays($finMes);
                $quedaMes += match ($p['periodo']) {
                    'week' => intdiv($p['centavos'] * $dias, 7),
                    'fortnight' => $p['centavos'],
                    default => 0,
                };
            }
        }

        $total = array_sum(array_column($items, 'centavos'));
        $gastado = array_sum(array_column($items, 'gastado'));
        $pasadas = array_column(array_filter($items, fn ($i) => $i['estado'] === 'pasado'), 'nombre');
        $cerca = array_column(array_filter($items, fn ($i) => $i['estado'] === 'cerca'), 'nombre');
        $nota = trim(($pasadas ? 'Te pasaste en '.self::junta($pasadas) : '')
            .($cerca ? ($pasadas ? '; cuida ' : 'Cuida ').self::junta($cerca) : ''));

        $grupos = [];
        foreach (self::TEXTOS as $periodo => $t) {
            $lista = array_values(array_filter($items, fn ($i) => $i['periodo'] === $periodo));
            if ($lista) {
                $grupos[] = ['periodo' => $periodo, 'titulo' => $t[4], 'reinicia' => $lista[0]['reinicia'], 'items' => $lista];
            }
        }

        return [
            'items' => $items,
            'grupos' => $grupos,
            'quedaMes' => $quedaMes,
            'total' => $total,
            'gastado' => $gastado,
            'porcentaje' => $total > 0 ? min(100, (int) round($gastado * 100 / $total)) : 0,
            'nota' => $nota,
            'notaPasado' => (bool) $pasadas,
            'sinPresupuesto' => $categorias->reject(fn ($c) => isset($actuales[$c->id]))
                ->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->name, 'icono' => $c->icon, 'color' => $c->color])->values()->all(),
            'hoy' => $hoy,
        ];
    }

    /** Aviso tras anotar un gasto: si con él la categoría llega al 85 % o se pasa en su periodo actual. */
    public function avisoTrasGasto(?int $categoriaId, string $fecha): ?string
    {
        if (! $categoriaId) {
            return null;
        }
        $item = collect($this->actual()['items'])->firstWhere('id', $categoriaId);
        if (! $item || $fecha < $item['inicio'] || $fecha > $item['fin'] || $item['estado'] === 'bien') {
            return null;
        }
        $cuando = self::TEXTOS[$item['periodo']][2];

        return $item['estado'] === 'pasado'
            ? 'Te pasaste '.Dinero::formato(-$item['queda']).' en '.$item['nombre'].' '.$cuando.'.'
            : 'Llevas '.$item['porcentaje'].' % de '.$item['nombre'].' '.$cuando.'.';
    }

    /**
     * Historial de los últimos $meses meses: por mes, lo presupuestado contra lo gastado (cada periodo cuenta en el mes
     * en que empieza) y por categoría si cumplió; las semanales y quincenales, periodo por periodo.
     */
    public function historial(int $meses = 6): array
    {
        $hoy = $this->reloj->today();
        $desde = $hoy->startOfMonth()->subMonthsNoOverflow($meses - 1);
        $categorias = Category::where('type', 'expense')->whereHas('budgets')->with('budgets')->orderBy('position')->orderBy('name')->get();

        $porCategoria = [];
        foreach ($categorias as $c) {
            $lista = array_values(array_filter($this->periodos($c->budgets, $hoy), fn ($p) => $p['inicio']->gte($desde)));
            if ($lista) {
                $porCategoria[$c->id] = [$c, $lista];
            }
        }
        $hasta = collect($porCategoria)->flatMap(fn ($x) => $x[1])->max('fin');
        $gastos = $porCategoria ? $this->gastosPorDia(array_keys($porCategoria), $desde, $hasta) : [];

        $mesesLista = [];
        for ($m = $desde; $m->lte($hoy); $m = $m->addMonthNoOverflow()) {
            $mesesLista[$m->format('Y-m')] = ['clave' => $m->format('Y-m'), 'mes' => $m, 'va' => $m->format('Y-m') === $hoy->format('Y-m'), 'presupuesto' => 0, 'gastado' => 0, 'categorias' => []];
        }

        foreach ($porCategoria as $id => [$c, $lista]) {
            foreach ($lista as $p) {
                $clave = $p['inicio']->format('Y-m');
                $va = $p['fin']->gte($hoy);
                $g = $this->suma($gastos[$id] ?? [], $p['inicio'], $va ? $hoy : $p['fin']);
                $fila = &$mesesLista[$clave]['categorias'][$id];
                $fila ??= ['id' => $id, 'nombre' => $c->name, 'icono' => $c->icon, 'color' => $c->color, 'periodo' => $p['periodo'], 'presupuesto' => 0, 'gastado' => 0, 'puntos' => []];
                $fila['periodo'] = $p['periodo'];
                $fila['presupuesto'] += $p['centavos'];
                $fila['gastado'] += $g;
                if ($p['periodo'] !== 'month') {
                    $fila['puntos'][] = $va ? null : $g <= $p['centavos'];
                }
                $mesesLista[$clave]['presupuesto'] += $p['centavos'];
                $mesesLista[$clave]['gastado'] += $g;
                unset($fila);
            }
        }

        $lista = [];
        foreach ($mesesLista as $m) {
            if (! $m['presupuesto']) {
                continue;
            }
            $m['cumplio'] = $m['gastado'] <= $m['presupuesto'];
            $m['categorias'] = array_values(array_map(function ($c) {
                $hechos = array_values(array_filter($c['puntos'], fn ($x) => $x !== null));
                $c['pasado'] = $c['gastado'] > $c['presupuesto'];
                $c['cumplidos'] = count(array_filter($hechos));
                $c['terminados'] = count($hechos);
                $c['conPuntos'] = $c['periodo'] !== 'month';

                return $c;
            }, $m['categorias']));
            $lista[] = $m;
        }

        $pasados = array_values(array_filter($lista, fn ($m) => ! $m['va']));
        $veces = [];
        foreach ($pasados as $m) {
            foreach ($m['categorias'] as $c) {
                if ($c['pasado']) {
                    $veces[$c['nombre']] = ($veces[$c['nombre']] ?? 0) + 1;
                }
            }
        }
        $peor = $veces ? max($veces) : 0;
        $peores = array_keys(array_filter($veces, fn ($n) => $n === $peor));

        return [
            'meses' => $lista,
            'pasados' => count($pasados),
            'cumplidos' => count(array_filter($pasados, fn ($m) => $m['cumplio'])),
            'insight' => ! $pasados ? null : ($peor
                ? self::junta($peores).(count($peores) > 1 ? ' se pasaron' : ' se pasó').' en '.$peor.' de '.count($pasados).(count($pasados) === 1 ? ' mes' : ' meses')
                : 'No te has pasado en ninguna categoría'),
            'maximo' => max([1, ...array_map(fn ($m) => max($m['presupuesto'], $m['gastado']), $lista)]),
        ];
    }

    private function item(Category $c, array $p, int $gastado): array
    {
        $queda = $p['centavos'] - $gastado;
        $porcentaje = (int) round($gastado * 100 / $p['centavos']);

        return [
            'id' => $c->id, 'nombre' => $c->name, 'icono' => $c->icon, 'color' => $c->color,
            'periodo' => $p['periodo'], 'centavos' => $p['centavos'], 'gastado' => $gastado, 'queda' => $queda,
            'porcentaje' => $porcentaje,
            'estado' => $queda < 0 ? 'pasado' : ($porcentaje >= self::UMBRAL ? 'cerca' : 'bien'),
            'inicio' => $p['inicio']->toDateString(), 'fin' => $p['fin']->toDateString(),
            'reinicia' => $p['fin']->addDay()->toDateString(),
        ];
    }

    /** Lo gastado por categoría y día en un rango, en positivo: [categoria_id => ['Y-m-d' => centavos]]. */
    private function gastosPorDia(array $categorias, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $filas = Transaction::query()->where('type', 'expense')->whereIn('category_id', $categorias)
            ->whereBetween('occurred_on', [$desde->toDateString(), $hasta->toDateString()])
            ->selectRaw('category_id, occurred_on, SUM(amount_cents) AS total')
            ->groupBy('category_id', 'occurred_on')->toBase()->get();

        $dias = [];
        foreach ($filas as $f) {
            $dia = CarbonImmutable::parse($f->occurred_on)->toDateString();
            $dias[$f->category_id][$dia] = ($dias[$f->category_id][$dia] ?? 0) - (int) $f->total;
        }

        return $dias;
    }

    private function suma(array $dias, CarbonImmutable $desde, CarbonImmutable $hasta): int
    {
        $a = $desde->toDateString();
        $b = $hasta->toDateString();
        $t = 0;
        foreach ($dias as $dia => $centavos) {
            if ($dia >= $a && $dia <= $b) {
                $t += $centavos;
            }
        }

        return $t;
    }

    private static function junta(array $xs): string
    {
        return count($xs) > 1 ? implode(', ', array_slice($xs, 0, -1)).' y '.end($xs) : ($xs[0] ?? '');
    }
}
