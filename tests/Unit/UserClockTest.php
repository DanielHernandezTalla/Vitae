<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\UserClock;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class UserClockTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function relojEn(string $instanteUtc, ?string $zona = 'America/Hermosillo'): UserClock
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse($instanteUtc, 'UTC'));
        $usuario = new User;
        $usuario->timezone = $zona;

        return UserClock::for($usuario);
    }

    #[Test]
    public function hoy_es_el_dia_local_del_usuario_no_el_del_servidor(): void
    {
        // 3 de diciembre 05:00 UTC = 2 de diciembre 22:00 en Hermosillo (UTC−7)
        $reloj = $this->relojEn('2026-12-03 05:00:00');

        $this->assertSame('2026-12-02', $reloj->todayString());
        $this->assertSame(22, $reloj->now()->hour);
        $this->assertSame('America/Hermosillo', $reloj->now()->timezoneName);
    }

    #[Test]
    public function otra_zona_horaria_da_otro_dia(): void
    {
        $this->assertSame('2026-12-03', $this->relojEn('2026-12-03 05:00:00', 'Europe/Madrid')->todayString());
    }

    #[Test]
    public function sin_usuario_usa_la_zona_por_defecto(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-03 05:00:00', 'UTC'));

        $this->assertSame(UserClock::ZONA_DEFAULT, UserClock::for(null)->timezone());
        $this->assertSame('2026-12-02', UserClock::for(null)->todayString());
    }

    #[Test]
    public function el_lunes_de_la_semana_y_el_dia_iso(): void
    {
        $reloj = $this->relojEn('2026-12-03 05:00:00'); // miércoles 2 de diciembre local

        $this->assertSame('2026-11-30', $reloj->mondayOf()->toDateString());
        $this->assertSame(3, $reloj->isoDay());
        $this->assertSame('2026-11-30', $reloj->mondayOf('2026-12-06')->toDateString()); // domingo
        $this->assertSame(7, $reloj->isoDay('2026-12-06'));
        $this->assertSame('2026-12-07', $reloj->mondayOf('2026-12-07')->toDateString()); // lunes siguiente
    }

    #[Test]
    public function una_fecha_de_calendario_no_cambia_de_dia_al_interpretarla(): void
    {
        $reloj = $this->relojEn('2026-12-03 05:00:00', 'America/Tijuana');

        // Un DATE leído de la base llega como medianoche en la zona de la app (UTC); sigue siendo el día 2
        $this->assertSame('2026-12-02', $reloj->parse(CarbonImmutable::parse('2026-12-02', 'UTC'))->toDateString());
    }

    #[Test]
    public function un_dia_futuro_se_detecta_con_la_hora_local(): void
    {
        $reloj = $this->relojEn('2026-12-03 05:00:00');

        $this->assertTrue($reloj->isFuture('2026-12-03'));
        $this->assertFalse($reloj->isFuture('2026-12-02'));
    }
}
