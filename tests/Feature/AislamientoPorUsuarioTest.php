<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use LogicException;
use Modules\Diario\Entities\JournalEntry;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\AccountRate;
use Modules\Rutina\Entities\Habit;
use Modules\Rutina\Entities\HabitLog;
use Modules\Tareas\Entities\Task;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** BelongsToUser: cada quien ve solo sus datos, aunque sea administrador. */
class AislamientoPorUsuarioTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function al_crear_se_asigna_el_usuario_en_sesion(): void
    {
        $daniel = $this->usuarioCon();
        $this->actingAs($daniel);

        $tarea = Task::create(['title' => 'Pagar la luz']);

        $this->assertSame($daniel->id, (int) $tarea->user_id);
    }

    #[Test]
    public function un_usuario_no_ve_los_datos_de_otro(): void
    {
        $daniel = $this->usuarioCon();
        $otra = $this->usuarioCon();

        $this->actingAs($daniel);
        $tarea = Task::create(['title' => 'Mío']);
        JournalEntry::create(['date' => '2026-12-02', 'mood' => 4, 'body' => 'Buen día']);

        $this->actingAs($otra);
        $this->assertNull(Task::find($tarea->id));
        $this->assertSame(0, Task::count());
        $this->assertSame(0, JournalEntry::count());

        $this->actingAs($daniel);
        $this->assertSame(1, Task::count());
    }

    #[Test]
    public function un_administrador_tampoco_ve_los_datos_de_otro(): void
    {
        $daniel = $this->usuarioCon();
        $admin = $this->usuarioCon();
        $admin->assignRole('Administrador');

        $this->actingAs($daniel);
        Task::create(['title' => 'Privado']);

        $this->actingAs($admin->fresh());
        $this->assertSame(0, Task::count());
    }

    #[Test]
    public function las_tablas_hijas_se_filtran_por_su_padre(): void
    {
        $daniel = $this->usuarioCon();
        $otra = $this->usuarioCon();

        $this->actingAs($daniel);
        $paso = Habit::create(['name' => 'Tender la cama', 'block' => 'morning']);
        HabitLog::create(['habit_id' => $paso->id, 'date' => '2026-12-02']);
        $cuenta = Account::create(['name' => 'Supertasas', 'kind' => 'demand_yield', 'opened_on' => '2026-12-01']);
        AccountRate::create(['account_id' => $cuenta->id, 'annual_rate' => '0.1200', 'effective_from' => '2026-12-01']);

        $this->actingAs($otra);
        $this->assertSame(0, HabitLog::count());
        $this->assertSame(0, AccountRate::count());

        $this->actingAs($daniel);
        $this->assertSame(1, HabitLog::count());
        $this->assertSame('0.1200', AccountRate::first()->annual_rate);
    }

    #[Test]
    public function sin_sesion_no_se_ve_nada_ni_se_puede_crear_sin_usuario(): void
    {
        $daniel = $this->usuarioCon();
        $this->actingAs($daniel);
        Task::create(['title' => 'Algo']);
        auth()->logout();

        $this->assertSame(0, Task::count());
        $this->assertSame(1, Task::deUsuario($daniel)->count());

        $this->expectException(LogicException::class);
        Task::create(['title' => 'Sin dueño']);
    }

    #[Test]
    public function las_fechas_de_dia_se_guardan_y_leen_sin_cambiar(): void
    {
        $this->actingAs($this->usuarioCon());

        $tarea = Task::create(['title' => 'Con fecha', 'due_date' => '2026-12-31']);

        $this->assertSame('2026-12-31', $tarea->fresh()->due_date->toDateString());
    }
}
