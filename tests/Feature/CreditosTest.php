<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Services\Creditos;
use Modules\Finanzas\Services\Ledger;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Crédito personal con tabla de pagos: datos del crédito, pagos con intereses, siguiente pago y la pantalla. */
class CreditosTest extends TestCase
{
    use DatabaseTransactions;

    private Ledger $ledger;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $ahora = CarbonImmutable::parse('2026-12-10 18:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
        $this->ledger = app(Ledger::class);
        $this->usuario = $this->usuarioCon('finanzas');
        $this->actingAs($this->usuario);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function banco(int $saldo = 10_000_00): Account
    {
        $cuenta = Account::create(['name' => 'Nómina', 'kind' => 'bank', 'opening_balance_cents' => $saldo, 'opened_on' => '2026-05-01']);
        $this->ledger->recalcular($cuenta);

        return $cuenta->fresh();
    }

    /** El préstamo del Excel: $163,930 al 2.999 % mensual, quincenas de $2,970.82 desde el 15 de mayo. */
    private function prestamo(array $extra = []): Account
    {
        $cuenta = Account::create($extra + [
            'name' => 'Préstamo HSBC', 'kind' => 'loan', 'opening_balance_cents' => -163_930_00, 'opened_on' => '2026-05-01',
            'loan_original_cents' => 163_930_00, 'loan_monthly_payment_cents' => 2_970_82, 'loan_monthly_rate' => '2.999',
            'loan_frequency' => 'biweekly', 'loan_payments' => 120, 'loan_first_payment_on' => '2026-05-15',
        ]);
        $this->ledger->recalcular($cuenta);

        return $cuenta->fresh();
    }

    #[Test]
    public function se_crea_desde_la_pantalla_con_tasa_frecuencia_y_primer_pago(): void
    {
        $this->post(route('finanzas.cuentas.store'), [
            'name' => 'Préstamo', 'kind' => 'loan', 'opening_balance' => '163,930.00', 'opened_on' => '2026-05-01',
            'loan_original' => '163930', 'loan_monthly_payment' => '2970.82', 'loan_monthly_rate' => '2.999',
            'loan_frequency' => 'biweekly', 'loan_payments' => '120', 'loan_first_payment_on' => '2026-05-15',
        ])->assertRedirect();

        $cuenta = Account::where('name', 'Préstamo')->firstOrFail();
        $this->assertSame(-163_930_00, $cuenta->balance_cents);
        $this->assertSame('2.9990', $cuenta->loan_monthly_rate);
        $this->assertSame('biweekly', $cuenta->loan_frequency);
        $this->assertSame(120, $cuenta->loan_payments);
        $this->assertSame('2026-05-15', $cuenta->loan_first_payment_on->toDateString());
    }

    #[Test]
    public function la_tasa_se_valida_y_en_otra_cuenta_no_se_guarda(): void
    {
        $this->post(route('finanzas.cuentas.store'), [
            'name' => 'Mal', 'kind' => 'loan', 'opened_on' => '2026-05-01', 'loan_monthly_rate' => 'dos',
        ])->assertSessionHasErrors('loan_monthly_rate');

        $this->post(route('finanzas.cuentas.store'), [
            'name' => 'Banco', 'kind' => 'bank', 'opened_on' => '2026-05-01', 'loan_monthly_rate' => '2.5', 'loan_frequency' => 'monthly',
        ])->assertRedirect();
        $banco = Account::where('name', 'Banco')->firstOrFail();
        $this->assertNull($banco->loan_monthly_rate);
        $this->assertNull($banco->loan_frequency);
    }

    #[Test]
    public function un_pago_con_intereses_baja_la_deuda_solo_por_el_capital(): void
    {
        $banco = $this->banco();
        $prestamo = $this->prestamo();

        // 15 de mayo: pagó 2,458.18, de los que 1,259.10 fueron intereses (estado de cuenta)
        $this->ledger->transferencia($banco, $prestamo, 2_458_18, '2026-05-15', null, 1_259_10);

        $resumen = app(Creditos::class)->resumen($prestamo->fresh());
        $this->assertSame(163_930_00 - 1_199_08, $resumen['debes']);
        $this->assertSame(1, $resumen['pagosHechos']);
        $this->assertSame(1_259_10, $resumen['interesesPagados']);
        $this->assertSame(['fecha' => '2026-05-15', 'tipo' => 'pago', 'pago' => 2_458_18, 'interes' => 1_259_10, 'capital' => 1_199_08, 'saldo' => 162_730_92],
            array_intersect_key($resumen['historial'][0], array_flip(['fecha', 'tipo', 'pago', 'interes', 'capital', 'saldo'])));
        $this->assertSame(10_000_00 - 2_458_18, $banco->fresh()->balance_cents);
    }

    #[Test]
    public function el_siguiente_pago_es_la_quincena_despues_del_ultimo_pago(): void
    {
        $banco = $this->banco(100_000_00);
        $prestamo = $this->prestamo();
        $creditos = app(Creditos::class);

        $this->assertSame('2026-05-15', $creditos->resumen($prestamo)['proximo']['fecha'], 'Sin pagos: el primero');

        $this->ledger->transferencia($banco, $prestamo, 2_970_82, '2026-11-29', null, 2_000_00);  // un día antes del 30
        $resumen = $creditos->resumen($prestamo->fresh());
        $this->assertSame('2026-12-15', $resumen['proximo']['fecha']);
        $this->assertFalse($resumen['proximo']['atrasado']);

        // Un abono a capital entre quincenas no se salta el siguiente pago
        $this->ledger->transferencia($banco, $prestamo, 1_000_00, '2026-12-05');
        $this->assertSame('2026-12-15', $creditos->resumen($prestamo->fresh())['proximo']['fecha']);
    }

    #[Test]
    public function el_pago_sugerido_lleva_el_interes_de_la_quincena(): void
    {
        $prestamo = $this->prestamo(['opening_balance_cents' => -152_692_45]);

        $sugerido = app(Creditos::class)->resumen($prestamo)['sugerido'];

        $this->assertSame(['monto' => 2_970_82, 'interes' => 2_289_62], $sugerido);
    }

    #[Test]
    public function la_pantalla_muestra_la_tabla_de_pagos(): void
    {
        $banco = $this->banco();
        $prestamo = $this->prestamo();
        $this->ledger->transferencia($banco, $prestamo, 2_458_18, '2026-05-15', null, 1_259_10);

        $this->get(route('finanzas.cuentas.show', $prestamo))
            ->assertOk()
            ->assertSee('Próximo pago')
            ->assertSee('Tabla de pagos')
            ->assertSee('Siguientes pagos')
            ->assertSee('2.999%', false)
            ->assertSee('1,259.10');
    }

    #[Test]
    public function sin_datos_de_tabla_invita_a_completarlos(): void
    {
        $prestamo = Account::create(['name' => 'Préstamo viejo', 'kind' => 'loan', 'opening_balance_cents' => -5_000_00, 'opened_on' => '2026-01-01']);
        $this->ledger->recalcular($prestamo);

        $this->get(route('finanzas.cuentas.show', $prestamo))
            ->assertOk()
            ->assertSee('para ver tu tabla de pagos')
            ->assertDontSee('Próximo pago');
    }

    #[Test]
    public function con_lo_que_debes_segun_el_banco_salen_capital_e_intereses(): void
    {
        $banco = $this->banco();
        $prestamo = $this->prestamo();

        $this->postJson(route('finanzas.transferencias.store'), [
            'from_account_id' => $banco->id, 'to_account_id' => $prestamo->id, 'amount' => '2,458.18',
            'debt_after' => '162,730.92', 'interest' => '999', 'occurred_on' => '2026-05-15',
        ])->assertCreated()->assertJsonPath('mensaje', 'Pago guardado. Capital $1,199.08 · intereses $1,259.10.');

        $this->assertSame(-162_730_92, $prestamo->fresh()->balance_cents);
        $this->assertSame(1_259_10, app(Creditos::class)->resumen($prestamo->fresh())['interesesPagados']);
    }

    #[Test]
    public function al_editar_con_el_saldo_del_banco_no_cuenta_el_mismo_pago(): void
    {
        $banco = $this->banco();
        $prestamo = $this->prestamo();
        $grupo = $this->ledger->transferencia($banco, $prestamo, 2_458_18, '2026-05-15', null, 1_000_00);

        $this->putJson(route('finanzas.transferencias.update', $grupo), [
            'from_account_id' => $banco->id, 'to_account_id' => $prestamo->id, 'amount' => '2458.18',
            'debt_after' => '162730.92', 'occurred_on' => '2026-05-15',
        ])->assertOk();

        $this->assertSame(-162_730_92, $prestamo->fresh()->balance_cents);
    }

    #[Test]
    public function un_saldo_del_banco_que_no_cuadra_se_rechaza(): void
    {
        $banco = $this->banco();
        $prestamo = $this->prestamo();
        $cuerpo = ['from_account_id' => $banco->id, 'to_account_id' => $prestamo->id, 'amount' => '2458.18', 'occurred_on' => '2026-05-15'];

        $this->postJson(route('finanzas.transferencias.store'), $cuerpo + ['debt_after' => '163930'])->assertJsonValidationErrors('debt_after');
        $this->postJson(route('finanzas.transferencias.store'), $cuerpo + ['debt_after' => '150000'])->assertJsonValidationErrors('debt_after');
        $this->assertSame(-163_930_00, $prestamo->fresh()->balance_cents);
    }

    #[Test]
    public function el_simulador_dice_cuanto_te_ahorras(): void
    {
        $prestamo = $this->prestamo(['opening_balance_cents' => -152_692_45, 'loan_first_payment_on' => '2026-12-15']);

        $cada = $this->getJson(route('finanzas.cuentas.simular', [$prestamo, 'extra' => '1000', 'modo' => 'cada']))->assertOk()->json();
        $this->assertSame(99, $cada['actual']['pagos']);
        $this->assertSame('2031-01-15', $cada['actual']['termina']);
        $this->assertLessThan(99, $cada['con']['pagos']);
        $this->assertGreaterThan(0, $cada['ahorroIntereses']);
        $this->assertSame($cada['actual']['intereses'] - $cada['con']['intereses'], $cada['ahorroIntereses']);

        $una = $this->getJson(route('finanzas.cuentas.simular', [$prestamo, 'extra' => '1000', 'modo' => 'una']))->assertOk()->json();
        $this->assertGreaterThan(0, $una['ahorroIntereses']);
        $this->assertLessThan($cada['ahorroIntereses'], $una['ahorroIntereses']);

        $this->getJson(route('finanzas.cuentas.simular', [$prestamo, 'extra' => 'mil', 'modo' => 'una']))->assertJsonValidationErrors('extra');
    }

    #[Test]
    public function otro_usuario_no_ve_el_credito(): void
    {
        $prestamo = $this->prestamo();

        $this->actingAs($this->usuarioCon('finanzas'))
            ->get(route('finanzas.cuentas.show', $prestamo))
            ->assertNotFound();
        $this->getJson(route('finanzas.cuentas.simular', [$prestamo, 'extra' => '1000', 'modo' => 'una']))->assertNotFound();
    }
}
