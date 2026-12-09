<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\UserClock;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\NetWorthSnapshot;
use Modules\Finanzas\Entities\Security;
use Modules\Finanzas\Entities\StockTrade;
use Modules\Finanzas\Entities\TermDeposit;
use Modules\Finanzas\Services\Ledger;
use Modules\Finanzas\Services\NetWorth;
use Modules\Finanzas\Services\Portfolio;
use Modules\Finanzas\Services\TermDeposits;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Servicios de la Fase 4b: TermDeposits (plazos), Portfolio (acciones) y NetWorth (patrimonio).
 * "Hoy" es el miércoles 2 de diciembre de 2026 en Hermosillo.
 */
class InversionesTest extends TestCase
{
    use DatabaseTransactions;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $ahora = CarbonImmutable::parse('2026-12-02 18:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
        $this->usuario = $this->usuarioCon('finanzas');
        $this->actingAs($this->usuario);
        app()->forgetInstance(UserClock::class);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cuenta(string $tipo, int $inicial = 0): Account
    {
        $cuenta = Account::create(['name' => Account::TIPOS[$tipo], 'kind' => $tipo, 'opening_balance_cents' => $inicial, 'opened_on' => '2026-01-01']);
        app(Ledger::class)->recalcular($cuenta);

        return $cuenta->fresh();
    }

    // ---------- Inversiones a plazo ----------

    #[Test]
    public function una_inversion_a_plazo_muestra_vencimiento_dias_y_ganancia_estimada_y_a_la_fecha(): void
    {
        $plazos = app(TermDeposits::class);
        $banco = $this->cuenta('bank', 15000000);
        $cetes = $this->cuenta('fixed_term');

        // $100,000 al 10.5% por 91 días, desde el 1 de noviembre; el dinero sale del banco
        $inversion = $plazos->crear($cetes, 10000000, '0.1050', '2026-11-01', 91, 'at_maturity', 'CETES 91', $banco);

        $this->assertSame('2027-01-31', $inversion->matures_on->toDateString());
        $this->assertSame(265417, $inversion->estimated_interest_cents, '100,000 × 10.5% × 91 / 360 = 2,654.17');
        $this->assertSame(5000000, $banco->fresh()->balance_cents, 'El capital salió del banco');
        $this->assertSame(0, $cetes->fresh()->balance_cents, 'Y quedó invertido (deposit_lock)');

        $d = $plazos->json($inversion);
        $this->assertSame(31, $d['diasCorridos']);
        $this->assertSame(60, $d['diasRestantes']);
        $this->assertSame(34, $d['avance']);
        $this->assertSame(90417, $d['ganadoALaFecha'], '100,000 × 10.5% × 31 / 360 = 904.17');
    }

    #[Test]
    public function liquidar_con_reinversion_crea_la_nueva_inversion_con_el_capital_elegido(): void
    {
        $plazos = app(TermDeposits::class);
        $cetes = $this->cuenta('fixed_term', 10000000);
        $inversion = $plazos->crear($cetes, 10000000, '0.1000', '2026-11-04', 28);

        $this->assertSame('matured', $inversion->fresh()->status, 'Vence hoy, 2 de diciembre: por liquidar');

        $nueva = $plazos->liquidar($inversion->fresh(), 70000, '2026-12-02', 'reinvertir_todo', null, ['tasa' => '0.0980', 'dias' => 28]);

        $inversion->refresh();
        $this->assertSame('settled', $inversion->status);
        $this->assertSame(70000, $inversion->actual_interest_cents, 'El interés real capturado');
        $this->assertSame(10070000, $nueva->principal_cents, 'Reinvirtió capital + intereses');
        $this->assertSame($inversion->id, $nueva->renewed_from_id);
        $this->assertSame('0.0980', $nueva->annual_rate);
        $this->assertSame(0, $cetes->fresh()->balance_cents, 'Todo quedó invertido otra vez');
        $this->assertSame(77778, $plazos->json($inversion)['estimado'], 'Estimado: 100,000 × 10% × 28 / 360 = 777.78');
        $this->assertSame(70000, $plazos->json($inversion)['real'], 'Real vs. estimado en el historial');

        $otra = $plazos->crear($cetes, 5000000, '0.1000', '2026-11-04', 28, 'at_maturity', null, $this->cuenta('bank', 5000000));
        $plazos->liquidar($otra, 38000, '2026-12-02', 'reinvertir_capital');
        $this->assertSame(38000, $cetes->fresh()->balance_cents, 'Reinvirtió solo el capital: los intereses quedan disponibles');
    }

    #[Test]
    public function liquidar_y_transferir_el_dinero_a_otra_cuenta(): void
    {
        $plazos = app(TermDeposits::class);
        $cetes = $this->cuenta('fixed_term', 1000000);
        $banco = $this->cuenta('bank');
        $inversion = $plazos->crear($cetes, 1000000, '0.1000', '2026-11-04', 28);

        $this->assertNull($plazos->liquidar($inversion, 7000, '2026-12-02', 'transferir', $banco));

        $this->assertSame(1007000, $banco->fresh()->balance_cents);
        $this->assertSame(0, $cetes->fresh()->balance_cents);
    }

    #[Test]
    public function una_inversion_con_pago_mensual_lleva_sus_cobros(): void
    {
        $plazos = app(TermDeposits::class);
        $sofipo = $this->cuenta('fixed_term', 5000000);
        $banco = $this->cuenta('bank');
        $inversion = $plazos->crear($sofipo, 5000000, '0.1200', '2026-10-01', 182, 'monthly');

        $d = $plazos->json($inversion);
        $this->assertSame(6, $d['mensual']['pagos'], '5 pagos mensuales + el del vencimiento');
        $this->assertSame('2026-11-01', $d['mensual']['siguiente']);
        $this->assertTrue($d['mensual']['porCobrar'], 'El del 1 de noviembre ya toca');

        $plazos->cobrarMensual($inversion, 49000, '2026-11-01', $banco);
        $plazos->cobrarMensual($inversion, 49000, '2026-12-01', $banco);

        $d = $plazos->json($inversion->fresh());
        $this->assertSame(2, $d['mensual']['cobrados']);
        $this->assertSame(4, $d['mensual']['faltan']);
        $this->assertSame('2027-01-01', $d['mensual']['siguiente']);
        $this->assertFalse($d['mensual']['porCobrar']);
        $this->assertSame(98000, $d['cobrado']);
        $this->assertSame(98000, $banco->fresh()->balance_cents, 'Los intereses quedan disponibles donde elegiste');
        $this->assertSame(0, $sofipo->fresh()->balance_cents, 'El capital sigue invertido');
    }

    #[Test]
    public function solo_se_borra_una_inversion_sin_cobros(): void
    {
        $plazos = app(TermDeposits::class);
        $cetes = $this->cuenta('fixed_term', 1000000);
        $inversion = $plazos->crear($cetes, 1000000, '0.1000', '2026-12-01', 28);

        $plazos->borrar($inversion);
        $this->assertSame(1000000, $cetes->fresh()->balance_cents);
        $this->assertSame(0, TermDeposit::count());
    }

    // ---------- Acciones ----------

    #[Test]
    public function una_venta_parcial_calcula_la_ganancia_con_el_costo_promedio_y_deja_ese_costo_igual(): void
    {
        $portafolio = app(Portfolio::class);
        $bolsa = $this->cuenta('brokerage', 5000000);
        $voo = Security::create(['ticker' => 'VOO', 'name' => 'Vanguard S&P 500', 'kind' => 'etf']);

        // 10 a $9,000 + $50 y 10 a $10,000 + $50 → costo $190,100; promedio $9,505 por título
        $portafolio->comprar($bolsa, $voo, '10', '9000', 5000, '2026-10-01');
        $portafolio->comprar($bolsa, $voo, '10', '10000', 5000, '2026-11-01');
        $this->assertSame(5000000 - 19010000, $bolsa->fresh()->balance_cents);

        // Vendo 5 a $11,000 con $40 de comisión: entran $54,960; costo de lo vendido 5 × 9,505 = $47,525
        $venta = $portafolio->vender($bolsa, $voo, '5', '11000', 4000, '2026-12-01');

        $this->assertSame(743500, $venta->realized_gain_cents, '54,960 − 47,525 = 7,435');
        $this->assertSame(5000000 - 19010000 + 5496000, $bolsa->fresh()->balance_cents);

        $pos = $portafolio->resumen()['posiciones'][0];
        $this->assertSame('15', $pos['titulos']);
        $this->assertSame('9505.0000', $pos['costoPromedio'], 'La venta no cambia el costo promedio');
        $this->assertSame(14257500, $pos['costo']);

        // Una venta mayor a lo que tienes no pasa
        $this->expectException(ValidationException::class);
        $portafolio->vender($bolsa, $voo, '16', '11000', 0, '2026-12-02');
    }

    #[Test]
    public function el_resultado_del_portafolio_cuadra_con_compras_ventas_dividendos_y_comisiones(): void
    {
        $portafolio = app(Portfolio::class);
        $bolsa = $this->cuenta('brokerage', 10000000);
        $voo = Security::create(['ticker' => 'VOO', 'name' => 'Vanguard S&P 500', 'kind' => 'etf']);
        $naftrac = Security::create(['ticker' => 'NAFTRAC', 'name' => 'iShares NAFTRAC', 'kind' => 'etf']);

        $portafolio->comprar($bolsa, $voo, '2.5', '9800.50', 2900, '2026-10-01');
        $portafolio->comprar($bolsa, $naftrac, '100', '58.20', 1500, '2026-10-05');
        $portafolio->vender($bolsa, $naftrac, '40', '61.00', 900, '2026-11-15');
        $portafolio->dividendo($bolsa, $voo, 12345, '2026-11-20');
        $portafolio->precio($voo, '10250.75', '2026-12-01');
        $portafolio->precio($naftrac, '59.10', '2026-12-01');
        $portafolio->precio($naftrac, '59.40', '2026-12-01'); // el mismo día reemplaza

        $t = $portafolio->resumen()['total'];

        // Identidad: resultado = valor actual + lo que entró por ventas + dividendos − lo que costaron las compras
        $this->assertSame($t['valor'] + $t['vendido'] + $t['dividendos'] - $t['comprado'], $t['resultado']);
        $this->assertSame(2562688 + 356400, $t['valor'], 'VOO 2.5 × 10,250.75 + NAFTRAC 60 × 59.40');
        $this->assertSame(5300, $t['comisiones']);
        $this->assertSame(12345, $t['dividendos']);
        // Y el efectivo de la casa de bolsa cuadra con los mismos movimientos
        $this->assertSame(10000000 - $t['comprado'] + $t['vendido'] + $t['dividendos'], $bolsa->fresh()->balance_cents);

        // Borrar la compra de NAFTRAC deja la venta sin títulos: no se permite
        $this->expectException(ValidationException::class);
        $portafolio->borrar(StockTrade::where('security_id', $naftrac->id)->where('side', 'buy')->first());
    }

    // ---------- Patrimonio ----------

    #[Test]
    public function el_patrimonio_suma_grupos_con_el_capital_invertido_y_acciones_a_valor_actual(): void
    {
        $banco = $this->cuenta('bank', 2000000);
        $cetes = $this->cuenta('fixed_term', 10000000);
        $bolsa = $this->cuenta('brokerage', 1000000);
        $tarjeta = $this->cuenta('credit_card', -300000);
        app(TermDeposits::class)->crear($cetes, 10000000, '0.1050', '2026-11-01', 91);
        $voo = Security::create(['ticker' => 'VOO', 'name' => 'Vanguard S&P 500', 'kind' => 'etf']);
        app(Portfolio::class)->comprar($bolsa, $voo, '1', '9000', 0, '2026-11-01');
        app(Portfolio::class)->precio($voo, '9500', '2026-12-01');

        $t = app(NetWorth::class)->calcular();

        $this->assertSame(2000000, $t['available']);
        $this->assertSame(10000000, $t['passive'], 'Solo el capital: el interés ganado a la fecha no se puede disponer');
        $this->assertSame(100000 + 950000, $t['stocks'], 'Efectivo de la bolsa + posición a valor actual');
        $this->assertSame(300000, $t['debts']);
        $this->assertSame(2000000 + 10000000 + 1050000 - 300000, $t['neto']);

        $foto = app(NetWorth::class)->tomarFoto();
        $this->assertSame($t['neto'], $foto->net_worth_cents);
        app(NetWorth::class)->tomarFoto();
        $this->assertSame(1, NetWorthSnapshot::count(), 'Una foto por día');
    }

    #[Test]
    public function la_tarea_diaria_marca_vencidas_y_guarda_la_foto_de_cada_usuario(): void
    {
        $cetes = $this->cuenta('fixed_term', 1000000);
        $inversion = app(TermDeposits::class)->crear($cetes, 1000000, '0.1000', '2026-11-01', 30);
        // Como si se hubiera creado antes de vencer (venció ayer, 1 de diciembre)
        $inversion->update(['status' => 'active']);

        // El comando la pasa a "Por liquidar" y guarda la foto
        $this->artisan('vitae:finanzas-diario', ['--foto' => true])->assertSuccessful();

        $this->assertSame('matured', TermDeposit::deUsuario($this->usuario)->find($inversion->id)->status);
        $this->assertSame(1, NetWorthSnapshot::deUsuario($this->usuario)->count());
    }
}
