<?php

namespace Modules\Finanzas\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Security;
use Modules\Finanzas\Entities\SecurityPrice;
use Modules\Finanzas\Entities\StockTrade;
use Modules\Finanzas\Entities\Transaction;

/**
 * Acciones y ETFs en la casa de bolsa. Todo en pesos y con brick/math (cantidades con 6 decimales, precios con 4).
 *
 * - Compra: sale del efectivo de la casa de bolsa (precio × títulos + comisión). El costo de la posición es el
 *   promedio ponderado de las compras, comisiones incluidas.
 * - Venta: entra (precio × títulos − comisión). Ganancia realizada = lo que entró − costo promedio × títulos vendidos.
 *   Vender no cambia el costo promedio de lo que te queda.
 * - Dividendo: monto neto recibido, al efectivo de la casa de bolsa.
 * - Resultado total = no realizada (valor actual − costo de lo que tienes) + realizada + dividendos. Las comisiones ya
 *   están dentro (en el costo de las compras y en lo recibido por las ventas); se muestran aparte solo como dato.
 *
 * Las operaciones se recalculan en orden (fecha, id) cada vez que cambian: así editar o borrar una compra vieja
 * corrige la ganancia realizada de las ventas posteriores.
 */
class Portfolio
{
    public function __construct(private readonly Ledger $ledger) {}

    // ---------- Operaciones ----------

    public function comprar(Account $bolsa, Security $instrumento, string $titulos, string $precio, int $comision, DateTimeInterface|string $fecha): StockTrade
    {
        return $this->operar($bolsa, $instrumento, 'buy', $titulos, $precio, $comision, $fecha);
    }

    public function vender(Account $bolsa, Security $instrumento, string $titulos, string $precio, int $comision, DateTimeInterface|string $fecha): StockTrade
    {
        return $this->operar($bolsa, $instrumento, 'sell', $titulos, $precio, $comision, $fecha);
    }

    public function operar(Account $bolsa, Security $instrumento, string $lado, string $titulos, string $precio, int $comision, DateTimeInterface|string $fecha, ?StockTrade $reemplaza = null): StockTrade
    {
        if ($bolsa->kind !== 'brokerage') {
            throw ValidationException::withMessages(['account_id' => 'Elige una cuenta de casa de bolsa.']);
        }
        if (BigDecimal::of($titulos)->isLessThanOrEqualTo(0)) {
            throw ValidationException::withMessages(['quantity' => 'Escribe cuántos títulos.']);
        }
        if (BigDecimal::of($precio)->isLessThan(0) || $comision < 0) {
            throw ValidationException::withMessages(['price' => 'El precio y la comisión no pueden ser negativos.']);
        }

        return DB::transaction(function () use ($bolsa, $instrumento, $lado, $titulos, $precio, $comision, $fecha, $reemplaza) {
            if ($reemplaza) {
                $this->quitar($reemplaza);
            }

            $operacion = new StockTrade([
                'account_id' => $bolsa->id,
                'security_id' => $instrumento->id,
                'side' => $lado,
                'quantity' => $titulos,
                'price' => $precio,
                'commission_cents' => $comision,
                'traded_on' => $fecha instanceof DateTimeInterface ? $fecha->format('Y-m-d') : $fecha,
            ]);
            $operacion->user_id = $bolsa->user_id;
            $operacion->save();

            $bruto = $this->importe($titulos, $precio);
            $this->ledger->registrar($bolsa, 'trade', $lado === 'buy' ? -($bruto + $comision) : $bruto - $comision, $fecha, [
                'stock_trade_id' => $operacion->id,
                'security_id' => $instrumento->id,
                'note' => ($lado === 'buy' ? 'Compra' : 'Venta').' de '.$this->titulosTexto($titulos).' '.$instrumento->ticker,
            ]);

            // Si una venta deja la posición en negativo, se deshace todo (DB::transaction)
            $this->recalcular($instrumento);

            return $operacion->fresh();
        });
    }

    /** Borra una compra o venta y su movimiento, y recalcula las demás. */
    public function borrar(StockTrade $operacion): void
    {
        DB::transaction(function () use ($operacion) {
            $instrumento = $operacion->security;
            $this->quitar($operacion);
            $this->recalcular($instrumento);
        });
    }

