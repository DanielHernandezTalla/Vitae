<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Tareas\Entities\Task;
use Modules\Tareas\Services\TaskBoard;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TareasTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Miércoles 2 de diciembre, 22:00 en Hermosillo (jueves 3 a las 05:00 UTC)
        $ahora = CarbonImmutable::parse('2026-12-03 05:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[Test]
    public function crear_editar_completar_borrar_y_deshacer(): void
    {
        $this->actingAs($this->usuarioCon('tareas'));

        $id = $this->postJson('/tareas', ['title' => '  Pagar internet  ', 'due_date' => '2026-12-04', 'priority' => true])
            ->assertCreated()
            ->assertJsonPath('tarea.title', 'Pagar internet')
            ->assertJsonPath('tarea.priority', 1)
            ->assertJsonPath('tarea.grupo', 'proximas')
            ->json('tarea.id');

        $this->putJson("/tareas/$id", ['title' => 'Pagar internet y luz', 'notes' => 'Antes del viernes'])
            ->assertOk()
            ->assertJsonPath('tarea.title', 'Pagar internet y luz')
            ->assertJsonPath('tarea.priority', 1, 'Editar sin mandar la prioridad no la cambia')
            ->assertJsonPath('tarea.due_date', '2026-12-04');

        $this->patchJson("/tareas/$id/toggle")->assertOk()->assertJsonPath('tarea.completed', true)->assertJsonPath('tarea.grupo', 'completadas');
        $this->assertNotNull(Task::find($id)->completed_at);
        $this->patchJson("/tareas/$id/toggle")->assertOk()->assertJsonPath('tarea.completed', false);
        $this->assertNull(Task::find($id)->completed_at);

        $this->deleteJson("/tareas/$id")->assertOk()->assertJsonPath('borrada', true);
        $this->assertNull(Task::find($id));
        $this->assertSoftDeleted('tasks', ['id' => $id]);

        $this->postJson("/tareas/$id/restore")->assertOk()->assertJsonPath('tarea.id', $id);
        $this->assertNotNull(Task::find($id));
    }

    #[Test]
    public function el_titulo_es_obligatorio_y_de_200_letras_maximo(): void
    {
        $this->actingAs($this->usuarioCon('tareas'));

        $this->postJson('/tareas', ['title' => '   '])->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->postJson('/tareas', ['title' => str_repeat('a', 201)])->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->postJson('/tareas', ['title' => 'Algo', 'due_date' => '02/12/2026'])->assertUnprocessable()->assertJsonValidationErrors('due_date');
    }

    #[Test]
    public function los_grupos_usan_el_dia_local_del_usuario(): void
    {
        $this->actingAs($this->usuarioCon('tareas'));
        // En UTC ya es día 3, pero en Hermosillo sigue siendo el 2
        $vencida = Task::create(['title' => 'Vencida', 'due_date' => '2026-12-01']);
        $hoy = Task::create(['title' => 'Hoy', 'due_date' => '2026-12-02']);
        $manana = Task::create(['title' => 'Mañana', 'due_date' => '2026-12-03']);
        $proxima = Task::create(['title' => 'Próxima', 'due_date' => '2026-12-10']);
        $sinFecha = Task::create(['title' => 'Sin fecha']);
        $completada = Task::create(['title' => 'Hecha', 'due_date' => '2026-11-20', 'completed_at' => now()]);

        $grupos = collect(app(TaskBoard::class)->agrupadas())->map(fn ($g) => array_column($g, 'id'));

        $this->assertSame([$vencida->id], $grupos['atrasadas']);
        $this->assertSame([$hoy->id], $grupos['hoy']);
        $this->assertSame([$manana->id], $grupos['manana']);
        $this->assertSame([$proxima->id], $grupos['proximas']);
        $this->assertSame([$sinFecha->id], $grupos['sin_fecha']);
        $this->assertSame([$completada->id], $grupos['completadas'], 'Completada y vencida no va en Atrasadas');
    }

    #[Test]
    public function cambiar_la_fecha_la_mueve_de_grupo(): void
    {
        $this->actingAs($this->usuarioCon('tareas'));
        $tarea = Task::create(['title' => 'Llamar al banco']);

        $this->putJson("/tareas/{$tarea->id}", ['due_date' => '2026-11-30'])->assertJsonPath('tarea.grupo', 'atrasadas');
        $this->putJson("/tareas/{$tarea->id}", ['due_date' => null])->assertJsonPath('tarea.grupo', 'sin_fecha');
    }

    #[Test]
    public function dentro_del_grupo_va_primero_la_prioridad_luego_la_fecha_y_el_orden_manual(): void
    {
        $this->actingAs($this->usuarioCon('tareas'));
        $a = Task::create(['title' => 'A', 'due_date' => '2026-12-20', 'position' => 1]);
        $b = Task::create(['title' => 'B', 'due_date' => '2026-12-15', 'position' => 2]);
        $c = Task::create(['title' => 'C', 'due_date' => '2026-12-20', 'priority' => 1, 'position' => 3]);
        $d = Task::create(['title' => 'D', 'due_date' => '2026-12-15', 'position' => 0]);

        $proximas = array_column(app(TaskBoard::class)->agrupadas()['proximas'], 'id');

        $this->assertSame([$c->id, $d->id, $b->id, $a->id], $proximas);
    }

    #[Test]
    public function reordenar_solo_mueve_tareas_propias(): void
    {
        $otra = $this->usuarioCon('tareas');
        $this->actingAs($otra);
        $ajena = Task::create(['title' => 'Ajena', 'position' => 7]);

        $this->actingAs($this->usuarioCon('tareas'));
        $x = Task::create(['title' => 'X', 'position' => 1]);
        $y = Task::create(['title' => 'Y', 'position' => 2]);
        $z = Task::create(['title' => 'Z', 'position' => 3]);

        $this->postJson('/tareas/reorder', ['ids' => [$z->id, $ajena->id, $x->id, $y->id]])->assertOk();

        $this->assertSame([$z->id, $x->id, $y->id], array_column(app(TaskBoard::class)->agrupadas()['sin_fecha'], 'id'));
        $this->assertSame(7, (int) Task::deUsuario($otra)->find($ajena->id)->position);
    }

    #[Test]
    public function borrar_completadas_deja_las_pendientes(): void
    {
        $this->actingAs($this->usuarioCon('tareas'));
        Task::create(['title' => 'Pendiente']);
        Task::create(['title' => 'Hecha 1', 'completed_at' => now()]);
        Task::create(['title' => 'Hecha 2', 'completed_at' => now()]);

        $this->deleteJson('/tareas/completadas')->assertOk()->assertJsonPath('borradas', 2);
        $this->assertSame(['Pendiente'], Task::pluck('title')->all());
    }

    #[Test]
    public function un_usuario_no_ve_ni_edita_tareas_de_otro(): void
    {
        $daniel = $this->usuarioCon('tareas');
        $this->actingAs($daniel);
        $mia = Task::create(['title' => 'Secreto de Daniel']);
        $mia->delete();
        $otraMia = Task::create(['title' => 'Otra de Daniel']);

        $intruso = $this->usuarioCon('tareas');
        $intruso->assignRole('Administrador');
        $this->actingAs($intruso->fresh());

        $this->get('/tareas')->assertOk()->assertDontSee('Otra de Daniel');
        $this->putJson("/tareas/{$otraMia->id}", ['title' => 'Hackeada'])->assertNotFound();
        $this->patchJson("/tareas/{$otraMia->id}/toggle")->assertNotFound();
        $this->deleteJson("/tareas/{$otraMia->id}")->assertNotFound();
        $this->postJson("/tareas/{$mia->id}/restore")->assertNotFound();

        $this->assertSame('Otra de Daniel', Task::deUsuario($daniel)->find($otraMia->id)->title);
        $this->assertNull(Task::deUsuario($daniel)->find($otraMia->id)->completed_at);
    }

    #[Test]
    public function los_formularios_sin_javascript_redirigen_a_la_lista(): void
    {
        $this->actingAs($this->usuarioCon('tareas'));

        $this->post('/tareas', ['title' => 'Sin JS'])->assertRedirect('/tareas');
        $this->assertSame(['Sin JS'], Task::pluck('title')->all());
    }
}
