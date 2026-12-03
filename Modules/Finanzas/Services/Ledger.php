<?php

namespace Modules\Finanzas\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\Transaction;

/**
 * El libro contable: única puerta para registrar movimientos. Todo pasa dentro de DB::transaction y, al terminar,
 * el saldo en caché (balance_cents) de cada cuenta tocada se recalcula como saldo inicial + suma de sus movimientos.
 *
 * Signos: entra +, sale −. Las deudas viven en negativo: un gasto con tarjeta la hace más negativa; pagarla la sube.
 *
 * Pago de tarjeta o crédito con intereses (p. ej. $1,000 de los que $120 son intereses): la transferencia mueve solo
 * el capital (−880 banco, +880 tarjeta) y los intereses salen del banco como gasto en la categoría Intereses (−120).
 * Así la transferencia sigue sin cambiar el patrimonio y los intereses sí cuentan como gasto.
 */
class Ledger
{
    /** Se editan desde la hoja de captura. */
    public const MANUALES = ['expense', 'income', 'transfer', 'interest', 'adjustment'];

    /** Se pueden borrar desde la lista (los dividendos también; las operaciones y los plazos, desde su pantalla). */
    public const BORRABLES = ['expense', 'income', 'transfer', 'interest', 'adjustment', 'dividend'];

    // ---------- Gastos, ingresos y rendimientos ----------

    public function gasto(Account $cuenta, int $centavos, Category $categoria, DateTimeInterface|string $fecha, ?string $nota = null): Transaction
    {
        $this->exigirPositivo($centavos);
        $this->exigirCategoria($categoria, 'expense');

        return $this->registrar($cuenta, 'expense', -$centavos, $fecha, ['category_id' => $categoria->id, 'note' => $nota]);
    }

    public function ingreso(Account $cuenta, int $centavos, Category $categoria, DateTimeInterface|string $fecha, ?string $nota = null): Transaction
    {
        $this->exigirPositivo($centavos);
        $this->exigirCategoria($categoria, 'income');

        return $this->registrar($cuenta, 'income', $centavos, $fecha, ['category_id' => $categoria->id, 'note' => $nota]);
    }

    /** Dinero que pagó una inversión o una cuenta a la vista. */
    public function rendimiento(Account $cuenta, int $centavos, DateTimeInterface|string $fecha, ?string $nota = null, array $extra = []): Transaction
    {
        return $this->registrar($cuenta, 'interest', $centavos, $fecha, $extra + ['note' => $nota]);
    }

    /**
     * Un movimiento de cualquier tipo con su signo ya puesto (inversiones a plazo, operaciones en bolsa, dividendos).
     * Los servicios de la Fase 4b lo usan; las pantallas usan los métodos de arriba.
     */
    public function registrar(Account $cuenta, string $tipo, int $centavos, DateTimeInterface|string $fecha, array $extra = []): Transaction
    {
        return DB::transaction(function () use ($cuenta, $tipo, $centavos, $fecha, $extra) {
            $movimiento = $this->nuevo($cuenta, $tipo, $centavos, $fecha, $extra);
            $this->recalcular($cuenta);

            return $movimiento;
        });
    }

    // ---------- Transferencias ----------

