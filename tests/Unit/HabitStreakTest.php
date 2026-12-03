<?php

namespace Tests\Unit;

use Carbon\CarbonImmutable;
use Modules\Rutina\Entities\Habit;
use Modules\Rutina\Services\HabitStreak;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Racha y cumplimiento. "Hoy" es el miércoles 2 de diciembre de 2026 (hora local del usuario). */
class HabitStreakTest extends TestCase
{
    private CarbonImmutable $hoy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hoy = CarbonImmutable::parse('2026-12-02', 'America/Hermosillo');
    }

    private function paso(string $bloque = 'morning', ?array $dias = null): Habit
    {
        return new Habit(['name' => 'Paso', 'block' => $bloque, 'days_of_week' => $dias]);
    }

    private function calcular(Habit $paso, array $fechas, ?string $creado = null): array
    {
        return (new HabitStreak)->calcular($paso, $fechas, $this->hoy, $creado ? CarbonImmutable::parse($creado, 'America/Hermosillo') : null);
    }

    #[Test]
    public function hoy_sin_marcar_no_rompe_la_racha(): void
    {
        $r = $this->calcular($this->paso(), ['2026-11-30', '2026-12-01'], '2026-11-30');

        $this->assertSame(2, $r['actual']);
        $this->assertSame(2, $r['mejor']);
        $this->assertSame(100, $r['porcentaje'], 'Hoy sin marcar no baja el cumplimiento');
    }

    #[Test]
    public function hoy_marcado_suma_a_la_racha(): void
    {
        $r = $this->calcular($this->paso(), ['2026-12-01', '2026-12-02'], '2026-12-01');

        $this->assertSame(2, $r['actual']);
    }

    #[Test]
    public function los_dias_que_no_aplican_no_rompen_la_racha(): void
    {
        // Gym de martes a domingo: el lunes 30 no aplica
        $gym = $this->paso('morning', [2, 3, 4, 5, 6, 7]);
        $r = $this->calcular($gym, ['2026-11-28', '2026-11-29', '2026-12-01', '2026-12-02'], '2026-11-28');

        $this->assertSame(4, $r['actual']);
        $this->assertSame(4, $r['mejor']);
        $this->assertSame(100, $r['porcentaje']);
    }

    #[Test]
    public function un_dia_que_aplica_sin_marcar_rompe_la_racha(): void
    {
        $r = $this->calcular($this->paso(), ['2026-11-28', '2026-11-29', '2026-12-01'], '2026-11-28');

        $this->assertSame(1, $r['actual']);
        $this->assertSame(2, $r['mejor']);
        $this->assertSame(75, $r['porcentaje'], '3 de 4 días (sábado a martes; hoy no cuenta sin marcar)');
    }

    #[Test]
    public function el_cumplimiento_es_de_los_ultimos_30_dias_desde_que_existe_el_paso(): void
    {
        // Creado el lunes 23: del 23 al 1 son 9 días; 5 marcados
        $r = $this->calcular($this->paso(), ['2026-11-23', '2026-11-25', '2026-11-27', '2026-11-29', '2026-12-01'], '2026-11-23');
        $this->assertSame(56, $r['porcentaje']);

        // Con más de 30 días de historia, solo cuentan los últimos 30 (3 nov al 2 dic, hoy sin marcar: 29 días)
        $todos = [];
        for ($d = CarbonImmutable::parse('2026-10-01', 'America/Hermosillo'); $d->lessThan($this->hoy); $d = $d->addDay()) {
            if ($d->greaterThanOrEqualTo(CarbonImmutable::parse('2026-11-03', 'America/Hermosillo'))) {
                $todos[] = $d->toDateString();
            }
        }
        $r = $this->calcular($this->paso(), $todos, '2026-10-01');
        $this->assertSame(100, $r['porcentaje']);
        $this->assertSame(29, $r['actual']);
    }

    #[Test]
    public function sin_dias_que_apliquen_no_hay_porcentaje(): void
    {
        // Creado hoy, solo los lunes, y hoy es miércoles
        $r = $this->calcular($this->paso('morning', [1]), [], '2026-12-02');

        $this->assertSame(0, $r['actual']);
        $this->assertNull($r['porcentaje']);
    }

    #[Test]
    public function los_pasos_semanales_cuentan_por_semana(): void
    {
        $unas = $this->paso('weekly');

        // Semana del 16 (miércoles 18) y del 23 (lunes 23); la actual (30 nov–6 dic) sin marcar no rompe
        $r = $this->calcular($unas, ['2026-11-18', '2026-11-23'], '2026-11-16');
        $this->assertSame(2, $r['actual']);
        $this->assertSame(100, $r['porcentaje']);

        // Marcada esta semana: 3 seguidas
        $r = $this->calcular($unas, ['2026-11-18', '2026-11-23', '2026-12-01'], '2026-11-16');
        $this->assertSame(3, $r['actual']);

        // Una semana sin marcar en medio rompe la racha
        $r = $this->calcular($unas, ['2026-11-11', '2026-11-23'], '2026-11-09');
        $this->assertSame(1, $r['actual']);
        $this->assertSame(1, $r['mejor']);
    }

    #[Test]
    public function las_marcas_anteriores_a_su_creacion_tambien_cuentan(): void
    {
        // Se corrigió la semana pasada después de crear el paso el martes
        $r = $this->calcular($this->paso(), ['2026-11-29', '2026-11-30', '2026-12-01'], '2026-12-01');

        $this->assertSame(3, $r['actual']);
    }
}
