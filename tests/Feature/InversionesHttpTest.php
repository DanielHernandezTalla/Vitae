<?php

namespace Tests\Feature;

use App\Services\UserClock;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\AccountRate;
use Modules\Finanzas\Entities\Security;
use Modules\Finanzas\Entities\SecurityPrice;
use Modules\Finanzas\Entities\StockTrade;
use Modules\Finanzas\Entities\TermDeposit;
use Modules\Finanzas\Services\Ledger;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Finanzas · Fase 4b por HTTP: plazos, tasas, acciones, precios y aislamiento. "Hoy" es el 2 de diciembre de 2026. */
class InversionesHttpTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $ahora = CarbonImmutable::parse('2026-12-02 18:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function entrar(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        app()->forgetInstance(UserClock::class);
    }

    private function cuenta(string $tipo, int $inicial = 0, string $nombre = ''): Account
    {
        $cuenta = Account::create(['name' => $nombre ?: Account::TIPOS[$tipo], 'kind' => $tipo, 'opening_balance_cents' => $inicial, 'opened_on' => '2026-01-01']);
        app(Ledger::class)->recalcular($cuenta);

        return $cuenta->fresh();
    }

    #[Test]
    public function crear_y_liquidar_una_inversion_a_plazo_reinvirtiendo_todo(): void
    {
        $this->entrar();
        $banco = $this->cuenta('bank', 2_000_000);
        $plazo = $this->cuenta('fixed_term', 0, 'Nu Cajitas');

        $this->post('/finanzas/plazos', [
            'account_id' => $plazo->id, 'from_account_id' => $banco->id, 'principal' => '10,000', 'rate' => '10',
            'started_on' => '2026-11-02', 'term_days' => 28, 'payout' => 'at_maturity',
        ])->assertRedirect();
        $inversion = TermDeposit::latest('id')->firstOrFail();
        $this->assertSame(1_000_000, $banco->fresh()->balance_cents);
        $this->assertSame('matured', $inversion->status, 'Venció el 30 de noviembre');

        $this->get('/finanzas/plazos')->assertOk()->assertSee('Por liquidar');
        $this->get("/finanzas/plazos/{$inversion->id}")->assertOk()->assertSee('Nu Cajitas');
        $this->get("/finanzas/cuentas/{$plazo->id}")->assertOk()->assertSee('Inversiones');

        $this->post("/finanzas/plazos/{$inversion->id}/liquidar", [
            'interest' => '77.50', 'occurred_on' => '2026-11-30', 'destino' => 'reinvertir_todo', 'rate' => '9.5', 'term_days' => 28,
        ])->assertRedirect();

        $this->assertSame('settled', $inversion->fresh()->status);
        $nueva = TermDeposit::latest('id')->firstOrFail();
        $this->assertSame($inversion->id, (int) $nueva->renewed_from_id);
        $this->assertSame(1_007_750, (int) $nueva->principal_cents);
        $this->assertSame(0, $plazo->fresh()->balance_cents, 'Todo quedó invertido otra vez');
    }

    #[Test]
    public function tasas_de_una_cuenta_a_la_vista(): void
    {
        $this->entrar();
        $cuenta = $this->cuenta('demand_yield', 3_650_000);

        $this->post("/finanzas/cuentas/{$cuenta->id}/tasas", ['rate' => '10', 'effective_from' => '2026-11-01'])->assertRedirect();
        $this->post("/finanzas/cuentas/{$cuenta->id}/tasas", ['rate' => '12', 'effective_from' => '2026-11-01'])->assertRedirect();
        $this->assertSame(1, AccountRate::where('account_id', $cuenta->id)->count(), 'Misma fecha: la reemplaza');

        $this->get("/finanzas/cuentas/{$cuenta->id}")->assertOk()
            ->assertSee('12.00%')
            ->assertViewHas('rendimiento', fn ($r) => $r['diario'] === 1200 && $r['mes'] === 36000);

        $this->post("/finanzas/cuentas/{$cuenta->id}/tasas", ['rate' => '150', 'effective_from' => '2026-11-01'])->assertSessionHasErrors('rate');

        $banco = $this->cuenta('bank');
        $this->post("/finanzas/cuentas/{$banco->id}/tasas", ['rate' => '10', 'effective_from' => '2026-11-01'])->assertNotFound();

        $tasa = AccountRate::where('account_id', $cuenta->id)->firstOrFail();
        $this->delete("/finanzas/cuentas/{$cuenta->id}/tasas/{$tasa->id}")->assertRedirect();
        $this->assertSame(0, AccountRate::where('account_id', $cuenta->id)->count());
    }

    #[Test]
    public function comprar_vender_capturar_precios_y_ver_el_resultado(): void
    {
        $this->entrar();
        $bolsa = $this->cuenta('brokerage', 1_000_000, 'GBM');

        $this->post('/finanzas/instrumentos', ['ticker' => 'voo', 'name' => 'Vanguard S&P 500', 'kind' => 'etf'])->assertRedirect();
        $voo = Security::where('ticker', 'VOO')->firstOrFail();
        $this->post('/finanzas/instrumentos', ['ticker' => 'VOO', 'name' => 'Otra', 'kind' => 'etf'])->assertSessionHasErrors('ticker');

        $this->post('/finanzas/operaciones', [
            'account_id' => $bolsa->id, 'security_id' => $voo->id, 'side' => 'buy', 'quantity' => '2', 'price' => '100', 'commission' => '1', 'traded_on' => '2026-11-10',
        ])->assertRedirect("/finanzas/acciones/{$voo->id}");
        $this->assertSame(1_000_000 - 20_100, $bolsa->fresh()->balance_cents);

        $this->post('/finanzas/precios', ['priced_on' => '2026-12-01', 'prices' => [$voo->id => '120']])->assertRedirect('/finanzas/acciones');
        $this->assertSame(1, SecurityPrice::where('security_id', $voo->id)->count());

        $this->get('/finanzas/acciones')->assertOk()
            ->assertViewHas('total', fn ($t) => $t['valor'] === 24_000 && $t['noRealizada'] === 3_900);
        $this->get("/finanzas/acciones/{$voo->id}")->assertOk()->assertSee('Compra de 2');
        $this->get('/finanzas/precios')->assertOk()->assertSee('VOO');

        // Vender más de lo que tienes no se puede
        $this->post('/finanzas/operaciones', [
            'account_id' => $bolsa->id, 'security_id' => $voo->id, 'side' => 'sell', 'quantity' => '3', 'price' => '120', 'traded_on' => '2026-12-01',
        ])->assertSessionHasErrors();
        $this->assertSame(1, StockTrade::count());

        $compra = StockTrade::firstOrFail();
        $this->delete("/finanzas/operaciones/{$compra->id}")->assertRedirect();
        $this->assertSame(1_000_000, $bolsa->fresh()->balance_cents);
    }

    #[Test]
    public function nadie_ve_ni_toca_las_inversiones_de_otro(): void
    {
        $this->entrar();
        $plazo = $this->cuenta('fixed_term');
        $bolsa = $this->cuenta('brokerage', 100_000);
        $this->post('/finanzas/plazos', [
            'account_id' => $plazo->id, 'principal' => '1000', 'rate' => '10', 'started_on' => '2026-12-01', 'term_days' => 90, 'payout' => 'monthly',
        ])->assertRedirect();
        $inversion = TermDeposit::latest('id')->firstOrFail();
        $this->post('/finanzas/instrumentos', ['ticker' => 'SPY', 'name' => 'SPDR', 'kind' => 'etf']);
        $spy = Security::where('ticker', 'SPY')->firstOrFail();
        $this->post('/finanzas/operaciones', [
            'account_id' => $bolsa->id, 'security_id' => $spy->id, 'side' => 'buy', 'quantity' => '1', 'price' => '50', 'traded_on' => '2026-12-01',
        ]);
        $operacion = StockTrade::latest('id')->firstOrFail();

        $this->entrar();
        $this->get("/finanzas/plazos/{$inversion->id}")->assertNotFound();
        $this->post("/finanzas/plazos/{$inversion->id}/liquidar", ['interest' => '1', 'occurred_on' => '2026-12-02', 'destino' => 'disponible'])->assertNotFound();
        $this->delete("/finanzas/plazos/{$inversion->id}")->assertNotFound();
        $this->get("/finanzas/acciones/{$spy->id}")->assertNotFound();
        $this->delete("/finanzas/operaciones/{$operacion->id}")->assertNotFound();
        $this->post("/finanzas/cuentas/{$plazo->id}/tasas", ['rate' => '5', 'effective_from' => '2026-12-01'])->assertNotFound();

        // Con instrumento o cuenta ajenos, la validación los rechaza
        $miBolsa = $this->cuenta('brokerage', 100_000);
        $this->post('/finanzas/operaciones', [
            'account_id' => $miBolsa->id, 'security_id' => $spy->id, 'side' => 'buy', 'quantity' => '1', 'price' => '50', 'traded_on' => '2026-12-01',
        ])->assertSessionHasErrors('security_id');
        $this->post('/finanzas/precios', ['priced_on' => '2026-12-01', 'prices' => [$spy->id => '99']]);
        $this->assertSame(0, SecurityPrice::withoutGlobalScopes()->where('security_id', $spy->id)->count());

        $this->get('/finanzas/plazos')->assertOk()->assertDontSee('10.00%');
        $this->get('/finanzas/acciones')->assertOk()->assertDontSee('SPDR');
    }

    #[Test]
    public function sin_permiso_de_finanzas_no_hay_inversiones(): void
    {
        $this->actingAs($this->usuarioCon());
        $this->get('/finanzas/plazos')->assertForbidden();
        $this->get('/finanzas/acciones')->assertForbidden();
        $this->get('/finanzas/precios')->assertForbidden();
    }
}
