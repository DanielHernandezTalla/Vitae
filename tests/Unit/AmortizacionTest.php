<?php

namespace Tests\Unit;

use Carbon\CarbonImmutable;
use Modules\Finanzas\Services\Amortizacion;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * El cálculo del crédito contra la hoja de Excel del préstamo HSBC: 2.999 % mensual, pagos quincenales (15 y 30) de
 * $2,970.82, interés de cada quincena = saldo × 2.999 % ÷ 2.
 */
class AmortizacionTest extends TestCase
{
    private function hsbc(): Amortizacion
    {
        return new Amortizacion('2.9990', 'biweekly');
    }

    #[Test]
    public function el_interes_de_la_quincena_es_el_del_excel(): void
    {
        $this->assertSame(244015, $this->hsbc()->interes(16273092));   // 162,730.92 → 2,440.15
        $this->assertSame(228962, $this->hsbc()->interes(15269245));   // 152,692.45 → 2,289.62
        $this->assertSame(0, $this->hsbc()->interes(0));
    }

    #[Test]
    public function en_mensual_el_interes_es_la_tasa_completa(): void
    {
        $this->assertSame(300, (new Amortizacion('3', 'monthly'))->interes(10000));
    }

    #[Test]
    public function desde_el_saldo_de_noviembre_faltan_99_quincenas_como_en_el_excel(): void
    {
        $p = $this->hsbc()->proyectar(15269245, 297082, CarbonImmutable::parse('2026-12-15'), 15);
        $pagos = $p['pagos'];

        $this->assertTrue($p['alcanza']);
        $this->assertCount(99, $pagos);
        $this->assertSame(['fecha' => '2026-12-15', 'pago' => 297082, 'interes' => 228962, 'capital' => 68120, 'saldo' => 15201125], $pagos[0]);
        $this->assertSame('2026-12-30', $pagos[1]['fecha']);
        $this->assertSame('2027-01-15', $pagos[2]['fecha']);

        $ultimo = end($pagos);
        $this->assertSame('2031-01-15', $ultimo['fecha']);
        $this->assertSame(0, $ultimo['saldo']);
        $this->assertLessThan(297082, $ultimo['pago'], 'El último paga solo lo que falta');
        $this->assertSame(15269245, array_sum(array_column($pagos, 'capital')), 'El capital pagado es exactamente la deuda');
    }

    #[Test]
    public function si_el_pago_no_cubre_los_intereses_no_proyecta(): void
    {
        $p = $this->hsbc()->proyectar(15269245, 200000, CarbonImmutable::parse('2026-12-15'), 15);

        $this->assertFalse($p['alcanza']);
        $this->assertSame([], $p['pagos']);
    }

    #[Test]
    public function quincenas_en_febrero_y_meses_cortos(): void
    {
        $c = $this->hsbc();
        $this->assertSame('2027-02-28', $c->siguiente(CarbonImmutable::parse('2027-02-15'), 15)->toDateString());
        $this->assertSame('2027-03-15', $c->siguiente(CarbonImmutable::parse('2027-02-28'), 15)->toDateString());
        $this->assertSame('2028-02-29', $c->siguiente(CarbonImmutable::parse('2028-02-15'), 15)->toDateString());
        // Ancla en la segunda quincena (el 20): los días son 5 y 20
        $this->assertSame('2027-01-05', $c->siguiente(CarbonImmutable::parse('2026-12-20'), 20)->toDateString());
        $this->assertSame('2027-01-20', $c->siguiente(CarbonImmutable::parse('2027-01-05'), 20)->toDateString());
    }

    #[Test]
    public function mensual_respeta_el_dia_31(): void
    {
        $c = new Amortizacion('2', 'monthly');
        $this->assertSame('2027-02-28', $c->siguiente(CarbonImmutable::parse('2027-01-31'), 31)->toDateString());
        $this->assertSame('2027-03-31', $c->siguiente(CarbonImmutable::parse('2027-02-28'), 31)->toDateString());
    }
}