    /**
     * Mueve dinero de una cuenta a otra (también pagar la tarjeta o abonar al crédito). $intereses solo aplica si
     * el destino es una deuda: esa parte sale como gasto en "Intereses" en vez de bajar la deuda.
     *
     * @return string el transfer_group que une las filas
     */
    public function transferencia(Account $de, Account $a, int $centavos, DateTimeInterface|string $fecha, ?string $nota = null, int $intereses = 0, ?string $grupo = null): string
    {
        $this->exigirPositivo($centavos);
        if ($de->is($a)) {
            throw ValidationException::withMessages(['to_account_id' => 'Elige dos cuentas distintas.']);
        }
        if ($intereses < 0 || $intereses >= $centavos) {
            throw ValidationException::withMessages(['interest' => 'Los intereses tienen que ser menos que el pago.']);
        }
        if ($intereses > 0 && ! $a->isDebt()) {
            throw ValidationException::withMessages(['interest' => 'Solo un pago de tarjeta o crédito lleva intereses.']);
        }

        $grupo ??= (string) Str::uuid();
        $capital = $centavos - $intereses;

        DB::transaction(function () use ($de, $a, $capital, $intereses, $fecha, $nota, $grupo) {
            $this->nuevo($de, 'transfer', -$capital, $fecha, ['transfer_group' => $grupo, 'note' => $nota]);
            $this->nuevo($a, 'transfer', $capital, $fecha, ['transfer_group' => $grupo, 'note' => $nota]);
            if ($intereses > 0) {
                $this->nuevo($de, 'expense', -$intereses, $fecha, [
                    'transfer_group' => $grupo,
                    'category_id' => $this->categoriaIntereses($de)->id,
                    'note' => $nota ?: 'Intereses de '.$a->name,
                ]);
            }
            $this->recalcular($de, $a);
        });

        return $grupo;
    }

    /** Las filas de una transferencia (las 2 del dinero y, si hubo, la de intereses). */
    public function grupo(string $grupo)
    {
        return Transaction::where('transfer_group', $grupo)->orderBy('id')->get();
    }

    // ---------- Conciliar ----------

    /**
     * Escribes el saldo real (el que ves en tu banco) y la diferencia se registra sola: como rendimiento en las cuentas
     * a la vista, como ajuste en las demás. Devuelve el movimiento, o null si ya cuadraba.
     */
    public function conciliar(Account $cuenta, int $saldoReal, DateTimeInterface|string $fecha, ?string $nota = null): ?Transaction
    {
        return DB::transaction(function () use ($cuenta, $saldoReal, $fecha, $nota) {
            $this->recalcular($cuenta);
            $diferencia = $saldoReal - $cuenta->balance_cents;
            if ($diferencia === 0) {
                return null;
            }
            $tipo = $cuenta->kind === 'demand_yield' ? 'interest' : 'adjustment';

            return $this->registrar($cuenta, $tipo, $diferencia, $fecha, ['note' => $nota ?: 'Conciliación de saldo']);
        });
    }

    // ---------- Editar y borrar ----------

    /** Edita un gasto, ingreso, rendimiento o ajuste (no transferencias: esas se rehacen con rehacerTransferencia). */
    public function actualizar(Transaction $movimiento, Account $cuenta, int $centavos, ?Category $categoria, DateTimeInterface|string $fecha, ?string $nota): Transaction
    {
        if (! in_array($movimiento->type, ['expense', 'income', 'interest', 'adjustment'], true) || $movimiento->transfer_group || $movimiento->term_deposit_id) {
            throw ValidationException::withMessages(['type' => 'Ese movimiento no se edita aquí.']);
        }
        $this->exigirPositivo($centavos);
        if (in_array($movimiento->type, ['expense', 'income'], true)) {
            $this->exigirCategoria($categoria, $movimiento->type);
        }

        return DB::transaction(function () use ($movimiento, $cuenta, $centavos, $categoria, $fecha, $nota) {
            $anterior = $movimiento->account;
            $signo = $movimiento->type === 'expense' || ($movimiento->type === 'adjustment' && $movimiento->amount_cents < 0) ? -1 : 1;
            $movimiento->fill([
                'account_id' => $cuenta->id,
                'amount_cents' => $signo * $centavos,
                'category_id' => in_array($movimiento->type, ['expense', 'income'], true) ? $categoria->id : null,
                'occurred_on' => $this->dia($fecha),
                'note' => $nota,
            ])->save();
            $this->recalcular($anterior, $cuenta);

            return $movimiento;
        });
    }

    /** Cambia una transferencia: borra sus filas y las vuelve a crear con el mismo grupo. */
    public function rehacerTransferencia(string $grupo, Account $de, Account $a, int $centavos, DateTimeInterface|string $fecha, ?string $nota = null, int $intereses = 0): string
    {
        return DB::transaction(function () use ($grupo, $de, $a, $centavos, $fecha, $nota, $intereses) {
            $this->borrarGrupo($grupo, true);

            return $this->transferencia($de, $a, $centavos, $fecha, $nota, $intereses, $grupo);
        });
    }

