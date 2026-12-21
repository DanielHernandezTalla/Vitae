<?php

namespace Modules\Finanzas\Services;

use App\Services\UserClock;
use App\Support\Dinero;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\AccountPocket;
use Modules\Finanzas\Entities\IncomeRule;
use Modules\Finanzas\Entities\IncomeSource;
use Modules\Finanzas\Entities\IncomeSplit;
use Modules\Finanzas\Entities\Transaction;

/**
 * Ingresos con su reparto (docs/spec.md, "Rediseño móvil", fase R4).
 *
 * Una fuente (Nómina) tiene reglas: un porcentaje de lo que entra o una cantidad fija, hacia otra cuenta
 * (transferencia o abono a una deuda) o hacia un apartado. Al anotar un ingreso de esa fuente se propone el reparto y
 * queda "por repartir" hasta que se aprueba en pantalla: nada se mueve solo. Al aprobar se eligen las partes; cada
 * una es una transferencia desde la cuenta donde entró (con la fecha de hoy) y, si va a un apartado, se aparta.
 * Lo que no se reparte se queda en la cuenta donde entró.
 */
class Reparto
{
    public function __construct(
        private readonly Ledger $ledger,
        private readonly Apartados $apartados,
        private readonly UserClock $reloj,
    ) {}

    /** Lo que le toca a una regla de un ingreso de $ingreso centavos. */
    public function monto(IncomeRule $regla, int $ingreso): int
    {
        return $regla->kind === 'percent'
            ? BigDecimal::of($regla->percent)->multipliedBy($ingreso)->dividedBy(100, 0, RoundingMode::HALF_UP)->toInt()
            : (int) $regla->amount_cents;
    }

    /**
     * La propuesta para un ingreso de $ingreso centavos: cada parte con su monto, lo usado y lo que se queda.
     *
     * @return array{lineas: list<array>, usado: int, queda: int}
     */
    public function propuesta(IncomeSource $fuente, int $ingreso): array
    {
        $fuente->loadMissing(['rules.toAccount', 'rules.toPocket', 'account']);
        $lineas = $fuente->rules->map(fn (IncomeRule $r) => $this->linea($r, $fuente, $ingreso))->values()->all();
        $usado = array_sum(array_column($lineas, 'monto'));

        return ['lineas' => $lineas, 'usado' => $usado, 'queda' => $ingreso - $usado];
    }

    /**
     * Anota a qué fuente pertenece un ingreso recién guardado. Con reparto queda por repartir; sin reglas queda
     * listo (así sale en Recientes).
     */
    public function registrar(Transaction $ingreso, IncomeSource $fuente): IncomeSplit
    {
        $conReglas = $fuente->rules()->exists();

        return IncomeSplit::create([
            'income_source_id' => $fuente->id,
            'transaction_id' => $ingreso->id,
            'status' => $conReglas ? 'pending' : 'done',
            'decided_at' => $conReglas ? null : now(),
        ]);
    }

    /**
     * Aprueba el reparto con las reglas elegidas: hace los movimientos y lo marca listo. Sin reglas elegidas solo lo
     * marca listo (todo se queda en la cuenta). Regresa cuántos movimientos hizo.
     *
     * @param  list<int>  $reglas
     */
    public function aprobar(IncomeSplit $reparto, array $reglas): int
    {
        return DB::transaction(function () use ($reparto, $reglas) {
            $reparto = IncomeSplit::whereKey($reparto->id)->lockForUpdate()->firstOrFail();
            if ($reparto->status !== 'pending') {
                throw ValidationException::withMessages(['reparto' => 'Este ingreso ya se repartió.']);
            }
            $ingreso = $reparto->transaction()->with('account')->firstOrFail();
            $fuente = $reparto->source()->with(['rules.toAccount', 'rules.toPocket'])->firstOrFail();
            $elegidas = $fuente->rules->whereIn('id', array_map('intval', $reglas))->values();
            if (count(array_unique($reglas)) !== $elegidas->count()) {
                throw ValidationException::withMessages(['reglas' => 'Ese destino ya no está en el reparto. Vuelve a abrirlo.']);
            }

            $partes = $elegidas->map(fn (IncomeRule $r) => [$r, $this->monto($r, (int) $ingreso->amount_cents)])
                ->filter(fn ($p) => $p[1] > 0)->values();
            $total = $partes->sum(fn ($p) => $p[1]);
            if ($total > $ingreso->amount_cents) {
                throw ValidationException::withMessages([
                    'reglas' => 'Repartes '.Dinero::formato($total).' y entraron '.Dinero::formato($ingreso->amount_cents).'. Quita algún destino.',
                ]);
            }

            $origen = $ingreso->account;
            $hoy = $this->reloj->today();
            $nota = 'Reparto de '.$fuente->name;
            $movimientos = 0;
            // Primero las transferencias y luego los apartados (el dinero ya está en su cuenta)
            foreach ($partes as [$regla, $centavos]) {
                $destino = $regla->toAccount;
                if (! $destino || $destino->archived_at) {
                    throw ValidationException::withMessages(['reglas' => 'Una de las cuentas del reparto ya no está activa. Cambia ese destino.']);
                }
                if (! $destino->is($origen)) {
                    $this->apartados->asegurarSalida($origen->fresh(), $centavos);
                    $this->ledger->transferencia($origen, $destino, $centavos, $hoy, $nota);
                    $movimientos++;
                }
            }
            foreach ($partes as [$regla, $centavos]) {
                if ($regla->to_pocket_id) {
                    $apartado = $regla->toPocket ?? throw ValidationException::withMessages(['reglas' => 'Uno de los apartados del reparto ya no existe.']);
                    $this->apartados->apartar($apartado, $centavos);
                    $movimientos += $regla->toAccount->is($origen) ? 1 : 0;
                }
            }

            $reparto->update(['status' => 'done', 'moves' => $movimientos, 'decided_at' => now()]);

            return $movimientos;
        });
    }

