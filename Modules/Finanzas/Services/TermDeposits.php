<?php

namespace Modules\Finanzas\Services;

use App\Services\UserClock;
use App\Support\Dinero;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\TermDeposit;
use Modules\Finanzas\Entities\Transaction;

/**
 * Inversiones a plazo (CETES, pagarés). El dinero vive en una cuenta de tipo "Inversión a plazo" (la institución):
 * crear una inversión saca el capital de su disponible (deposit_lock) y liquidarla lo regresa (deposit_release) junto
 * con el interés real (interest). La ganancia estimada es bruta, interés simple: capital × tasa × días / 360.
 * Con pago mensual, cada cobro es un interest ligado a la inversión, en la cuenta que elijas.
 */
class TermDeposits
{
    public function __construct(private readonly Ledger $ledger, private readonly UserClock $reloj) {}

    /** capital × tasa × días / 360, redondeado a centavos. */
    public function estimar(int $capital, string $tasa, int $dias): int
    {
        return BigDecimal::of($capital)->multipliedBy($tasa)->multipliedBy($dias)
            ->dividedBy(360, 0, RoundingMode::HALF_UP)->toInt();
    }

    /**
     * Nueva inversión. Si el dinero sale de otra cuenta ($desde), primero se transfiere a la institución.
     *
     * @param  string  $tasa  fracción con 4 decimales ("0.1050" = 10.5%)
     */
    public function crear(
        Account $institucion, int $capital, string $tasa, DateTimeInterface|string $inicio, int $dias,
        string $pago = 'at_maturity', ?string $nombre = null, ?Account $desde = null, ?TermDeposit $renovadaDe = null,
    ): TermDeposit {
        if ($institucion->kind !== 'fixed_term') {
            throw ValidationException::withMessages(['account_id' => 'Elige una cuenta de tipo inversión a plazo.']);
        }
        if ($capital <= 0) {
            throw ValidationException::withMessages(['principal' => 'Escribe un capital mayor a cero.']);
        }
        if ($dias < 1 || $dias > 3650) {
            throw ValidationException::withMessages(['term_days' => 'El plazo va de 1 a 3,650 días.']);
        }
        if (! array_key_exists($pago, TermDeposit::PAGOS)) {
            throw ValidationException::withMessages(['payout' => 'Elige cómo paga.']);
        }

        $inicio = CarbonImmutable::parse($inicio instanceof DateTimeInterface ? $inicio->format('Y-m-d') : $inicio);

        return DB::transaction(function () use ($institucion, $capital, $tasa, $inicio, $dias, $pago, $nombre, $desde, $renovadaDe) {
            if ($desde && ! $desde->is($institucion)) {
                $this->ledger->transferencia($desde, $institucion, $capital, $inicio, 'Para '.($nombre ?: 'inversión a plazo'));
            }

            $inversion = new TermDeposit([
                'account_id' => $institucion->id,
                'name' => $nombre,
                'principal_cents' => $capital,
                'annual_rate' => $tasa,
                'started_on' => $inicio->toDateString(),
                'term_days' => $dias,
                'matures_on' => $inicio->addDays($dias)->toDateString(),
                'estimated_interest_cents' => $this->estimar($capital, $tasa, $dias),
                'payout' => $pago,
                'status' => 'active',
                'renewed_from_id' => $renovadaDe?->id,
            ]);
            $inversion->user_id = $institucion->user_id;
            $inversion->save();

            $this->ledger->registrar($institucion, 'deposit_lock', -$capital, $inicio, [
                'term_deposit_id' => $inversion->id,
                'note' => $inversion->name ?: 'Inversión a plazo',
            ]);
            $this->refrescarEstado($inversion);

            return $inversion;
        });
    }

    /** Borra una inversión capturada por error (solo si no ha pagado nada ni se liquidó). */
    public function borrar(TermDeposit $inversion): void
    {
        if ($inversion->status === 'settled' || $this->cobros($inversion)->isNotEmpty()) {
            throw ValidationException::withMessages(['deposit' => 'Esa inversión ya tiene cobros; no se puede borrar.']);
        }
        DB::transaction(function () use ($inversion) {
            Transaction::withTrashed()->where('term_deposit_id', $inversion->id)->get()->each->forceDelete();
            TermDeposit::where('renewed_from_id', $inversion->id)->update(['renewed_from_id' => null]);
            $cuenta = $inversion->account;
            $inversion->delete();
            $this->ledger->recalcular($cuenta);
        });
    }

