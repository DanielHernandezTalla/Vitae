<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\AccountPocket;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\IncomeRule;
use Modules\Finanzas\Entities\IncomeSource;
use Modules\Finanzas\Entities\IncomeSplit;
use Modules\Finanzas\Entities\Transaction;
use Modules\Finanzas\Services\Reparto;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Ingresos con su reparto (fase R4): se propone al anotar el ingreso y nada se mueve hasta aprobarlo. */
class RepartoTest extends TestCase
{
    use DatabaseTransactions;

    private Account $nomina;

    private Account $ahorro;

    private Account $tarjeta;

    private Category $sueldo;

    protected function setUp(): void
    {
        parent::setUp();
        $ahora = CarbonImmutable::parse('2026-12-17 19:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
        $this->actingAs($this->usuarioCon('finanzas'));
        $this->nomina = Account::create(['name' => 'Nómina', 'kind' => 'bank', 'opened_on' => '2026-01-01']);
        $this->ahorro = Account::create(['name' => 'Ahorro', 'kind' => 'bank', 'opened_on' => '2026-01-01']);
        $this->tarjeta = Account::create(['name' => 'Tarjeta', 'kind' => 'credit_card', 'opened_on' => '2026-01-01', 'credit_limit_cents' => 5000000]);
        $this->sueldo = Category::create(['type' => 'income', 'name' => 'ZZ Sueldo', 'icon' => '💼']);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Nómina de $9,200: 15 % a Ahorro, $1,000 al apartado Vacaciones (en Nómina) y $3,000 a la tarjeta. */
    private function fuenteConReparto(): array
    {
        $this->post('/finanzas/ingresos', ['name' => 'Nómina', 'account_id' => $this->nomina->id, 'category_id' => $this->sueldo->id, 'frequency' => 'fortnight', 'amount' => '9,200'])
            ->assertRedirect();
        $fuente = IncomeSource::latest('id')->firstOrFail();
        $vacaciones = AccountPocket::create(['account_id' => $this->nomina->id, 'name' => 'Vacaciones', 'amount_cents' => 0]);

        $this->postJson("/finanzas/ingresos/{$fuente->id}/reglas", ['destino' => 'c:'.$this->ahorro->id, 'kind' => 'percent', 'value' => '15'])->assertCreated();
        $this->postJson("/finanzas/ingresos/{$fuente->id}/reglas", ['destino' => 'ap:'.$vacaciones->id, 'kind' => 'fixed', 'value' => '1,000'])->assertCreated();
        $this->postJson("/finanzas/ingresos/{$fuente->id}/reglas", ['destino' => 'c:'.$this->tarjeta->id, 'kind' => 'fixed', 'value' => '3000'])->assertCreated();

        return [$fuente, $vacaciones];
    }

    private function ingreso(IncomeSource $fuente, string $monto)
    {
        return $this->postJson('/finanzas/movimientos', [
            'type' => 'income', 'account_id' => $this->nomina->id, 'category_id' => $this->sueldo->id, 'amount' => $monto,
            'occurred_on' => '2026-12-15', 'income_source_id' => $fuente->id,
        ])->assertCreated();
    }

    #[Test]
    public function anotar_el_ingreso_propone_el_reparto_y_no_mueve_nada(): void
    {
        [$fuente] = $this->fuenteConReparto();
        $r = $this->ingreso($fuente, '9,200');

        $reparto = IncomeSplit::firstOrFail();
        $this->assertSame('pending', $reparto->status);
        $this->assertSame('Ingreso guardado. Revisa a dónde va cada parte.', $r->json('mensaje'));
        $this->assertStringContainsString('/finanzas/ingresos?repartir='.$reparto->id, $r->json('repartir'));
        $this->assertSame(920000, $this->nomina->fresh()->balance_cents);
        $this->assertSame(0, $this->ahorro->fresh()->balance_cents);

        $p = app(Reparto::class)->pendienteJson($reparto->fresh());
        $this->assertSame([138000, 100000, 300000], array_column($p['lineas'], 'monto'));
        $this->assertSame(['Transferencia', 'Se aparta en Nómina', 'Pago de tarjeta'], array_column($p['lineas'], 'sub'));
        $this->assertSame([538000, 382000], [$p['usado'], $p['queda']]);

        $this->get('/finanzas/ingresos?repartir='.$reparto->id)->assertOk()->assertSee('Por repartir')->assertSee('entró el martes 15');
        $this->get('/finanzas')->assertOk()->assertSee('Por repartir: Nómina');
    }

    #[Test]
    public function aprobar_mueve_solo_las_partes_elegidas_y_los_porcentajes_siguen_lo_que_entra(): void
    {
        [$fuente, $vacaciones] = $this->fuenteConReparto();
        $this->ingreso($fuente, '10,000'); // llegó otra cantidad: el 15 % son $1,500
        $reparto = IncomeSplit::firstOrFail();
        [$ahorro, $vac, $tarjeta] = $fuente->rules->pluck('id')->all();

        $this->postJson("/finanzas/ingresos/repartos/{$reparto->id}/aprobar", ['reglas' => [$ahorro, $vac]])->assertOk()
            ->assertJsonPath('mensaje', 'Reparto aprobado: 2 movimientos.');

        $this->assertSame(1000000 - 150000, $this->nomina->fresh()->balance_cents);
        $this->assertSame(150000, $this->ahorro->fresh()->balance_cents);
        $this->assertSame(100000, $vacaciones->fresh()->amount_cents);
        $this->assertSame(0, $this->tarjeta->fresh()->balance_cents);
        $this->assertSame(['done', 2], [$reparto->fresh()->status, $reparto->fresh()->moves]);
        $this->assertSame('Reparto de Nómina', Transaction::where('account_id', $this->ahorro->id)->value('note'));
        $this->assertSame('2026-12-17', Transaction::where('account_id', $this->ahorro->id)->first()->occurred_on->toDateString());

        // Ya no se puede aprobar otra vez
        $this->postJson("/finanzas/ingresos/repartos/{$reparto->id}/aprobar", ['reglas' => [$tarjeta]])->assertUnprocessable();
        $this->assertSame(0, $this->tarjeta->fresh()->balance_cents);
    }

    #[Test]
    public function no_se_reparte_mas_de_lo_que_entra_y_sin_partes_solo_queda_listo(): void
    {
        [$fuente] = $this->fuenteConReparto();
        $this->ingreso($fuente, '3,500');
        $reparto = IncomeSplit::firstOrFail();

        $this->postJson("/finanzas/ingresos/repartos/{$reparto->id}/aprobar", ['reglas' => $fuente->rules->pluck('id')->all()])
            ->assertUnprocessable()->assertJsonValidationErrors('reglas');
        $this->assertSame('pending', $reparto->fresh()->status);

        $this->postJson("/finanzas/ingresos/repartos/{$reparto->id}/aprobar", ['reglas' => []])->assertOk()
            ->assertJsonPath('mensaje', 'Listo, todo se queda en Nómina.');
        $this->assertSame(['done', 0, 350000], [$reparto->fresh()->status, $reparto->fresh()->moves, $this->nomina->fresh()->balance_cents]);
    }

    #[Test]
    public function reglas_validas_y_sin_reparto_el_ingreso_queda_listo(): void
    {
        $this->post('/finanzas/ingresos', ['name' => 'Comisiones', 'account_id' => $this->nomina->id, 'category_id' => $this->sueldo->id, 'frequency' => 'week'])->assertRedirect();
        $fuente = IncomeSource::latest('id')->firstOrFail();

        $this->postJson("/finanzas/ingresos/{$fuente->id}/reglas", ['destino' => 'c:'.$this->nomina->id, 'kind' => 'percent', 'value' => '10'])
            ->assertUnprocessable()->assertJsonValidationErrors('destino');
        $this->postJson("/finanzas/ingresos/{$fuente->id}/reglas", ['destino' => 'c:'.$this->ahorro->id, 'kind' => 'percent', 'value' => '120'])
            ->assertUnprocessable()->assertJsonValidationErrors('value');
        $this->postJson("/finanzas/ingresos/{$fuente->id}/reglas", ['destino' => 'c:'.$this->ahorro->id, 'kind' => 'percent', 'value' => '12.5'])->assertCreated();
        $regla = IncomeRule::firstOrFail();
        $this->assertSame('12.5000', $regla->percent);
        $this->putJson("/finanzas/ingresos/reglas/{$regla->id}", ['destino' => 'c:'.$this->ahorro->id, 'kind' => 'fixed', 'value' => '500'])->assertOk();
        $this->assertSame([null, 50000], [$regla->fresh()->percent, $regla->fresh()->amount_cents]);
        $this->deleteJson("/finanzas/ingresos/reglas/{$regla->id}")->assertOk();

        $this->ingreso($fuente, '1,500')->assertJsonPath('repartir', null);
        $this->assertSame('done', IncomeSplit::firstOrFail()->status);
    }

    #[Test]
    public function borrar_un_apartado_quita_su_regla_y_borrar_el_ingreso_lo_saca_de_por_repartir(): void
    {
        [$fuente, $vacaciones] = $this->fuenteConReparto();
        $this->ingreso($fuente, '9,200');

        $this->deleteJson("/finanzas/apartados/{$vacaciones->id}")->assertOk();
        $this->assertSame(2, $fuente->rules()->count());

        $movimiento = Transaction::where('type', 'income')->firstOrFail();
        $this->deleteJson("/finanzas/movimientos/{$movimiento->id}")->assertOk();
        $this->assertSame(0, IncomeSplit::pending()->count());
    }

    #[Test]
    public function no_se_ven_ni_se_tocan_las_fuentes_de_otro_usuario(): void
    {
        [$fuente] = $this->fuenteConReparto();
        $this->ingreso($fuente, '9,200');
        $reparto = IncomeSplit::firstOrFail();
        $regla = IncomeRule::firstOrFail();

        $this->actingAs($this->usuarioCon('finanzas'));
        $this->get('/finanzas/ingresos')->assertOk()->assertDontSee('Nómina');
        $this->get("/finanzas/ingresos/{$fuente->id}")->assertNotFound();
        $this->putJson("/finanzas/ingresos/reglas/{$regla->id}", ['destino' => 'c:1', 'kind' => 'percent', 'value' => '5'])->assertNotFound();
        $this->postJson("/finanzas/ingresos/repartos/{$reparto->id}/aprobar", ['reglas' => []])->assertNotFound();
        $this->postJson('/finanzas/movimientos', ['type' => 'income', 'account_id' => 1, 'category_id' => 1, 'amount' => '1', 'occurred_on' => '2026-12-15', 'income_source_id' => $fuente->id])
            ->assertJsonValidationErrors('income_source_id');
        $this->assertSame('pending', IncomeSplit::withoutGlobalScopes()->find($reparto->id)->status);

        $this->actingAs($this->usuarioCon());
        $this->get('/finanzas/ingresos')->assertForbidden();
    }
}