    /** Borra (suave) un movimiento; si es parte de una transferencia, borra todo el grupo. */
    public function borrar(Transaction $movimiento): void
    {
        if (! in_array($movimiento->type, self::BORRABLES, true) || $movimiento->term_deposit_id) {
            throw ValidationException::withMessages(['type' => 'Ese movimiento viene de una inversión o de la bolsa: se cambia desde ahí.']);
        }
        if ($movimiento->transfer_group) {
            $this->borrarGrupo($movimiento->transfer_group);

            return;
        }
        DB::transaction(function () use ($movimiento) {
            $movimiento->delete();
            $this->recalcular($movimiento->account);
        });
    }

    /** Recupera lo borrado (aviso "Deshacer"). */
    public function restaurar(Transaction $movimiento): void
    {
        DB::transaction(function () use ($movimiento) {
            $filas = $movimiento->transfer_group
                ? Transaction::onlyTrashed()->where('transfer_group', $movimiento->transfer_group)->get()
                : collect([$movimiento]);
            $filas->each->restore();
            $this->recalcular(...$filas->map->account->unique('id')->all());
        });
    }

    public function borrarGrupo(string $grupo, bool $definitivo = false): void
    {
        DB::transaction(function () use ($grupo, $definitivo) {
            $filas = Transaction::where('transfer_group', $grupo)->get();
            $cuentas = $filas->map->account->unique('id')->all();
            $filas->each(fn (Transaction $t) => $definitivo ? $t->forceDelete() : $t->delete());
            $this->recalcular(...$cuentas);
        });
    }

    // ---------- Saldos ----------

    /** Saldo real de la cuenta (saldo inicial + movimientos), sin la caché. */
    public function saldo(Account $cuenta): int
    {
        return (int) $cuenta->opening_balance_cents + (int) Transaction::withoutGlobalScope('user')
            ->where('account_id', $cuenta->id)->sum('amount_cents');
    }

    /** Pone balance_cents = saldo real en cada cuenta dada. */
    public function recalcular(?Account ...$cuentas): void
    {
        foreach (array_filter($cuentas) as $cuenta) {
            $cuenta->balance_cents = $this->saldo($cuenta);
            $cuenta->saveQuietly();
        }
    }

    // ---------- Ayudas ----------

    private function nuevo(Account $cuenta, string $tipo, int $centavos, DateTimeInterface|string $fecha, array $extra): Transaction
    {
        $movimiento = new Transaction($extra + [
            'account_id' => $cuenta->id,
            'type' => $tipo,
            'amount_cents' => $centavos,
            'occurred_on' => $this->dia($fecha),
        ]);
        $movimiento->user_id = $cuenta->user_id;
        $movimiento->save();

        return $movimiento;
    }

    private function dia(DateTimeInterface|string $fecha): string
    {
        return $fecha instanceof DateTimeInterface ? $fecha->format('Y-m-d') : CarbonImmutable::parse($fecha)->toDateString();
    }

    private function exigirPositivo(int $centavos): void
    {
        if ($centavos <= 0) {
            throw ValidationException::withMessages(['amount' => 'Escribe un monto mayor a cero.']);
        }
    }

    private function exigirCategoria(?Category $categoria, string $tipo): void
    {
        if (! $categoria || $categoria->type !== $tipo) {
            throw ValidationException::withMessages(['category_id' => $tipo === 'expense' ? 'Elige una categoría de gasto.' : 'Elige una categoría de ingreso.']);
        }
    }

    /** La categoría "Intereses" del dueño de la cuenta (la crea si la borró). */
    public function categoriaIntereses(Account $cuenta): Category
    {
        $categoria = Category::deUsuario($cuenta->user_id)->where('type', 'expense')->where('name', 'Intereses')->first();
        if (! $categoria) {
            $categoria = new Category(['type' => 'expense', 'name' => 'Intereses', 'icon' => '💳', 'color' => '#C2483F', 'position' => 99]);
            $categoria->user_id = $cuenta->user_id;
            $categoria->save();
        }

        return $categoria;
    }
}
