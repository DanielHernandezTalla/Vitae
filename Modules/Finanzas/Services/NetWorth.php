<?php

namespace Modules\Finanzas\Services;

use App\Services\UserClock;
use Carbon\CarbonImmutable;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\NetWorthSnapshot;
use Modules\Finanzas\Entities\TermDeposit;

/**
 * Patrimonio neto = disponible + inversión pasiva (capital + intereses ganados a la fecha) + acciones a valor actual
 * − deudas. Guarda una foto por día (net_worth_snapshots) para la gráfica de evolución.
 */
class NetWorth
{
    public function __construct(
        private readonly Cuentas $cuentas,
        private readonly TermDeposits $plazos,
        private readonly Portfolio $portafolio,
        private readonly UserClock $reloj,
    ) {}

    /**
     * Totales por grupo (deudas en positivo) y el desglose por cuenta con su peso.
     *
     * @return array{available: int, passive: int, stocks: int, debts: int, neto: int, grupos: array}
     */
    public function calcular(): array
    {
        $hoy = $this->reloj->today();
        $activas = $this->cuentas->activas();

        // Inversiones a plazo vivas, por institución: capital + ganado a la fecha que aún no se cobra
        $plazosPorCuenta = TermDeposit::with('account')->whereIn('status', ['active', 'matured'])->get()
            ->groupBy('account_id')
            ->map(fn ($lista) => $lista->sum(function (TermDeposit $i) use ($hoy) {
                $d = $this->plazos->json($i, $hoy);

                return $d['capital'] + max(0, $d['ganadoALaFecha'] - $d['cobrado']);
            }));
        $posiciones = $this->portafolio->valorPosiciones();

        $lineas = [];
        foreach ($activas as $c) {
            $valor = (int) $c->balance_cents;
            $detalle = null;
            if ($c->kind === 'fixed_term') {
                $invertido = (int) ($plazosPorCuenta[$c->id] ?? 0);
                $valor += $invertido;
                $detalle = $invertido ? 'Incluye inversiones vivas e intereses a la fecha' : null;
            }
            $lineas[] = ['grupo' => $c->group(), 'id' => $c->id, 'nombre' => $c->name, 'color' => $c->color,
                'valor' => $c->isDebt() ? -$valor : $valor, 'detalle' => $detalle];
        }
        if ($posiciones !== 0) {
            $lineas[] = ['grupo' => 'stocks', 'id' => null, 'nombre' => 'Posiciones (valor actual)', 'color' => '#8B6FD6',
                'valor' => $posiciones, 'detalle' => null];
        }

        $totales = ['available' => 0, 'passive' => 0, 'stocks' => 0, 'debts' => 0];
        foreach ($lineas as $l) {
            $totales[$l['grupo']] += $l['valor'];
        }
        $neto = $totales['available'] + $totales['passive'] + $totales['stocks'] - $totales['debts'];
        $positivo = max(1, $totales['available'] + $totales['passive'] + $totales['stocks']);

        $grupos = [];
        foreach (Account::NOMBRES_GRUPO as $clave => $nombre) {
            $delGrupo = array_values(array_filter($lineas, fn ($l) => $l['grupo'] === $clave));
            if (! $delGrupo) {
                continue;
            }
            $base = $clave === 'debts' ? max(1, $totales['debts']) : $positivo;
            $grupos[] = [
                'clave' => $clave,
                'nombre' => $nombre,
                'total' => $totales[$clave],
                'peso' => $clave === 'debts' ? null : (int) round(max(0, $totales[$clave]) * 100 / $positivo),
                'cuentas' => array_map(fn ($l) => $l + ['peso' => (int) round(max(0, $l['valor']) * 100 / $base)], $delGrupo),
            ];
        }

        return $totales + ['neto' => $neto, 'grupos' => $grupos];
    }

    /** Foto del día (si ya hay una, la actualiza). */
    public function tomarFoto(?CarbonImmutable $dia = null): NetWorthSnapshot
    {
        $dia ??= $this->reloj->today();
        $t = $this->calcular();

        return NetWorthSnapshot::updateOrCreate(['taken_on' => $dia->toDateString()], [
            'available_cents' => $t['available'],
            'passive_cents' => $t['passive'],
            'stocks_cents' => $t['stocks'],
            'debts_cents' => $t['debts'],
            'net_worth_cents' => $t['neto'],
        ]);
    }

    /**
     * Evolución: la foto de cada día de los últimos $meses meses y, al final, el valor de hoy.
     *
     * @return array<int, array{fecha: string, valor: int}>
     */
    public function evolucion(int $neto, int $meses = 6): array
    {
        $hoy = $this->reloj->today();
        $puntos = NetWorthSnapshot::where('taken_on', '>=', $hoy->subMonthsNoOverflow($meses)->toDateString())
            ->where('taken_on', '<', $hoy->toDateString())
            ->orderBy('taken_on')->get()
            ->map(fn ($s) => ['fecha' => $s->taken_on->toDateString(), 'valor' => (int) $s->net_worth_cents])
            ->all();
        $puntos[] = ['fecha' => $hoy->toDateString(), 'valor' => $neto];

        return $puntos;
    }

    /** Cambio del mes: contra la última foto del mes pasado (null si aún no hay). */
    public function cambioDelMes(int $neto): ?int
    {
        $inicio = $this->reloj->today()->startOfMonth()->toDateString();
        $anterior = NetWorthSnapshot::where('taken_on', '<', $inicio)->orderByDesc('taken_on')->first();

        return $anterior ? $neto - (int) $anterior->net_worth_cents : null;
    }
}