    /**
     * A dónde puede ir una parte: las cuentas activas (menos las inversiones a plazo, que se crean desde su pantalla) y
     * los apartados. Clave "c:<cuenta>" o "ap:<apartado>".
     */
    public function destinos(): array
    {
        $cuentas = app(Cuentas::class)->activas()->reject(fn (Account $c) => $c->kind === 'fixed_term');
        $apartados = AccountPocket::whereIn('account_id', $cuentas->pluck('id'))->orderBy('position')->get()->groupBy('account_id');

        $lista = [];
        foreach ($cuentas as $c) {
            $lista[] = ['clave' => 'c:'.$c->id, 'nombre' => $c->name, 'grupo' => 'Cuentas', 'cuenta' => $c->id, 'esDeuda' => $c->isDebt()];
        }
        foreach ($cuentas as $c) {
            foreach ($apartados[$c->id] ?? [] as $a) {
                $lista[] = ['clave' => 'ap:'.$a->id, 'nombre' => $a->name.' · '.$c->name, 'grupo' => 'Apartados', 'cuenta' => $c->id, 'esDeuda' => false];
            }
        }

        return $lista;
    }

    /** Convierte la clave de un destino en [to_account_id, to_pocket_id], validando que sea del usuario. */
    public function destino(string $clave): array
    {
        [$tipo, $id] = array_pad(explode(':', $clave, 2), 2, null);
        if ($tipo === 'ap' && ($apartado = AccountPocket::with('account')->find((int) $id)) && ! $apartado->account->archived_at) {
            return [$apartado->account_id, $apartado->id];
        }
        if ($tipo === 'c' && ($cuenta = Account::active()->find((int) $id)) && $cuenta->kind !== 'fixed_term') {
            return [$cuenta->id, null];
        }
        throw ValidationException::withMessages(['destino' => 'Elige a dónde va esta parte.']);
    }

    /** Lo que falta por repartir, del más viejo al más nuevo. */
    public function porRepartir(): Collection
    {
        return IncomeSplit::pending()->with(['transaction.account', 'source.rules.toAccount', 'source.rules.toPocket', 'source.category'])
            ->get()->sortBy(fn ($s) => $s->transaction->occurred_on->toDateString().'-'.$s->id)->values();
    }

    /** Un ingreso por repartir con su propuesta, para la hoja de aprobar. */
    public function pendienteJson(IncomeSplit $s): array
    {
        $t = $s->transaction;
        $propuesta = $this->propuesta($s->source, (int) $t->amount_cents);

        return [
            'id' => $s->id,
            'fuente' => $s->source->name,
            'icono' => $s->source->category?->icon,
            'color' => $s->source->category?->color,
            'monto' => (int) $t->amount_cents,
            'cuenta' => $t->account->name,
            'fecha' => $t->occurred_on->toDateString(),
            'cuando' => $this->cuando($t->occurred_on->toDateString()),
            'url' => route('finanzas.ingresos.aprobar', $s),
        ] + $propuesta;
    }

    /** "hoy", "ayer", "el lunes 14" o "el 3 de diciembre". */
    public function cuando(string $fecha): string
    {
        $hoy = $this->reloj->today();
        $dia = CarbonImmutable::parse($fecha, $hoy->getTimezone())->startOfDay()->locale('es_MX');
        $dias = (int) abs($dia->diffInDays($hoy->startOfDay()));

        return match (true) {
            $dias === 0 => 'hoy',
            $dias === 1 => 'ayer',
            $dias < 7 => 'el '.$dia->isoFormat('dddd D'),
            default => 'el '.$dia->isoFormat('D [de] MMMM'),
        };
    }

    private function linea(IncomeRule $r, IncomeSource $fuente, int $ingreso): array
    {
        $cuenta = $r->toAccount;
        $apartado = $r->toPocket;
        $enLaMisma = $cuenta && (int) $cuenta->id === (int) $fuente->account_id;

        return [
            'id' => $r->id,
            'clave' => $apartado ? 'ap:'.$apartado->id : 'c:'.$r->to_account_id,
            'nombre' => $apartado?->name ?? $cuenta?->name ?? 'Cuenta borrada',
            'sub' => match (true) {
                ! $cuenta || (bool) $cuenta->archived_at => 'La cuenta ya no está activa',
                (bool) $apartado => $enLaMisma ? 'Se aparta en '.$cuenta->name : 'Apartado en '.$cuenta->name,
                $cuenta->kind === 'credit_card' => 'Pago de tarjeta',
                $cuenta->kind === 'loan' => 'Abono al crédito',
                default => 'Transferencia',
            },
            'color' => $cuenta?->color ?? '#8E8E93',
            'kind' => $r->kind,
            'valor' => $r->kind === 'percent' ? self::porcentaje($r->percent) : Dinero::formato((int) $r->amount_cents),
            'texto' => $r->kind === 'percent' ? self::porcentaje($r->percent, false) : Dinero::aTexto((int) $r->amount_cents),
            'monto' => $this->monto($r, $ingreso),
            'activa' => $cuenta && ! $cuenta->archived_at,
        ];
    }

    /** "15 %" o "12.5 %" (sin ceros de más); sin signo para el campo. */
    public static function porcentaje(?string $valor, bool $signo = true): string
    {
        $texto = rtrim(rtrim(BigDecimal::of($valor ?? '0')->toScale(4, RoundingMode::HALF_UP)->__toString(), '0'), '.');

        return $signo ? $texto.' %' : $texto;
    }
}
