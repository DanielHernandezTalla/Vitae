<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Finanzas · Fase 4a por HTTP. "Hoy" es el miércoles 2 de diciembre de 2026, 22:00 en Hermosillo (ya es día 3 en UTC). */
class FinanzasTest extends TestCase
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

    private function crearCuenta(array $datos): Account
    {
        $this->post('/finanzas/cuentas', $datos + ['opened_on' => '2026-12-01'])->assertRedirect();

        return Account::latest('id')->firstOrFail();
    }

    private function categoria(string $nombre, string $tipo = 'expense'): Category
    {
        return Category::where('type', $tipo)->where('name', $nombre)->firstOrFail();
    }

    #[Test]
    public function crear_cuentas_de_los_siete_tipos_con_saldo_inicial(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));

        foreach (array_keys(Account::TIPOS) as $tipo) {
            $cuenta = $this->crearCuenta(['name' => "Cuenta $tipo", 'kind' => $tipo, 'opening_balance' => '1,250.50']);
            $esperado = in_array($tipo, ['credit_card', 'loan'], true) ? -125050 : 125050;
            $this->assertSame($esperado, $cuenta->balance_cents, "Saldo inicial de $tipo (las deudas en negativo)");
        }

        $this->get('/finanzas/cuentas')->assertOk()->assertSee('Cuenta bank')->assertSee('Debes');
        $this->get('/finanzas')->assertOk()->assertSee('Patrimonio neto');
    }

    #[Test]
    public function capturar_un_gasto_desde_la_hoja_y_verlo_en_la_cuenta(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $banco = $this->crearCuenta(['name' => 'Nómina', 'kind' => 'bank', 'opening_balance' => '50']);

        $this->getJson('/finanzas/captura')->assertOk()
            ->assertJsonPath('cuentas.0.id', $banco->id)
            ->assertJsonPath('hoy', '2026-12-02');

        $this->postJson('/finanzas/movimientos', [
            'type' => 'expense', 'account_id' => $banco->id, 'amount' => '1', 'category_id' => $this->categoria('Comida')->id,
            'occurred_on' => '2026-12-02', 'note' => 'Café',
        ])->assertCreated()
            ->assertJsonPath('cuenta.saldo', 4900)
            ->assertJsonPath('mensaje', 'Gasto guardado.');

        $this->get("/finanzas/cuentas/{$banco->id}")->assertOk()->assertSee('Café')->assertSee('$49.00');
        $this->get('/finanzas/movimientos')->assertOk()
            ->assertViewHas('resumen', fn ($r) => $r['gastos'] === 100 && $r['categoriasGasto'][0]['name'] === 'Comida');
    }

    #[Test]
    public function la_categoria_tiene_que_ser_del_tipo_y_del_usuario(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $banco = $this->crearCuenta(['name' => 'Nómina', 'kind' => 'bank']);

        $this->postJson('/finanzas/movimientos', [
            'type' => 'expense', 'account_id' => $banco->id, 'amount' => '10', 'category_id' => $this->categoria('Sueldo', 'income')->id,
            'occurred_on' => '2026-12-02',
        ])->assertUnprocessable()->assertJsonValidationErrors('category_id');

        $this->postJson('/finanzas/movimientos', [
            'type' => 'expense', 'account_id' => $banco->id, 'amount' => 'doce', 'category_id' => $this->categoria('Comida')->id,
            'occurred_on' => '2026-12-02',
        ])->assertUnprocessable()->assertJsonValidationErrors('amount');
    }

    #[Test]
    public function pagar_la_tarjeta_con_intereses_y_ver_su_deuda_y_disponible(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $banco = $this->crearCuenta(['name' => 'Nómina', 'kind' => 'bank', 'opening_balance' => '5000']);
        $tarjeta = $this->crearCuenta([
            'name' => 'Oro', 'kind' => 'credit_card', 'opening_balance' => '1500', 'credit_limit' => '10000',
            'statement_day' => 20, 'due_day' => 10,
        ]);

        $this->postJson('/finanzas/transferencias', [
            'from_account_id' => $banco->id, 'to_account_id' => $tarjeta->id, 'amount' => '1000', 'interest' => '120',
            'occurred_on' => '2026-12-02',
        ])->assertCreated()->assertJsonPath('mensaje', 'Pago guardado.');

        $this->assertSame(400000, $banco->fresh()->balance_cents);
        $this->assertSame(-62000, $tarjeta->fresh()->balance_cents);

        $this->get("/finanzas/cuentas/{$tarjeta->id}")->assertOk()
            ->assertViewHas('datos', fn ($d) => $d['tarjeta']['deuda'] === 62000
                && $d['tarjeta']['disponible'] === 938000
                && $d['tarjeta']['pago'] === '2026-12-10'
                && $d['tarjeta']['diasParaPago'] === 8);

        // En la lista general la transferencia sale una vez y los intereses como gasto
        $this->get('/finanzas/movimientos')->assertOk()
            ->assertViewHas('dias', fn ($dias) => count($dias[0]['movimientos']) === 2)
            ->assertViewHas('resumen', fn ($r) => $r['gastos'] === 12000 && $r['categoriasGasto'][0]['name'] === 'Intereses');
    }

    #[Test]
    public function un_credito_muestra_lo_que_debes_y_lo_pagado(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $banco = $this->crearCuenta(['name' => 'Nómina', 'kind' => 'bank', 'opening_balance' => '20000']);
        $credito = $this->crearCuenta(['name' => 'Auto', 'kind' => 'loan', 'opening_balance' => '80000', 'loan_original' => '100000', 'loan_monthly_payment' => '5000']);

        $this->post('/finanzas/transferencias', [
            'from_account_id' => $banco->id, 'to_account_id' => $credito->id, 'amount' => '5000', 'occurred_on' => '2026-12-01',
        ])->assertRedirect();

        $this->get("/finanzas/cuentas/{$credito->id}")->assertOk()
            ->assertViewHas('datos', fn ($d) => $d['credito']['debes'] === 7500000 && $d['credito']['pagado'] === 2500000 && $d['credito']['avance'] === 25);
    }

    #[Test]
    public function editar_y_borrar_un_movimiento_con_deshacer(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $banco = $this->crearCuenta(['name' => 'Nómina', 'kind' => 'bank', 'opening_balance' => '1000']);
        $id = $this->postJson('/finanzas/movimientos', [
            'type' => 'expense', 'account_id' => $banco->id, 'amount' => '100', 'category_id' => $this->categoria('Comida')->id, 'occurred_on' => '2026-12-02',
        ])->json('movimiento.id');

        $this->putJson("/finanzas/movimientos/$id", [
            'account_id' => $banco->id, 'amount' => '150.25', 'category_id' => $this->categoria('Súper')->id, 'occurred_on' => '2026-12-01',
        ])->assertOk()->assertJsonPath('cuenta.saldo', 84975);

        $deshacer = $this->deleteJson("/finanzas/movimientos/$id")->assertOk()->json('deshacer');
        $this->assertSame(100000, $banco->fresh()->balance_cents);

        $this->postJson($deshacer)->assertOk();
        $this->assertSame(84975, $banco->fresh()->balance_cents);
    }

    #[Test]
    public function conciliar_y_archivar_una_cuenta(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $vista = $this->crearCuenta(['name' => 'Nu', 'kind' => 'demand_yield', 'opening_balance' => '10000']);

        $this->post("/finanzas/cuentas/{$vista->id}/conciliar", ['balance' => '10,043.21'])
            ->assertRedirect("/finanzas/cuentas/{$vista->id}")
            ->assertSessionHas('success', 'Saldo conciliado: +$43.21 de rendimiento.');
        $this->assertSame(1004321, $vista->fresh()->balance_cents);

        $this->patch("/finanzas/cuentas/{$vista->id}/archive")->assertRedirect();
        $this->assertNotNull($vista->fresh()->archived_at);
        $this->getJson('/finanzas/captura')->assertJsonCount(0, 'cuentas');
    }

    #[Test]
    public function nadie_ve_ni_toca_las_cuentas_de_otro(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $ajena = $this->crearCuenta(['name' => 'Secreta', 'kind' => 'bank', 'opening_balance' => '999']);
        $movimiento = $this->postJson('/finanzas/movimientos', [
            'type' => 'expense', 'account_id' => $ajena->id, 'amount' => '1', 'category_id' => $this->categoria('Comida')->id, 'occurred_on' => '2026-12-02',
        ])->json('movimiento.id');
        $grupo = null;

        $this->actingAs($otro = $this->usuarioCon('finanzas'));
        $propia = $this->crearCuenta(['name' => 'Mía', 'kind' => 'cash']);

        $this->get("/finanzas/cuentas/{$ajena->id}")->assertNotFound();
        $this->put("/finanzas/cuentas/{$ajena->id}", ['name' => 'X', 'opened_on' => '2026-12-01'])->assertNotFound();
        $this->deleteJson("/finanzas/movimientos/$movimiento")->assertNotFound();
        $this->postJson('/finanzas/movimientos', [
            'type' => 'expense', 'account_id' => $ajena->id, 'amount' => '1', 'category_id' => $this->categoria('Comida')->id, 'occurred_on' => '2026-12-02',
        ])->assertUnprocessable()->assertJsonValidationErrors('account_id');
        $this->postJson('/finanzas/transferencias', [
            'from_account_id' => $ajena->id, 'to_account_id' => $propia->id, 'amount' => '1', 'occurred_on' => '2026-12-02',
        ])->assertUnprocessable();
        $this->get('/finanzas/cuentas')->assertDontSee('Secreta');
        $this->getJson('/finanzas/captura')->assertJsonCount(1, 'cuentas');
        $this->assertSame(99800, Account::withoutGlobalScope('user')->find($ajena->id)->balance_cents);
    }

    #[Test]
    public function sin_permiso_de_finanzas_no_hay_cuentas_ni_categorias(): void
    {
        $this->actingAs($this->usuarioCon('tareas'));

        $this->get('/finanzas/cuentas')->assertForbidden();
        $this->getJson('/finanzas/captura')->assertForbidden();
        $this->post('/ajustes/categorias', ['type' => 'expense', 'name' => 'X'])->assertForbidden();
        $this->get('/ajustes')->assertOk()->assertDontSee('Categorías');
    }

    #[Test]
    public function ajustes_guarda_el_perfil_y_las_categorias(): void
    {
        $usuario = $this->usuarioCon('finanzas');
        $this->actingAs($usuario);

        $this->get('/ajustes')->assertOk()->assertSee('Zona horaria')->assertSee('Comida');
        $this->put('/ajustes/perfil', ['timezone' => 'America/Mexico_City', 'theme' => 'dark', 'daily_tip' => ' Constancia '])
            ->assertRedirect('/ajustes');
        $usuario->refresh();
        $this->assertSame(['America/Mexico_City', 'dark', 'Constancia'], [$usuario->timezone, $usuario->theme, $usuario->daily_tip]);
        $this->put('/ajustes/perfil', ['timezone' => 'Marte/Base', 'theme' => 'auto'])->assertSessionHasErrors('timezone');

        $this->post('/ajustes/categorias', ['type' => 'expense', 'name' => 'Mascotas', 'icon' => '🐶', 'color' => '#2FA37C'])->assertRedirect();
        $mascotas = $this->categoria('Mascotas');
        $this->post('/ajustes/categorias', ['type' => 'expense', 'name' => 'Mascotas'])->assertSessionHasErrors('name');
        $this->put("/ajustes/categorias/{$mascotas->id}", ['name' => 'Perro', 'icon' => '🐕'])->assertRedirect();
        $this->assertSame('Perro', $mascotas->fresh()->name);

        $this->patch("/ajustes/categorias/{$mascotas->id}/archive")->assertRedirect();
        $this->getJson('/finanzas/captura')->assertOk()
            ->assertJsonMissing(['name' => 'Perro']);
    }
}