    private function quitar(StockTrade $operacion): void
    {
        $cuenta = $operacion->account;
        Transaction::withTrashed()->where('stock_trade_id', $operacion->id)->get()->each->forceDelete();
        $operacion->delete();
        $this->ledger->recalcular($cuenta);
    }

    public function dividendo(Account $bolsa, Security $instrumento, int $centavos, DateTimeInterface|string $fecha, ?string $nota = null): Transaction
    {
        if ($bolsa->kind !== 'brokerage') {
            throw ValidationException::withMessages(['account_id' => 'Elige una cuenta de casa de bolsa.']);
        }
        if ($centavos <= 0) {
            throw ValidationException::withMessages(['amount' => 'Escribe el dividendo que recibiste.']);
        }

        return $this->ledger->registrar($bolsa, 'dividend', $centavos, $fecha, [
            'security_id' => $instrumento->id,
            'note' => $nota ?: 'Dividendo de '.$instrumento->ticker,
        ]);
    }

    /** Captura de precio: una por instrumento y día (capturar otra vez el mismo día la reemplaza). */
    public function precio(Security $instrumento, string $precio, DateTimeInterface|string $fecha): SecurityPrice
    {
        $dia = $fecha instanceof DateTimeInterface ? $fecha->format('Y-m-d') : $fecha;

        return SecurityPrice::updateOrCreate(['security_id' => $instrumento->id, 'priced_on' => $dia], ['price' => $precio]);
    }

    // ---------- Cálculo ----------

    /**
     * Repasa las operaciones del instrumento en orden y guarda la ganancia realizada de cada venta.
     *
     * @return array{titulos: BigDecimal, costo: BigDecimal, realizada: int, comisiones: int, comprado: int, vendido: int}
     */
    public function recalcular(Security $instrumento, bool $guardar = true): array
    {
        $titulos = BigDecimal::zero();
        $costo = BigDecimal::zero(); // en centavos, con decimales
        $realizada = 0;
        $comisiones = 0;
        $comprado = 0;
        $vendido = 0;

        $operaciones = StockTrade::where('security_id', $instrumento->id)->orderBy('traded_on')->orderBy('id')->get();
        foreach ($operaciones as $op) {
            $q = BigDecimal::of($op->quantity);
            $bruto = $this->importe((string) $op->quantity, (string) $op->price);
            $comisiones += (int) $op->commission_cents;

            if ($op->side === 'buy') {
                $titulos = $titulos->plus($q);
                $costo = $costo->plus($bruto + (int) $op->commission_cents);
                $comprado += $bruto + (int) $op->commission_cents;
                $ganancia = null;
            } else {
                if ($q->isGreaterThan($titulos)) {
                    throw ValidationException::withMessages([
                        'quantity' => "No tienes tantos títulos de {$instrumento->ticker} al {$op->traded_on->format('d/m/Y')}.",
                    ]);
                }
                // Costo promedio de lo vendido: costo × (vendidos / tenías). Lo que queda conserva su promedio.
                $costoVendido = $costo->multipliedBy($q)->dividedBy($titulos, 6, RoundingMode::HALF_UP);
                $recibido = $bruto - (int) $op->commission_cents;
                $ganancia = $recibido - $costoVendido->toScale(0, RoundingMode::HALF_UP)->toInt();
                $realizada += $ganancia;
                $vendido += $recibido;
                $costo = $costo->minus($costoVendido);
                $titulos = $titulos->minus($q);
                if ($titulos->isZero()) {
                    $costo = BigDecimal::zero();
                }
            }

            if ($guardar && $op->realized_gain_cents !== $ganancia) {
                $op->realized_gain_cents = $ganancia;
                $op->saveQuietly();
            }
        }

        return compact('titulos', 'costo', 'realizada', 'comisiones', 'comprado', 'vendido');
    }

