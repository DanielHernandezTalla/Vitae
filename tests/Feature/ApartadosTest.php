<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\AccountPocket;
use Modules\Finanzas\Entities\Category;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Apartados (Rediseño móvil, fase R3): separan dinero dentro de una cuenta sin mover el saldo. */
class ApartadosTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $ahora = CarbonImmutable::parse('2026-12-03 05:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cuenta(string $tipo = 'bank', string $saldo = '10,000'): Account
    {
        $this->post('/finanzas/cuentas', ['name' => 'Ahorro', 'kind' => $tipo, 'opening_balance' => $saldo, 'opened_on' => '2026-12-01'])->assertRedirect();

        return Account::latest('id')->firstOrFail();
    }

    private function apartar(Account $cuenta, string $nombre, string $monto)
    {
        return $this->postJson("/finanzas/cuentas/{$cuenta->id}/apartados", ['name' => $nombre, 'icon' => 'plane', 'amount' => $monto]);
    }

    #[Test]
    public function crear_apartar_y_regresar_sin_mover_el_saldo(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $cuenta = $this->cuenta();

        $this->apartar($cuenta, 'Vacaciones', '3,000')->assertCreated()
            ->assertJsonPath('apartados.apartado', 300000)
            ->assertJsonPath('apartados.disponible', 700000)
            ->assertJsonPath('apartados.lista.0.nombre', 'Vacaciones');
        $apartado = AccountPocket::firstOrFail();

        $this->postJson("/finanzas/apartados/{$apartado->id}/mover", ['amount' => '500', 'direction' => 'apartar'])->assertOk()
            ->assertJsonPath('apartados.lista.0.monto', 350000);
        $this->postJson("/finanzas/apartados/{$apartado->id}/mover", ['amount' => '1,000', 'direction' => 'regresar'])->assertOk()
            ->assertJsonPath('apartados.disponible', 750000);

        $this->assertSame(1000000, $cuenta->fresh()->balance_cents, 'El saldo nunca cambia');
        $this->assertSame(0, $cuenta->transactions()->where('type', '!=', 'opening')->count(), 'Apartar no crea movimientos');
    }

    #[Test]
    public function nunca_se_aparta_mas_de_lo_disponible_ni_se_regresa_mas_de_lo_que_hay(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $cuenta = $this->cuenta();

        $this->apartar($cuenta, 'Fondo', '8,000')->assertCreated();
        $this->apartar($cuenta, 'Viaje', '2,000.01')->assertUnprocessable()->assertJsonValidationErrors('amount');
        $apartado = AccountPocket::firstOrFail();
        $this->postJson("/finanzas/apartados/{$apartado->id}/mover", ['amount' => '2,000.01', 'direction' => 'apartar'])->assertUnprocessable();
        $this->postJson("/finanzas/apartados/{$apartado->id}/mover", ['amount' => '8,000.01', 'direction' => 'regresar'])->assertUnprocessable();
        $this->postJson("/finanzas/apartados/{$apartado->id}/mover", ['amount' => '0', 'direction' => 'regresar'])->assertUnprocessable();

        $this->assertSame(800000, $apartado->fresh()->amount_cents);
    }

    #[Test]
    public function un_gasto_una_transferencia_o_cuadrar_no_tocan_lo_apartado(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $cuenta = $this->cuenta();
        $otra = Account::create(['name' => 'Efectivo', 'kind' => 'cash', 'opened_on' => '2026-12-01']);
        $this->apartar($cuenta, 'Fondo', '9,000')->assertCreated();
        $comida = Category::where('type', 'expense')->where('name', 'Comida')->firstOrFail();

        $this->postJson('/finanzas/movimientos', [
            'type' => 'expense', 'account_id' => $cuenta->id, 'amount' => '1,000.01', 'category_id' => $comida->id, 'occurred_on' => '2026-12-02',
        ])->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson('/finanzas/movimientos', [
            'type' => 'expense', 'account_id' => $cuenta->id, 'amount' => '1,000', 'category_id' => $comida->id, 'occurred_on' => '2026-12-02',
        ])->assertCreated();

        $this->postJson('/finanzas/transferencias', [
            'from_account_id' => $cuenta->id, 'to_account_id' => $otra->id, 'amount' => '1', 'occurred_on' => '2026-12-02',
        ])->assertUnprocessable();

        $this->postJson("/finanzas/cuentas/{$cuenta->id}/conciliar", ['balance' => '8,999'])->assertUnprocessable()->assertJsonValidationErrors('balance');
        $this->postJson("/finanzas/cuentas/{$cuenta->id}/conciliar", ['balance' => '9,500'])->assertOk();

        $this->assertSame(950000, $cuenta->fresh()->balance_cents);
    }

    #[Test]
    public function borrar_un_apartado_regresa_su_dinero_y_solo_hay_apartados_en_cuentas_de_dinero(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $cuenta = $this->cuenta();
        $this->apartar($cuenta, 'Fondo', '4,000')->assertCreated();
        $apartado = AccountPocket::firstOrFail();

        $this->deleteJson("/finanzas/apartados/{$apartado->id}")->assertOk()
            ->assertJsonPath('apartados.disponible', 1000000)
            ->assertJsonCount(0, 'apartados.lista');

        $tarjeta = $this->cuenta('credit_card', '0');
        $this->apartar($tarjeta, 'Nada', '0')->assertUnprocessable();
        $this->get("/finanzas/cuentas/{$cuenta->id}")->assertOk()->assertSee('Apartados');
    }

    #[Test]
    public function los_apartados_de_otro_usuario_no_se_ven_ni_se_tocan(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $cuenta = $this->cuenta();
        $this->apartar($cuenta, 'Secreto', '1,000')->assertCreated();
        $apartado = AccountPocket::firstOrFail();

        $this->actingAs($this->usuarioCon('finanzas'));
        $this->assertSame(0, AccountPocket::count());
        $this->postJson("/finanzas/apartados/{$apartado->id}/mover", ['amount' => '1', 'direction' => 'regresar'])->assertNotFound();
        $this->deleteJson("/finanzas/apartados/{$apartado->id}")->assertNotFound();
        $this->apartar($cuenta, 'Intruso', '1')->assertNotFound();
    }
}
