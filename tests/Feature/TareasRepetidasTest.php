<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Tareas\Entities\Task;
use Modules\Tareas\Services\Repeticion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Tareas que se repiten (fase R4): al completar una se crea la siguiente; al reabrirla se quita. */
class TareasRepetidasTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Jueves 17 de diciembre, mediodía en Hermosillo
        $ahora = CarbonImmutable::parse('2026-12-17 19:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
        $this->actingAs($this->usuarioCon('tareas'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[Test]
    public function la_siguiente_fecha_cae_despues_de_hoy(): void
    {
        $r = app(Repeticion::class);
        $f = fn (?string $desde, string $cada) => $r->siguienteFecha($desde ? CarbonImmutable::parse($desde) : null, $cada)->toDateString();

        $this->assertSame('2026-12-18', $f('2026-12-17', 'daily'));
        $this->assertSame('2026-12-18', $f('2026-12-10', 'daily'));      // atrasada: no deja la siguiente en el pasado
        $this->assertSame('2026-12-21', $f('2026-12-18', 'weekdays'));   // viernes → lunes
        $this->assertSame('2026-12-24', $f('2026-12-17', 'weekly'));
        $this->assertSame('2026-12-31', $f('2026-12-17', 'biweekly'));
        $this->assertSame('2027-01-10', $f('2026-12-10', 'monthly'));    // la luz del 10, pagada tarde
        $this->assertSame('2027-02-28', $f('2027-01-31', 'monthly'));
        $this->assertSame('2027-12-17', $f('2026-12-17', 'yearly'));
        $this->assertSame('2026-12-18', $f(null, 'daily'));
    }

    #[Test]
    public function completar_crea_la_siguiente_y_reabrir_la_quita(): void
    {
        $id = $this->postJson('/tareas', ['title' => 'Revisar recibo de luz', 'due_date' => '2026-12-10', 'priority' => 1, 'repeat' => 'monthly', 'notes' => 'CFE'])
            ->assertCreated()->assertJsonPath('tarea.repeat', 'monthly')->json('tarea.id');

        $r = $this->patchJson("/tareas/$id/toggle")->assertOk()
            ->assertJsonPath('tarea.completed', true)
            ->assertJsonPath('siguiente.due_date', '2027-01-10')
            ->assertJsonPath('siguiente.repeat', 'monthly')
            ->assertJsonPath('siguiente.priority', 1)
            ->assertJsonPath('mensaje', '¡Listo! La siguiente queda para el 10 de enero de 2027.');
        $siguiente = $r->json('siguiente.id');
        $this->assertSame('CFE', Task::find($siguiente)->notes);

        // Reabrir (Deshacer) quita la siguiente; completar otra vez la vuelve a crear una sola vez
        $this->patchJson("/tareas/$id/toggle")->assertOk()->assertJsonPath('quitada', $siguiente)->assertJsonPath('siguiente', null);
        $this->assertNull(Task::find($siguiente));
        $this->patchJson("/tareas/$id/toggle")->assertOk();
        $this->assertSame(1, Task::where('title', 'Revisar recibo de luz')->whereNull('completed_at')->count());

        // Si la siguiente ya se completó, reabrir la anterior no la toca
        $nueva = Task::where('title', 'Revisar recibo de luz')->whereNull('completed_at')->value('id');
        $this->patchJson("/tareas/$nueva/toggle")->assertOk()->assertJsonPath('siguiente.due_date', '2027-02-10');
        $this->patchJson("/tareas/$id/toggle")->assertOk()->assertJsonPath('quitada', null);
        $this->assertNotNull(Task::find($nueva)->completed_at);
    }

    #[Test]
    public function sin_fecha_queda_para_hoy_y_sin_repetir_no_crea_nada(): void
    {
        $this->postJson('/tareas', ['title' => 'Regar plantas', 'repeat' => 'weekdays'])->assertCreated()
            ->assertJsonPath('tarea.due_date', '2026-12-17');
        $this->postJson('/tareas', ['title' => 'X', 'repeat' => 'cada rato'])->assertUnprocessable();

        $id = $this->postJson('/tareas', ['title' => 'Una vez'])->json('tarea.id');
        $this->patchJson("/tareas/$id/toggle")->assertOk()->assertJsonPath('siguiente', null);

        // Quitar la repetición al editar
        $id = $this->postJson('/tareas', ['title' => 'Gym', 'repeat' => 'daily'])->json('tarea.id');
        $this->putJson("/tareas/$id", ['repeat' => ''])->assertOk()->assertJsonPath('tarea.repeat', null);
        $this->patchJson("/tareas/$id/toggle")->assertOk()->assertJsonPath('siguiente', null);
    }

    #[Test]
    public function no_completa_las_de_otro_usuario(): void
    {
        $id = $this->postJson('/tareas', ['title' => 'Mía', 'repeat' => 'daily'])->json('tarea.id');
        $this->actingAs($this->usuarioCon('tareas'));
        $this->patchJson("/tareas/$id/toggle")->assertNotFound();
        $this->assertSame(0, Task::withoutGlobalScopes()->where('title', 'Mía')->whereNotNull('completed_at')->count());
    }
}
