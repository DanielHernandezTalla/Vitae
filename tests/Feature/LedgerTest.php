<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Dinero;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\Transaction;
use Modules\Finanzas\Services\Ledger;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** El libro contable: cada saldo = saldo inicial + movimientos, y el patrimonio solo cambia por gastos e ingresos. */
class LedgerTest extends TestCase
{
    use DatabaseTransactions;

    private Ledger $ledger;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ledger = app(Ledger::class);
        $this->usuario = $this->usuarioCon('finanzas');
        $this->actingAs($this->usuario);
    }

    private function cuenta(string $tipo, int $inicial = 0, array $extra = []): Account
    {
        $cuenta = Account::create($extra + [
            'name' => Account::TIPOS[$tipo], 'kind' => $tipo, 'opening_balance_cents' => $inicial, 'opened_on' => '2026-12-01',
        ]);
        $this->ledger->recalcular($cuenta);

        return $cuenta->fresh();
    }

    private function categoria(string $nombre, string $tipo = 'expense'): Category
    {
        return Category::where('type', $tipo)->where('name', $nombre)->firstOrFail();
    }

    private function patrimonio(): int
    {
        return (int) Account::sum('balance_cents');
    }

    private function cuadra(Account ...$cuentas): void
    {
        foreach ($cuentas as $cuenta) {
            $cuenta->refresh();
            $suma = (int) Transaction::where('account_id', $cuenta->id)->sum('amount_cents');
            $this->assertSame($cuenta->opening_balance_cents + $suma, $cuenta->balance_cents, "Saldo de {$cuenta->name}");
        }
    }

    #[Test]
    public function tenia_50_gaste_1_me_quedan_49(): void
    {
        $banco = $this->cuenta('bank', 5000);

        $this->ledger->gasto($banco, 100, $this->categoria('Comida'), '2026-12-02', 'Café');

        $this->assertSame(4900, $banco->fresh()->balance_cents);
        $this->cuadra($banco);
    }

    #[Test]
    public function un_ingreso_suma_al_saldo(): void
    {
        $banco = $this->cuenta('bank', 1000);

        $this->ledger->ingreso($banco, 2500000, $this->categoria('Sueldo', 'income'), '2026-12-02');

        $this->assertSame(2501000, $banco->fresh()->balance_cents);
        $this->cuadra($banco);
    }

    #[Test]
    public function un_gasto_con_tarjeta_aumenta_la_deuda_y_no_toca_el_banco(): void
    {
        $banco = $this->cuenta('bank', 100000);
        $tarjeta = $this->cuenta('credit_card', -20000, ['credit_limit_cents' => 1000000]);

        $this->ledger->gasto($tarjeta, 35000, $this->categoria('Súper'), '2026-12-02');

        $this->assertSame(-55000, $tarjeta->fresh()->balance_cents, 'Ahora se deben $550');
        $this->assertSame(100000, $banco->fresh()->balance_cents);
        $this->cuadra($banco, $tarjeta);
    }

    #[Test]
    public function una_transferencia_no_cambia_el_patrimonio(): void
    {
        $banco = $this->cuenta('bank', 100000);
        $bolsa = $this->cuenta('brokerage');
        $antes = $this->patrimonio();

        $grupo = $this->ledger->transferencia($banco, $bolsa, 40000, '2026-12-02');

        $this->assertSame(60000, $banco->fresh()->balance_cents);
        $this->assertSame(40000, $bolsa->fresh()->balance_cents);
        $this->assertSame($antes, $this->patrimonio());
        $this->assertCount(2, $this->ledger->grupo($grupo));
        $this->assertSame(0, (int) Transaction::where('transfer_group', $grupo)->sum('amount_cents'));
        $this->cuadra($banco, $bolsa);
    }

    #[Test]
    public function pagar_la_tarjeta_con_intereses_solo_baja_el_patrimonio_por_los_intereses(): void
    {
        $banco = $this->cuenta('bank', 500000);
        $tarjeta = $this->cuenta('credit_card', -150000);
        $antes = $this->patrimonio();

        // Pago $1,000 de los que $120 son intereses
        $grupo = $this->ledger->transferencia($banco, $tarjeta, 100000, '2026-12-02', null, 12000);

        $this->assertSame(400000, $banco->fresh()->balance_cents, 'Del banco sale el pago completo');
        $this->assertSame(-62000, $tarjeta->fresh()->balance_cents, 'La deuda baja solo por el capital ($880)');
        $this->assertSame($antes - 12000, $this->patrimonio(), 'El patrimonio baja solo por los intereses');

        $intereses = Transaction::where('transfer_group', $grupo)->where('type', 'expense')->sole();
        $this->assertSame(-12000, $intereses->amount_cents);
        $this->assertSame('Intereses', $intereses->category->name, 'Los intereses cuentan como gasto');
        $this->cuadra($banco, $tarjeta);
    }

    #[Test]
    public function solo_un_pago_de_deuda_lleva_intereses(): void
    {
        $banco = $this->cuenta('bank', 500000);
        $efectivo = $this->cuenta('cash');

        $this->expectException(ValidationException::class);
        $this->ledger->transferencia($banco, $efectivo, 10000, '2026-12-02', null, 500);
    }

    #[Test]
    public function conciliar_deja_la_cuenta_igual_al_saldo_real(): void
    {
        $vista = $this->cuenta('demand_yield', 1000000);
        $banco = $this->cuenta('bank', 50000);

        $rendimiento = $this->ledger->conciliar($vista, 1004321, '2026-12-02');
        $ajuste = $this->ledger->conciliar($banco, 48000, '2026-12-02');

        $this->assertSame(1004321, $vista->fresh()->balance_cents);
        $this->assertSame('interest', $rendimiento->type, 'En una cuenta a la vista la diferencia es rendimiento');
        $this->assertSame(4321, $rendimiento->amount_cents);
        $this->assertSame(48000, $banco->fresh()->balance_cents);
        $this->assertSame('adjustment', $ajuste->type);
        $this->assertSame(-2000, $ajuste->amount_cents);
        $this->assertNull($this->ledger->conciliar($banco, 48000, '2026-12-02'), 'Si ya cuadra no registra nada');
        $this->cuadra($vista, $banco);
    }

    #[Test]
    public function editar_un_gasto_de_cuenta_recalcula_las_dos(): void
    {
        $banco = $this->cuenta('bank', 100000);
        $efectivo = $this->cuenta('cash', 20000);
        $gasto = $this->ledger->gasto($banco, 5000, $this->categoria('Comida'), '2026-12-02');

        $this->ledger->actualizar($gasto, $efectivo, 7000, $this->categoria('Súper'), '2026-12-01', 'Mercado');

        $this->assertSame(100000, $banco->fresh()->balance_cents);
        $this->assertSame(13000, $efectivo->fresh()->balance_cents);
        $this->assertSame(-7000, $gasto->fresh()->amount_cents);
        $this->cuadra($banco, $efectivo);
    }

    #[Test]
    public function borrar_una_transferencia_borra_todo_el_grupo_y_se_puede_deshacer(): void
    {
        $banco = $this->cuenta('bank', 500000);
        $tarjeta = $this->cuenta('credit_card', -150000);
        $grupo = $this->ledger->transferencia($banco, $tarjeta, 100000, '2026-12-02', null, 12000);

        $this->ledger->borrar(Transaction::where('transfer_group', $grupo)->first());

        $this->assertSame(500000, $banco->fresh()->balance_cents);
        $this->assertSame(-150000, $tarjeta->fresh()->balance_cents);
        $this->assertSame(0, Transaction::where('transfer_group', $grupo)->count());

        $this->ledger->restaurar(Transaction::onlyTrashed()->where('transfer_group', $grupo)->first());

        $this->assertSame(3, Transaction::where('transfer_group', $grupo)->count());
        $this->assertSame(400000, $banco->fresh()->balance_cents);
        $this->cuadra($banco, $tarjeta);
    }

    #[Test]
    public function rehacer_una_transferencia_conserva_el_grupo(): void
    {
        $banco = $this->cuenta('bank', 500000);
        $efectivo = $this->cuenta('cash');
        $grupo = $this->ledger->transferencia($banco, $efectivo, 30000, '2026-12-02');

        $this->ledger->rehacerTransferencia($grupo, $banco, $efectivo, 45000, '2026-12-02', 'Cajero');

        $this->assertSame(455000, $banco->fresh()->balance_cents);
        $this->assertSame(45000, $efectivo->fresh()->balance_cents);
        $this->assertSame(2, Transaction::withTrashed()->where('transfer_group', $grupo)->count());
        $this->cuadra($banco, $efectivo);
    }

    #[Test]
    public function el_dinero_se_lee_en_centavos_sin_float(): void
    {
        $this->assertSame(125050, Dinero::aCentavos('1,250.50'));
        $this->assertSame(125050, Dinero::aCentavos('$1250.5'));
        $this->assertSame(10, Dinero::aCentavos('0.1'));
        $this->assertSame(1, Dinero::aCentavos('0.005'));
        $this->assertNull(Dinero::aCentavos('doce'));
        $this->assertSame('$1,250.50', Dinero::formato(125050));
        $this->assertSame('−$80.00', Dinero::formato(-8000));
        $this->assertSame('+$0.05', Dinero::formato(5, true));
    }
}
