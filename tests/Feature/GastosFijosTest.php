<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\FixedExpense;
use Modules\Finanzas\Entities\FixedExpensePayment;
use Modules\Finanzas\Entities\Transaction;
use Modules\Finanzas\Services\GastosFijos;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Gastos fijos (fase R4): qué toca este mes, confirmar el pago (anota el gasto) y deshacerlo. */
class GastosFijosTest extends TestCase
{
    use DatabaseTransactions;

    private Account $nomina;

    private Category $casa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hoy('2026-12-17');
        $this->actingAs($this->usuarioCon('finanzas'));
        $this->nomina = Account::create(['name' => 'Nómina', 'kind' => 'bank', 'opened_on' => '2026-01-01', 'opening_balance_cents' => 2000000]);
        $this->casa = Category::create(['type' => 'expense', 'name' => 'ZZ Casa', 'icon' => '🏠']);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function hoy(string $dia): void
    {
        $ahora = CarbonImmutable::parse($dia.' 19:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    private function fijo(string $nombre, string $monto, int $dia, array $extra = []): FixedExpense
    {
        $this->post('/finanzas/fijos', ['name' => $nombre, 'amount' => $monto, 'day_of_month' => $dia, 'account_id' => $this->nomina->id, 'category_id' => $this->casa->id] + $extra)
            ->assertRedirect('/finanzas/fijos');

        return FixedExpense::latest('id')->firstOrFail();
    }

    #[Test]
    public function el_dia_31_cae_en_el_ultimo_dia_de_un_mes_corto(): void
    {
        $f = new FixedExpense(['day_of_month' => 31]);
        $this->assertSame('2027-02-28', GastosFijos::fecha($f, CarbonImmutable::parse('2027-02-10'))->toDateString());
        $this->assertSame('2026-12-31', GastosFijos::fecha($f, CarbonImmutable::parse('2026-12-01'))->toDateString());
    }

    #[Test]
    public function agrupa_el_mes_en_toca_ahora_mas_adelante_y_pagados(): void
    {
        $this->fijo('Renta', '4,500', 1, ['ya_pagado' => 1]);
        $this->fijo('Luz', '380', 10);
        $this->fijo('Internet', '549', 18);
        $this->fijo('Gimnasio', '650', 28);

        $m = app(GastosFijos::class)->mes();
        $this->assertSame(['Toca ahora', 'Más adelante', 'Pagados'], array_column($m['grupos'], 'titulo'));
        $this->assertSame(['Luz', 'Internet'], array_column($m['grupos'][0]['items'], 'nombre'));
        $this->assertSame(['Era para el día 10', 'Mañana'], array_column($m['grupos'][0]['items'], 'cuando'));
        $this->assertSame('El 28, en 11 días', $m['grupos'][1]['items'][0]['cuando']);
        $this->assertSame('Marcado como pagado', $m['grupos'][2]['items'][0]['cuando']);
        $this->assertSame([607900, 'Faltan 3 este mes, $1,579.00'], [$m['total'], $m['pie']]);
        $this->assertSame('Toca pagar 2: Luz y Internet', $m['aviso']);

        // Calendario: el 10 atrasado, el 1 pagado, el 17 es hoy
        $dias = collect($m['calendario'])->flatten(1)->where('delMes', true)->keyBy('n');
        $this->assertSame(['pagado', 'atrasado', 'pendiente', true], [$dias[1]['estado'], $dias[10]['estado'], $dias[28]['estado'], $dias[17]['hoy']]);
    }

    #[Test]
    public function confirmar_anota_el_gasto_y_deshacer_lo_regresa(): void
    {
        $internet = $this->fijo('Internet', '549', 18);

        $r = $this->postJson("/finanzas/fijos/{$internet->id}/pagar")->assertOk()->assertJsonPath('mensaje', 'Internet: pago guardado.');
        $gasto = Transaction::where('type', 'expense')->firstOrFail();
        $this->assertSame([-54900, 'Internet', '2026-12-17', $this->casa->id], [$gasto->amount_cents, $gasto->note, $gasto->occurred_on->toDateString(), (int) $gasto->category_id]);
        $this->assertSame(2000000 - 54900, $this->nomina->fresh()->balance_cents);
        $this->assertSame('pagado', app(GastosFijos::class)->mes()['items'][0]['estado']);
        $this->postJson("/finanzas/fijos/{$internet->id}/pagar")->assertUnprocessable();

        $this->postJson($r->json('deshacer'))->assertOk();
        $this->assertSame(2000000, $this->nomina->fresh()->balance_cents);
        $this->assertSame('toca', app(GastosFijos::class)->mes()['items'][0]['estado']);

        // Si el gasto se borra desde Movimientos, el mes vuelve a quedar pendiente
        $this->postJson("/finanzas/fijos/{$internet->id}/pagar")->assertOk();
        $this->deleteJson('/finanzas/movimientos/'.Transaction::where('type', 'expense')->latest('id')->value('id'))->assertOk();
        $this->assertSame('toca', app(GastosFijos::class)->mes()['items'][0]['estado']);
        $this->postJson("/finanzas/fijos/{$internet->id}/pagar")->assertOk();

        // El mes siguiente vuelve a tocar
        $this->hoy('2027-01-17');
        $this->assertSame(['toca', 'Mañana'], [app(GastosFijos::class)->mes()['items'][0]['estado'], app(GastosFijos::class)->mes()['items'][0]['cuando']]);
    }

    #[Test]
    public function las_pantallas_se_ven_y_no_se_tocan_los_de_otro_usuario(): void
    {
        $internet = $this->fijo('Internet', '549', 18);
        $this->get('/finanzas/fijos')->assertOk()->assertSee('Internet')->assertSee('Toca ahora');
        $this->get('/finanzas')->assertOk()->assertSee('Gastos fijos')->assertSee('Faltan 1 este mes');
        $this->getJson('/')->assertOk()->assertJsonPath('finanzas.fijos.0.nombre', 'Internet')->assertJsonPath('finanzas.fijos.0.cuando', 'Mañana');

        $this->actingAs($this->usuarioCon('finanzas'));
        $this->get('/finanzas/fijos')->assertOk()->assertDontSee('Internet');
        $this->postJson("/finanzas/fijos/{$internet->id}/pagar")->assertNotFound();
        $this->putJson("/finanzas/fijos/{$internet->id}", ['name' => 'X'])->assertNotFound();
        $this->deleteJson("/finanzas/fijos/{$internet->id}")->assertNotFound();
        $this->assertSame(0, FixedExpensePayment::withoutGlobalScopes()->where('fixed_expense_id', $internet->id)->count());

        $this->actingAs($this->usuarioCon());
        $this->get('/finanzas/fijos')->assertForbidden();
    }
}
