<?php

namespace Modules\Finanzas\Services;

use App\Support\Dinero;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\AccountPocket;

/**
 * Apartados de una cuenta. Reglas (docs/spec.md, "Rediseño móvil"):
 * - solo en efectivo, banco o inversión a la vista;
 * - nunca se aparta más de lo disponible (saldo − apartados) ni se regresa más de lo que tiene el apartado;
 * - no se gasta desde un apartado: un gasto, una transferencia o Cuadrar no pueden dejar el saldo por debajo de lo apartado;
 * - borrar un apartado regresa su dinero al disponible (el saldo no cambia).
 */
class Apartados
{
    public const TIPOS = ['cash', 'bank', 'demand_yield'];

    public const ICONOS = ['piggy-bank', 'shield', 'plane', 'gift', 'house', 'car', 'graduation-cap', 'heart-pulse', 'wallet', 'sparkles'];

    public function admite(Account $cuenta): bool
    {
        return in_array($cuenta->kind, self::TIPOS, true);
    }

    public function apartado(Account $cuenta): int
    {
        return (int) AccountPocket::where('account_id', $cuenta->id)->sum('amount_cents');
    }

    public function disponible(Account $cuenta): int
    {
        return (int) $cuenta->balance_cents - $this->apartado($cuenta);
    }

    public function crear(Account $cuenta, string $nombre, ?string $icono, int $centavos): AccountPocket
    {
        if (! $this->admite($cuenta)) {
            throw ValidationException::withMessages(['account' => 'Los apartados son para cuentas de efectivo, banco o inversión a la vista.']);
        }

        return DB::transaction(function () use ($cuenta, $nombre, $icono, $centavos) {
            $cuenta = Account::whereKey($cuenta->id)->lockForUpdate()->firstOrFail();
            $this->alcanza($cuenta, $centavos);

            return AccountPocket::create([
                'account_id' => $cuenta->id,
                'name' => trim($nombre),
                'icon' => $icono,
                'amount_cents' => $centavos,
                'position' => (int) AccountPocket::where('account_id', $cuenta->id)->max('position') + 1,
            ]);
        });
    }

    /** Pasa dinero del disponible al apartado. */
    public function apartar(AccountPocket $apartado, int $centavos): AccountPocket
    {
        return DB::transaction(function () use ($apartado, $centavos) {
            $cuenta = Account::whereKey($apartado->account_id)->lockForUpdate()->firstOrFail();
            $this->alcanza($cuenta, $centavos);
            $apartado->increment('amount_cents', $centavos);

            return $apartado->fresh();
        });
    }

    /** Regresa dinero del apartado al disponible. */
    public function regresar(AccountPocket $apartado, int $centavos): AccountPocket
    {
        return DB::transaction(function () use ($apartado, $centavos) {
            Account::whereKey($apartado->account_id)->lockForUpdate()->firstOrFail();
            $apartado = AccountPocket::whereKey($apartado->id)->firstOrFail();
            if ($centavos > $apartado->amount_cents) {
                throw ValidationException::withMessages([
                    'amount' => 'En '.$apartado->name.' solo hay '.Dinero::formato($apartado->amount_cents).'.',
                ]);
            }
            $apartado->decrement('amount_cents', $centavos);

            return $apartado->fresh();
        });
    }

    /** Antes de un gasto o una transferencia que sale de la cuenta: no puede tocar lo apartado. */
    public function asegurarSalida(Account $cuenta, int $centavos): void
    {
        if (! $this->admite($cuenta)) {
            return;
        }
        $apartado = $this->apartado($cuenta);
        if ($apartado > 0 && $centavos > $this->disponible($cuenta)) {
            throw ValidationException::withMessages([
                'amount' => 'Solo hay '.Dinero::formato(max(0, $this->disponible($cuenta))).' libres en '.$cuenta->name.'. Regresa dinero de un apartado.',
            ]);
        }
    }

    /** Cuadrar: el saldo real no puede quedar por debajo de lo apartado. */
    public function asegurarSaldo(Account $cuenta, int $saldo): void
    {
        $apartado = $this->admite($cuenta) ? $this->apartado($cuenta) : 0;
        if ($saldo < $apartado) {
            throw ValidationException::withMessages([
                'balance' => 'Tienes '.Dinero::formato($apartado).' en apartados. Regresa dinero de un apartado antes de cuadrar por debajo de eso.',
            ]);
        }
    }

    /** @return array{admite: bool, apartado: int, disponible: int, lista: list<array>} */
    public function json(Account $cuenta): array
    {
        $lista = $this->admite($cuenta)
            ? AccountPocket::where('account_id', $cuenta->id)->orderBy('position')->orderBy('id')->get()->map(fn ($a) => $this->apartadoJson($a))->values()->all()
            : [];
        $apartado = array_sum(array_column($lista, 'monto'));

        return [
            'admite' => $this->admite($cuenta),
            'saldo' => (int) $cuenta->balance_cents,
            'apartado' => $apartado,
            'disponible' => (int) $cuenta->balance_cents - $apartado,
            'lista' => $lista,
        ];
    }

    public function apartadoJson(AccountPocket $a): array
    {
        return ['id' => $a->id, 'nombre' => $a->name, 'icono' => $a->icon ?? 'piggy-bank', 'monto' => (int) $a->amount_cents];
    }

    private function alcanza(Account $cuenta, int $centavos): void
    {
        $libre = $this->disponible($cuenta);
        if ($centavos > $libre) {
            throw ValidationException::withMessages([
                'amount' => 'No alcanza: hay '.Dinero::formato(max(0, $libre)).' disponibles en '.$cuenta->name.'.',
            ]);
        }
    }
}
