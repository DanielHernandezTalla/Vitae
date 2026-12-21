<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\CategoryBudget;
use Modules\Finanzas\Services\Ledger;
use Modules\Finanzas\Services\Presupuesto;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Presupuesto por categoría con periodo (semana, quincena o mes), aviso al 85 % e historial (fase R4). */
class PresupuestoTest extends TestCase
{
    use DatabaseTransactions;

    private Account $cuenta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hoy('2026-12-17');
        $this->actingAs($this->usuarioCon('finanzas'));
        $this->cuenta = Account::create(['name' => 'Nómina', 'kind' => 'bank', 'opened_on' => '2026-01-01']);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Mediodía en Hermosillo (UTC−7) */
    private function hoy(string $dia): void
    {
        $ahora = CarbonImmutable::parse($dia.' 19:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    private function categoria(string $nombre): Category
    {
        return Category::create(['type' => 'expense', 'name' => $nombre, 'icon' => '🛒', 'color' => '#B9731F']);
    }

    private function gasto(Category $c, string $monto, string $fecha): void
    {
        app(Ledger::class)->gasto($this->cuenta, (int) round($monto * 100), $c, $fecha);
    }

    private function servicio(): Presupuesto
    {
        return app(Presupuesto::class);
    }

    #[Test]
    public function los_periodos_empiezan_en_lunes_el_1_o_el_16(): void
    {
        $d = CarbonImmutable::parse('2026-12-17');
        $this->assertSame('2026-12-14', Presupuesto::inicio('week', $d)->toDateString());
        $this->assertSame('2026-12-20', Presupuesto::fin('week', Presupuesto::inicio('week', $d))->toDateString());
        $this->assertSame('2026-12-16', Presupuesto::inicio('fortnight', $d)->toDateString());
        $this->assertSame('2026-12-31', Presupuesto::fin('fortnight', Presupuesto::inicio('fortnight', $d))->toDateString());
        $this->assertSame('2026-12-15', Presupuesto::fin('fortnight', Presupuesto::inicio('fortnight', $d->setDay(3)))->toDateString());
        $this->assertSame('2027-02-28', Presupuesto::fin('fortnight', CarbonImmutable::parse('2027-02-16'))->toDateString());
        $this->assertSame('2026-12-01', Presupuesto::inicio('month', $d)->toDateString());
    }

    #[Test]
    public function cuenta_lo_gastado_del_periodo_actual_y_avisa_al_85_y_al_pasarse(): void
    {
        $comida = $this->categoria('ZZ Comida');
        $casa = $this->categoria('ZZ Casa');
        $this->putJson("/finanzas/presupuesto/{$comida->id}", ['period' => 'week', 'amount' => '1,000'])->assertOk()
            ->assertJsonPath('mensaje', 'Presupuesto de ZZ Comida: $1,000.00 por semana.');
        $this->putJson("/finanzas/presupuesto/{$casa->id}", ['period' => 'month', 'amount' => '3000'])->assertOk();

        $this->gasto($comida, '400', '2026-12-13'); // semana pasada: no cuenta
        $this->gasto($comida, '700', '2026-12-14');
        $this->gasto($casa, '1200', '2026-12-02');

        $p = $this->servicio()->actual();
        $comidaHoy = collect($p['items'])->firstWhere('id', $comida->id);
        $this->assertSame([70000, 30000, 'bien', '2026-12-21'], [$comidaHoy['gastado'], $comidaHoy['queda'], $comidaHoy['estado'], $comidaHoy['reinicia']]);
        // Hasta fin de mes: lo que queda de cada uno más 11 días de semanas que faltan (21 al 31)
        $this->assertSame(30000 + 180000 + intdiv(100000 * 11, 7), $p['quedaMes']);
        $this->assertSame(['Esta semana', 'Este mes'], array_column($p['grupos'], 'titulo'));

        // Con este gasto llega al 90 %: el mensaje lo dice
        $r = $this->postJson('/finanzas/movimientos', ['type' => 'expense', 'account_id' => $this->cuenta->id, 'category_id' => $comida->id, 'amount' => '200', 'occurred_on' => '2026-12-17'])
            ->assertCreated();
        $this->assertSame('Gasto guardado. Llevas 90 % de ZZ Comida esta semana.', $r->json('mensaje'));

        $this->gasto($comida, '150', '2026-12-17');
        $this->assertSame('Te pasaste $50.00 en ZZ Comida esta semana.', $this->servicio()->avisoTrasGasto($comida->id, '2026-12-17'));
        $this->assertSame('Te pasaste en ZZ Comida', $this->servicio()->actual()['nota']);
    }

    #[Test]
    public function un_cambio_vale_desde_su_periodo_y_el_historial_guarda_el_de_antes(): void
    {
        $comida = $this->categoria('ZZ Comida');

        $this->hoy('2026-10-05');
        $this->servicio()->fijar($comida, 'month', 400000);
        $this->gasto($comida, '4100', '2026-10-20'); // octubre: se pasó

        $this->hoy('2026-11-02');
        $this->gasto($comida, '1200', '2026-11-03');
        $this->servicio()->fijar($comida, 'week', 100000); // desde el lunes 2 de noviembre
        $this->gasto($comida, '900', '2026-11-10');
        $this->gasto($comida, '800', '2026-11-17');

        $this->hoy('2026-12-17');
        $this->servicio()->fijar($comida, 'week', 100000); // igual que antes: no crea otra fila
        $this->assertSame(2, CategoryBudget::where('category_id', $comida->id)->count());

        $h = $this->servicio()->historial();
        $this->assertSame(['2026-10', '2026-11', '2026-12'], array_column($h['meses'], 'clave'));
        [$oct, $nov, $dic] = $h['meses'];
        $this->assertSame([400000, 410000, false], [$oct['presupuesto'], $oct['gastado'], $oct['cumplio']]);
        // Noviembre: el 1 (lo que quedó del mes, 1/30) y 5 semanas que empiezan en el mes (2, 9, 16, 23 y 30); la primera se pasó
        $c = $nov['categorias'][0];
        $this->assertSame([13333 + 500000, 290000, 4, 5, true], [$nov['presupuesto'], $nov['gastado'], $c['cumplidos'], $c['terminados'], $nov['cumplio']]);
        $this->assertTrue($dic['va']);
        $this->assertSame([1, 2], [$h['cumplidos'], $h['pasados']]);
        $this->assertSame('ZZ Comida se pasó en 1 de 2 meses', $h['insight']);

        // Quitarlo: desde hoy no tiene, pero el historial sigue
        $this->deleteJson("/finanzas/presupuesto/{$comida->id}")->assertOk();
        $this->assertNull(collect($this->servicio()->actual()['items'])->firstWhere('id', $comida->id));
        $meses = $this->servicio()->historial()['meses'];
        $this->assertSame(['2026-10', '2026-11', '2026-12'], array_column($meses, 'clave'));
        $this->assertSame(100000, $meses[2]['presupuesto']); // solo la semana del 7 al 13
    }

    #[Test]
    public function las_pantallas_se_ven_y_no_se_toca_el_presupuesto_de_otro_usuario(): void
    {
        $comida = $this->categoria('ZZ Comida');
        $this->put("/finanzas/presupuesto/{$comida->id}", ['period' => 'fortnight', 'amount' => '700'])->assertRedirect('/finanzas/presupuesto');
        $this->gasto($comida, '650', '2026-12-16');

        $this->get('/finanzas/presupuesto')->assertOk()->assertSee('Esta quincena')->assertSee('ZZ Comida')->assertSee('vas en 93');
        $this->get('/finanzas/presupuesto/historial')->assertOk()->assertSee('Diciembre');
        $this->get('/finanzas')->assertOk()->assertSee('Presupuesto');

        $this->actingAs($this->usuarioCon('finanzas'));
        $this->putJson("/finanzas/presupuesto/{$comida->id}", ['period' => 'week', 'amount' => '1'])->assertNotFound();
        $this->deleteJson("/finanzas/presupuesto/{$comida->id}")->assertNotFound();
        $this->assertSame([], $this->servicio()->actual()['items']);
        $this->assertSame(70000, CategoryBudget::withoutGlobalScopes()->where('category_id', $comida->id)->value('amount_cents'));

        $this->actingAs($this->usuarioCon());
        $this->get('/finanzas/presupuesto')->assertForbidden();
    }
}
