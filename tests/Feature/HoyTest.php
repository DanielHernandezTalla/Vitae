<?php

namespace Tests\Feature;

use App\Services\UserClock;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Services\Ledger;
use Modules\Finanzas\Services\TermDeposits;
use Modules\Rutina\Entities\Habit;
use Modules\Semana\Entities\ScheduleEntry;
use Modules\Semana\Entities\ScheduleRow;
use Modules\Tareas\Entities\Task;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pantalla Hoy (Fase 5). "Ahora" es el miércoles 2 de diciembre de 2026, 7:30 en Hermosillo (14:30 UTC):
 * toca el bloque Mañana y el día local es el 2 aunque en otras zonas ya sea otro.
 */
class HoyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $ahora = CarbonImmutable::parse('2026-12-02 14:30:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function entrar(string ...$permisos): void
    {
        $usuario = $this->usuarioCon(...$permisos);
        $usuario->forceFill(['timezone' => 'America/Hermosillo'])->save();
        $this->actingAs($usuario->fresh());
        app()->forgetScopedInstances();
    }

    #[Test]
    public function hoy_trae_cada_bloque_en_la_fecha_local(): void
    {
        $this->entrar('tareas', 'rutina', 'semana', 'diario', 'finanzas');

        // Rutina: dos pasos de la mañana (uno hecho), uno de la noche y uno que no aplica el miércoles
        $cafe = Habit::create(['name' => 'Café', 'block' => 'morning', 'position' => 1]);
        Habit::create(['name' => 'Tender la cama', 'block' => 'morning', 'position' => 2]);
        Habit::create(['name' => 'Solo lunes', 'block' => 'morning', 'position' => 3, 'days_of_week' => [1]]);
        Habit::create(['name' => 'Leer', 'block' => 'night', 'position' => 1]);
        $this->postJson("/rutina/pasos/{$cafe->id}/toggle", ['date' => '2026-12-02'])->assertOk()->assertJsonPath('hecho', true);

        // Pendientes: uno atrasado, uno de hoy, uno sin fecha, uno de mañana (no entra) y uno completado (no entra)
        Task::create(['title' => 'Atrasado', 'due_date' => '2026-11-30', 'position' => 1]);
        Task::create(['title' => 'De hoy', 'due_date' => '2026-12-02', 'position' => 2]);
        Task::create(['title' => 'Sin fecha', 'position' => 3]);
        Task::create(['title' => 'De mañana', 'due_date' => '2026-12-03', 'position' => 4]);
        Task::create(['title' => 'Hecho', 'due_date' => '2026-12-02', 'position' => 5, 'completed_at' => now()]);

        // Mi semana: lo que ya pasó no sale; lo que está pasando sale como "ahora"
        $fila = ScheduleRow::firstOrFail();
        foreach ([['Gym', '05:20', '06:30'], ['Desayuno', '07:00', '08:00'], ['Trabajo', '08:30', '17:00']] as $i => [$titulo, $de, $a]) {
            ScheduleEntry::create(['schedule_row_id' => $fila->id, 'date' => '2026-12-02', 'title' => $titulo, 'start_time' => $de, 'end_time' => $a, 'position' => $i, 'status' => 'planned']);
        }

        // Finanzas: un gasto de hoy y una inversión vencida
        $banco = Account::create(['name' => 'Banco', 'kind' => 'bank', 'opening_balance_cents' => 100_000, 'opened_on' => '2026-01-01']);
        app(Ledger::class)->recalcular($banco);
        app(Ledger::class)->gasto($banco->fresh(), 2_550, Category::where('type', 'expense')->firstOrFail(), '2026-12-02');
        $plazo = Account::create(['name' => 'Plazo', 'kind' => 'fixed_term', 'opening_balance_cents' => 50_000, 'opened_on' => '2026-01-01']);
        app(TermDeposits::class)->crear($plazo, 50_000, '0.1000', '2026-11-01', 28, 'at_maturity', 'Cajita');

        $json = $this->getJson('/')->assertOk()
            ->assertJsonPath('fecha', '2026-12-02')
            ->assertJsonPath('saludo', 'Buenos días')
            ->assertJsonPath('animo.mood', null)
            ->assertJsonPath('rutina.bloque', 'morning')
            ->assertJsonPath('rutina.pasos.0.name', 'Café')
            ->assertJsonPath('rutina.pasos.0.hecho', true)
            ->assertJsonPath('rutina.avanceDia', 33)
            ->assertJsonPath('agenda.entradas.0.title', 'Desayuno')
            ->assertJsonPath('agenda.entradas.0.ahora', true)
            ->assertJsonPath('agenda.entradas.1.ahora', false)
            ->assertJsonPath('tareas.total', 3)
            ->assertJsonPath('tareas.pendientes', 4)
            ->assertJsonPath('finanzas.gastadoHoy', 2_550)
            ->assertJsonPath('finanzas.porLiquidar.0.nombre', 'Cajita')
            ->json();

        $this->assertSame(['Café', 'Tender la cama'], array_column($json['rutina']['pasos'], 'name'));
        $this->assertSame(['Atrasado', 'De hoy', 'Sin fecha'], array_column($json['tareas']['lista'], 'title'));
        $this->assertCount(2, $json['agenda']['entradas']);

        // El ánimo se guarda en el diario de hoy y Hoy lo muestra
        $this->putJson('/diario/2026-12-02', ['mood' => 4])->assertOk();
        $this->getJson('/')->assertJsonPath('animo.mood', 4);

        $this->get('/')->assertOk()->assertSee('Miércoles 2 de diciembre')->assertSee('hoyApp', false);
    }

    #[Test]
    public function hoy_solo_trae_los_bloques_permitidos(): void
    {
        $this->entrar('tareas');

        $this->getJson('/')->assertOk()
            ->assertJsonPath('animo', null)
            ->assertJsonPath('rutina', null)
            ->assertJsonPath('agenda', null)
            ->assertJsonPath('finanzas', null)
            ->assertJsonPath('tareas.total', 0);

        $this->get('/')->assertOk()->assertDontSee('/diario/')->assertDontSee('/finanzas/plazos');
    }

    #[Test]
    public function hoy_no_muestra_lo_de_otro_usuario(): void
    {
        $this->entrar('tareas', 'rutina');
        Task::create(['title' => 'Secreto ajeno', 'due_date' => '2026-12-02', 'position' => 1]);
        Habit::create(['name' => 'Paso ajeno', 'block' => 'morning', 'position' => 1]);

        $this->entrar('tareas', 'rutina');
        $this->getJson('/')->assertOk()
            ->assertJsonPath('tareas.total', 0)
            ->assertJsonPath('rutina.pasos', [])
            ->assertDontSee('Secreto ajeno');
    }

    #[Test]
    public function en_la_noche_toca_el_bloque_noche_y_el_dia_local(): void
    {
        // 23:30 en Hermosillo = 06:30 del día siguiente en UTC
        $ahora = CarbonImmutable::parse('2026-12-03 06:30:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
        $this->entrar('rutina');
        app()->forgetInstance(UserClock::class);

        $this->getJson('/')->assertOk()
            ->assertJsonPath('fecha', '2026-12-02')
            ->assertJsonPath('saludo', 'Buenas noches')
            ->assertJsonPath('momento', 'noche')
            ->assertJsonPath('rutina.bloque', 'night');
    }
}