    /**
     * Cobro mensual: el interés real que te depositaron, en la cuenta que elijas. El capital sigue invertido.
     */
    public function cobrarMensual(TermDeposit $inversion, int $interes, DateTimeInterface|string $fecha, ?Account $destino = null): Transaction
    {
        if ($inversion->payout !== 'monthly' || $inversion->status === 'settled') {
            throw ValidationException::withMessages(['deposit' => 'Esa inversión no tiene cobros mensuales pendientes.']);
        }
        if ($interes <= 0) {
            throw ValidationException::withMessages(['interest' => 'Escribe el interés que te depositaron.']);
        }

        return DB::transaction(function () use ($inversion, $interes, $fecha, $destino) {
            $movimiento = $this->ledger->rendimiento($destino ?? $inversion->account, $interes, $fecha,
                'Interés de '.$this->nombre($inversion), ['term_deposit_id' => $inversion->id]);
            $inversion->actual_interest_cents = $this->cobrado($inversion);
            $inversion->save();

            return $movimiento;
        });
    }

    /**
     * Liquidar al vencer: regresa el capital, registra el interés neto real y decide qué sigue.
     *
     * @param  string  $destino  disponible | transferir | reinvertir_capital | reinvertir_todo
     * @param  array  $nueva  para reinvertir: ['tasa' => '0.1050', 'dias' => 28, 'pago' => 'at_maturity', 'nombre' => ?]
     * @return TermDeposit|null la nueva inversión si se reinvirtió
     */
    public function liquidar(
        TermDeposit $inversion, int $interes, DateTimeInterface|string $fecha, string $destino = 'disponible',
        ?Account $cuentaDestino = null, array $nueva = [],
    ): ?TermDeposit {
        if ($inversion->status === 'settled') {
            throw ValidationException::withMessages(['deposit' => 'Esa inversión ya está liquidada.']);
        }
        if ($interes < 0) {
            throw ValidationException::withMessages(['interest' => 'El interés no puede ser negativo.']);
        }
        if (! in_array($destino, ['disponible', 'transferir', 'reinvertir_capital', 'reinvertir_todo'], true)) {
            throw ValidationException::withMessages(['destino' => 'Elige qué hacer con el dinero.']);
        }
        if ($destino === 'transferir' && (! $cuentaDestino || $cuentaDestino->is($inversion->account))) {
            throw ValidationException::withMessages(['to_account_id' => 'Elige a qué cuenta va el dinero.']);
        }

        return DB::transaction(function () use ($inversion, $interes, $fecha, $destino, $cuentaDestino, $nueva) {
            $institucion = $inversion->account;
            $capital = (int) $inversion->principal_cents;
            $etiqueta = $this->nombre($inversion);

            $this->ledger->registrar($institucion, 'deposit_release', $capital, $fecha, [
                'term_deposit_id' => $inversion->id, 'note' => 'Vencimiento de '.$etiqueta,
            ]);
            if ($interes > 0) {
                $this->ledger->rendimiento($institucion, $interes, $fecha, 'Interés de '.$etiqueta, ['term_deposit_id' => $inversion->id]);
            }

            $inversion->fill([
                'status' => 'settled',
                'settled_on' => $fecha instanceof DateTimeInterface ? $fecha->format('Y-m-d') : $fecha,
            ]);
            $inversion->actual_interest_cents = $this->cobrado($inversion);
            $inversion->save();

            return match ($destino) {
                'transferir' => $this->transferirYNada($institucion, $cuentaDestino, $capital + $interes, $fecha, $etiqueta),
                'reinvertir_capital', 'reinvertir_todo' => $this->crear(
                    $institucion,
                    $destino === 'reinvertir_todo' ? $capital + $interes : $capital,
                    $nueva['tasa'] ?? (string) $inversion->annual_rate,
                    $fecha,
                    (int) ($nueva['dias'] ?? $inversion->term_days),
                    $nueva['pago'] ?? $inversion->payout,
                    $nueva['nombre'] ?? $inversion->name,
                    null,
                    $inversion,
                ),
                default => null,
            };
        });
    }

    private function transferirYNada(Account $de, Account $a, int $centavos, DateTimeInterface|string $fecha, string $etiqueta): null
    {
        $this->ledger->transferencia($de, $a, $centavos, $fecha, 'De '.$etiqueta);

        return null;
    }

    // ---------- Estado y seguimiento ----------

    /** Pasa a "Por liquidar" las activas que ya vencieron (hoy en la zona del usuario). */
    public function refrescarEstados(?CarbonImmutable $hoy = null): int
    {
        $hoy ??= $this->reloj->today();

        return TermDeposit::where('status', 'active')->where('matures_on', '<=', $hoy->toDateString())->update(['status' => 'matured']);
    }

    private function refrescarEstado(TermDeposit $inversion): void
    {
        if ($inversion->status === 'active' && $inversion->matures_on->toDateString() <= $this->reloj->todayString()) {
            $inversion->status = 'matured';
            $inversion->save();
        }
    }