    /** Posiciones (con o sin títulos) y el resultado total del portafolio. */
    public function resumen(): array
    {
        $instrumentos = Security::with('latestPrice')->orderBy('ticker')->get();
        $dividendos = Transaction::where('type', 'dividend')->selectRaw('security_id, SUM(amount_cents) AS total')
            ->groupBy('security_id')->pluck('total', 'security_id');

        $posiciones = [];
        $tot = ['valor' => 0, 'costo' => 0, 'noRealizada' => 0, 'realizada' => 0, 'dividendos' => 0, 'comisiones' => 0, 'comprado' => 0, 'vendido' => 0];

        foreach ($instrumentos as $s) {
            $r = $this->recalcular($s, false);
            $precio = $s->latestPrice?->price;
            $costo = $r['costo']->toScale(0, RoundingMode::HALF_UP)->toInt();
            $tiene = $r['titulos']->isGreaterThan(0);
            // Sin precio capturado, la posición vale lo que costó
            $valor = $tiene ? ($precio !== null ? $this->importe((string) $r['titulos'], (string) $precio) : $costo) : 0;
            $div = (int) ($dividendos[$s->id] ?? 0);

            $posiciones[] = [
                'id' => $s->id,
                'ticker' => $s->ticker,
                'nombre' => $s->name,
                'tipo' => Security::TIPOS[$s->kind] ?? $s->kind,
                'kind' => $s->kind,
                'titulos' => $this->titulosTexto((string) $r['titulos']),
                'tieneTitulos' => $tiene,
                'costoPromedio' => $tiene ? (string) $r['costo']->dividedBy($r['titulos'], 4, RoundingMode::HALF_UP)->dividedBy(100, 4, RoundingMode::HALF_UP) : null,
                'costo' => $costo,
                'precio' => $precio !== null ? (string) $precio : null,
                'fechaPrecio' => $s->latestPrice?->priced_on?->toDateString(),
                'valor' => $valor,
                'noRealizada' => $tiene ? $valor - $costo : 0,
                'porcentaje' => $tiene && $costo > 0 ? $this->porcentaje($valor - $costo, $costo) : null,
                'realizada' => $r['realizada'],
                'dividendos' => $div,
                'comisiones' => $r['comisiones'],
            ];

            $tot['valor'] += $valor;
            $tot['costo'] += $costo;
            $tot['noRealizada'] += $tiene ? $valor - $costo : 0;
            $tot['realizada'] += $r['realizada'];
            $tot['dividendos'] += $div;
            $tot['comisiones'] += $r['comisiones'];
            $tot['comprado'] += $r['comprado'];
            $tot['vendido'] += $r['vendido'];
        }

        // Dividendos de instrumentos sin registrar (por si acaso)
        $tot['dividendos'] += (int) ($dividendos[''] ?? 0);
        $tot['resultado'] = $tot['noRealizada'] + $tot['realizada'] + $tot['dividendos'];
        $tot['porcentaje'] = $tot['comprado'] > 0 ? $this->porcentaje($tot['resultado'], $tot['comprado']) : null;

        // Activas primero (por valor), luego las que ya vendiste
        usort($posiciones, fn ($a, $b) => [$b['tieneTitulos'], $b['valor']] <=> [$a['tieneTitulos'], $a['valor']]);

        return ['posiciones' => $posiciones, 'total' => $tot];
    }

    /** Valor de mercado de lo que tienes (para el patrimonio, junto con el efectivo de la casa de bolsa). */
    public function valorPosiciones(): int
    {
        return $this->resumen()['total']['valor'];
    }

    // ---------- Ayudas ----------

    /** títulos × precio en centavos (redondeado). */
    public function importe(string $titulos, string $precio): int
    {
        return BigDecimal::of($titulos)->multipliedBy($precio)->multipliedBy(100)->toScale(0, RoundingMode::HALF_UP)->toInt();
    }

    /** "1.500000" → "1.5"; "10.000000" → "10". */
    public function titulosTexto(string $titulos): string
    {
        $texto = rtrim(rtrim((string) BigDecimal::of($titulos)->toScale(6), '0'), '.');

        return $texto === '' ? '0' : $texto;
    }

    /** Porcentaje con 2 decimales como texto ("12.34"). */
    private function porcentaje(int $parte, int $total): string
    {
        return (string) BigDecimal::of($parte)->multipliedBy(100)->dividedBy($total, 2, RoundingMode::HALF_UP);
    }

    /** Operaciones de un instrumento, la más reciente primero. */
    public function operaciones(Security $instrumento): Collection
    {
        return StockTrade::with('account')->where('security_id', $instrumento->id)
            ->orderByDesc('traded_on')->orderByDesc('id')->get();
    }
}