    /** Cobros de interés ligados a la inversión (mensuales y el del vencimiento). */
    public function cobros(TermDeposit $inversion): Collection
    {
        return Transaction::with('account')->where('term_deposit_id', $inversion->id)->where('type', 'interest')
            ->orderBy('occurred_on')->orderBy('id')->get();
    }

    public function cobrado(TermDeposit $inversion): int
    {
        return (int) Transaction::where('term_deposit_id', $inversion->id)->where('type', 'interest')->sum('amount_cents');
    }

    /** Fechas de pago mensual antes del vencimiento (el último pago llega al liquidar). */
    public function fechasMensuales(TermDeposit $inversion): array
    {
        $fechas = [];
        $inicio = CarbonImmutable::parse($inversion->started_on->toDateString());
        $vence = $inversion->matures_on->toDateString();
        for ($k = 1; $k <= 120; $k++) {
            $fecha = $inicio->addMonthsNoOverflow($k);
            if ($fecha->toDateString() >= $vence) {
                break;
            }
            $fechas[] = $fecha->toDateString();
        }

        return $fechas;
    }

    /** Lo que se ve de una inversión: avance del plazo, ganado a la fecha, cobros y lo que falta. */
    public function json(TermDeposit $inversion, ?CarbonImmutable $hoy = null): array
    {
        // Todo como fechas en la misma zona (el día local del usuario), para contar días completos
        $hoy = CarbonImmutable::parse(($hoy ?? $this->reloj->today())->toDateString());
        $inicio = CarbonImmutable::parse($inversion->started_on->toDateString());
        $vence = CarbonImmutable::parse($inversion->matures_on->toDateString());
        $dias = (int) $inversion->term_days;
        $corridos = max(0, min($dias, (int) $inicio->diffInDays($hoy, false)));
        $liquidada = $inversion->status === 'settled';
        $cobrado = $this->cobrado($inversion);
        $mensual = $inversion->payout === 'monthly';

        $datos = [
            'id' => $inversion->id,
            'nombre' => $this->nombre($inversion),
            'account_id' => (int) $inversion->account_id,
            'cuenta' => $inversion->account?->name,
            'capital' => (int) $inversion->principal_cents,
            'tasa' => (string) $inversion->annual_rate,
            'tasaTexto' => Dinero::porcentaje((string) $inversion->annual_rate),
            'inicio' => $inicio->toDateString(),
            'vence' => $vence->toDateString(),
            'dias' => $dias,
            'diasCorridos' => $corridos,
            'diasRestantes' => max(0, (int) $hoy->diffInDays($vence, false)),
            'avance' => $dias ? (int) floor($corridos * 100 / $dias) : 100,
            'estimado' => (int) $inversion->estimated_interest_cents,
            'ganadoALaFecha' => $liquidada ? $cobrado : $this->estimar((int) $inversion->principal_cents, (string) $inversion->annual_rate, $corridos),
            'pago' => $inversion->payout,
            'pagoTexto' => TermDeposit::PAGOS[$inversion->payout] ?? $inversion->payout,
            'estado' => $inversion->status,
            'estadoTexto' => TermDeposit::ESTADOS[$inversion->status] ?? $inversion->status,
            'cobrado' => $cobrado,
            'real' => $liquidada ? (int) $inversion->actual_interest_cents : null,
            'liquidada' => $inversion->settled_on?->toDateString(),
            'renovadaDe' => $inversion->renewed_from_id ? (int) $inversion->renewed_from_id : null,
        ];

        if ($mensual) {
            $fechas = $this->fechasMensuales($inversion);
            $cobros = $this->cobros($inversion)->count();
            $siguiente = $fechas[$cobros] ?? null;
            $datos['mensual'] = [
                'pagos' => count($fechas) + 1,
                'cobrados' => $cobros,
                'faltan' => max(0, count($fechas) + 1 - $cobros),
                'siguiente' => $siguiente ?? (! $liquidada ? $vence->toDateString() : null),
                'porCobrar' => ! $liquidada && $siguiente !== null && $siguiente <= $hoy->toDateString(),
            ];
        }

        return $datos;
    }

    /** Valor de las inversiones vivas para el patrimonio: capital + lo ganado a la fecha que aún no se cobra. */
    public function valorVivas(?CarbonImmutable $hoy = null): int
    {
        $hoy ??= $this->reloj->today();

        return (int) TermDeposit::with('account')->whereIn('status', ['active', 'matured'])->get()
            ->sum(function (TermDeposit $i) use ($hoy) {
                $d = $this->json($i, $hoy);

                return $d['capital'] + max(0, $d['ganadoALaFecha'] - $d['cobrado']);
            });
    }

    public function nombre(TermDeposit $inversion): string
    {
        return $inversion->name ?: 'Inversión a '.$inversion->term_days.' días';
    }
}
