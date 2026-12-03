<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Semana\Entities\ScheduleEntry;
use Modules\Semana\Entities\ScheduleItem;
use Modules\Semana\Entities\ScheduleRow;
use Modules\Semana\Entities\ScheduleTag;
use Modules\Semana\Entities\ScheduleWeek;
use Modules\Semana\Entities\WeekNote;
use Modules\Semana\Services\WeekPlanner;
use Modules\Tareas\Entities\Task;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Mi semana y WeekPlanner. "Hoy" es el miércoles 2 de diciembre de 2026 en Hermosillo. */
class SemanaTest extends TestCase
{
    use DatabaseTransactions;

    private const LUNES = '2026-11-30';

    protected function setUp(): void
    {
        parent::setUp();
        $ahora = CarbonImmutable::parse('2026-12-02 15:00:00', 'UTC'); // 8:00 local
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function usuario(string ...$permisos): User
    {
        $usuario = $this->usuarioCon(...($permisos ?: ['semana']));
        $this->actingAs($usuario);

        return $usuario;
    }

    private function fila(string $nombre = 'Gym'): ScheduleRow
    {
        return ScheduleRow::where('name', $nombre)->firstOrFail();
    }

    private function item(int $dia, string $titulo, array $extra = []): ScheduleItem
    {
        return ScheduleItem::create($extra + [
            'schedule_row_id' => $this->fila()->id, 'day_of_week' => $dia, 'title' => $titulo,
            'start_time' => '05:20', 'end_time' => '06:30', 'position' => 1,
        ]);
    }

    private function planner(): WeekPlanner
    {
        return app(WeekPlanner::class);
    }

    private function lunes(string $fecha = self::LUNES): CarbonImmutable
    {
        return CarbonImmutable::parse($fecha, 'America/Hermosillo');
    }

    #[Test]
    public function la_semana_se_arma_desde_la_plantilla_una_sola_vez(): void
    {
        $this->usuario();
        $this->item(2, 'Gym');
        $this->item(5, 'Gym');

        $this->planner()->ensureWeek($this->lunes());
        $entradas = ScheduleEntry::orderBy('date')->get();
        $this->assertSame(['2026-12-01', '2026-12-04'], $entradas->map(fn ($e) => $e->date->toDateString())->all());
        $this->assertSame('05:20', WeekPlanner::hora($entradas[0]->start_time));
        $this->assertFalse($entradas[0]->is_customized);

        // Abrirla otra vez no duplica; quitarle todo no la vuelve a llenar
        $this->planner()->ensureWeek($this->lunes('2026-12-03'));
        $this->assertSame(2, ScheduleEntry::count());
        ScheduleEntry::query()->delete();
        $this->planner()->ensureWeek($this->lunes());
        $this->assertSame(0, ScheduleEntry::count());
        $this->assertSame(1, ScheduleWeek::count());
    }

    #[Test]
    public function cambiar_la_semana_tipo_actualiza_los_dias_futuros_no_los_pasados(): void
    {
        $this->usuario();
        $lunes = $this->item(1, 'Gym lunes');
        $viernes = $this->item(5, 'Gym viernes');
        $this->planner()->ensureWeek($this->lunes());
        $this->planner()->ensureWeek($this->lunes('2026-12-07'));

        $this->putJson("/semana/plantilla/actividades/{$lunes->id}", ['title' => 'Descanso'])->assertOk()->assertJsonPath('item.title', 'Descanso');
        $this->putJson("/semana/plantilla/actividades/{$viernes->id}", ['title' => 'Gym largo', 'start_time' => '5:00'])->assertOk()
            ->assertJsonPath('item.start_time', '05:00');

        $titulo = fn (string $fecha) => ScheduleEntry::where('date', $fecha)->value('title');
        $this->assertSame('Gym lunes', $titulo('2026-11-30'), 'El lunes pasado se queda como historial');
        $this->assertSame('Descanso', $titulo('2026-12-07'), 'El lunes que viene sí cambia');
        $this->assertSame('Gym largo', $titulo('2026-12-04'));
        $this->assertSame('Gym largo', $titulo('2026-12-11'));
        $this->assertSame(4, ScheduleEntry::count(), 'No se duplican');

        // Mover el viernes al sábado
        $this->putJson("/semana/plantilla/actividades/{$viernes->id}", ['day_of_week' => 6])->assertOk();
        $this->assertNull($titulo('2026-12-04'));
        $this->assertSame('Gym largo', $titulo('2026-12-05'));

        // Una actividad nueva llega a las semanas ya armadas, solo en días futuros
        $this->postJson('/semana/plantilla/actividades', ['schedule_row_id' => $this->fila()->id, 'day_of_week' => 2, 'title' => 'Correr'])
            ->assertCreated();
        $this->assertNull($titulo('2026-12-01'), 'El martes 1 ya pasó');
        $this->assertSame('Correr', $titulo('2026-12-08'));
    }

    #[Test]
    public function un_cambio_de_una_sola_semana_no_toca_la_plantilla_ni_lo_pisa_la_plantilla(): void
    {
        $this->usuario();
        $item = $this->item(4, 'Novia desde las 19:00');
        $this->planner()->ensureWeek($this->lunes());
        $entrada = ScheduleEntry::firstOrFail();

        $this->patchJson("/semana/entradas/{$entrada->id}", ['title' => 'Este jueves no hay visita'])->assertOk()
            ->assertJsonPath('entrada.is_customized', true)
            ->assertJsonPath('entrada.title', 'Este jueves no hay visita');
        $this->assertSame('Novia desde las 19:00', $item->fresh()->title);

        // Cambiar la plantilla después no pisa la de esta semana
        $this->putJson("/semana/plantilla/actividades/{$item->id}", ['title' => 'Novia'])->assertOk();
        $this->assertSame('Este jueves no hay visita', $entrada->fresh()->title);
        $this->assertSame(1, ScheduleEntry::count());

        // Guardar sin cambiar nada no la marca como personalizada
        $otra = ScheduleEntry::create(['schedule_row_id' => $this->fila()->id, 'date' => '2026-12-03', 'title' => 'X', 'start_time' => '05:20']);
        $this->patchJson("/semana/entradas/{$otra->id}", ['title' => 'X', 'start_time' => '05:20'])->assertOk()
            ->assertJsonPath('entrada.is_customized', false);
    }

    #[Test]
    public function quitar_una_actividad_de_la_plantilla_conserva_el_historial(): void
    {
        $this->usuario();
        $martes = $this->item(2, 'Gym');
        $viernes = $this->item(5, 'Gym');
        $this->planner()->ensureWeek($this->lunes());

        $this->deleteJson("/semana/plantilla/actividades/{$martes->id}")->assertOk();
        $this->deleteJson("/semana/plantilla/actividades/{$viernes->id}")->assertOk();

        $this->assertSame(['2026-12-01'], ScheduleEntry::pluck('date')->map(fn ($d) => $d->toDateString())->all());
        $this->assertNull(ScheduleEntry::first()->schedule_item_id);
        $this->assertSame(0, ScheduleItem::count());
    }

    #[Test]
    public function marcar_hecha_u_omitida_solo_hoy_o_dias_pasados(): void
    {
        $this->usuario();
        $this->item(3, 'Gym');
        $this->item(4, 'Gym');
        $this->planner()->ensureWeek($this->lunes());
        [$hoy, $manana] = ScheduleEntry::orderBy('date')->get();

        $this->patchJson("/semana/entradas/{$hoy->id}", ['status' => 'done'])->assertOk()
            ->assertJsonPath('entrada.status', 'done')->assertJsonPath('entrada.is_customized', false);
        $this->patchJson("/semana/entradas/{$hoy->id}", ['status' => 'skipped'])->assertOk()->assertJsonPath('entrada.status', 'skipped');
        $this->patchJson("/semana/entradas/{$manana->id}", ['status' => 'done'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->patchJson("/semana/entradas/{$hoy->id}", ['status' => 'hecha'])->assertUnprocessable();
    }

    #[Test]
    public function agregar_y_quitar_actividades_de_una_sola_semana(): void
    {
        $this->usuario();
        $etiqueta = ScheduleTag::where('name', 'Cocinar')->firstOrFail();

        $id = $this->postJson('/semana/entradas', [
            'date' => '2026-12-06', 'schedule_row_id' => $this->fila('Tarde y noche')->id, 'schedule_tag_id' => $etiqueta->id,
            'title' => 'Comida familiar', 'start_time' => '14:00',
        ])->assertCreated()
            ->assertJsonPath('entrada.item_id', null)
            ->assertJsonPath('entrada.is_customized', true)
            ->assertJsonPath('entrada.tag_id', $etiqueta->id)
            ->json('entrada.id');
        $this->assertSame(1, ScheduleWeek::count(), 'Agregar arma la semana');
        $this->assertSame(0, ScheduleItem::count());

        // Moverla a otro día de la misma semana sí; a otra semana no
        $this->patchJson("/semana/entradas/$id", ['date' => '2026-12-05'])->assertOk()->assertJsonPath('entrada.date', '2026-12-05');
        $this->patchJson("/semana/entradas/$id", ['date' => '2026-12-07'])->assertUnprocessable();

        $this->deleteJson("/semana/entradas/$id")->assertOk();
        $this->assertSame(0, ScheduleEntry::count());
    }

    #[Test]
    public function mi_semana_junta_plan_avance_de_rutina_y_tareas(): void
    {
        $this->usuario('semana', 'rutina', 'tareas');
        $this->item(3, 'Gym');
        Task::create(['title' => 'Pagar la luz', 'due_date' => '2026-12-03', 'priority' => 0, 'position' => 1]);
        Task::create(['title' => 'Fuera de la semana', 'due_date' => '2026-12-09', 'priority' => 0, 'position' => 2]);

        $this->get('/semana')->assertOk()
            ->assertSee('Semana del 30 de noviembre al 6 de diciembre')
            ->assertViewHas('datos', function ($d) {
                return count($d['entradas']) === 1
                    && $d['entradas'][0]['date'] === '2026-12-02'
                    && $d['dia'] === '2026-12-02'
                    && array_column($d['tareas'], 'title') === ['Pagar la luz']
                    && array_key_exists('2026-12-02', $d['avance'])
                    && $d['avance']['2026-12-03'] === null; // futuro
            });

        $this->get('/semana/2026-12-03')->assertRedirect('/semana/2026-11-30');
        $this->get('/semana/2026-12-07')->assertOk()->assertViewHas('datos', fn ($d) => $d['dia'] === '2026-12-07');

        // Sin permisos de rutina y tareas, no salen
        $this->usuario('semana');
        $this->get('/semana')->assertOk()->assertViewHas('datos', fn ($d) => $d['avance'] === null && $d['tareas'] === null);
    }

    #[Test]
    public function filas_etiquetas_y_notas(): void
    {
        $this->usuario();
        $this->get('/semana/plantilla')->assertOk()->assertSee('Semana tipo');

        $fila = $this->postJson('/semana/filas', ['name' => 'Estudio'])->assertCreated()->json('fila');
        $this->putJson("/semana/filas/{$fila['id']}", ['name' => 'Estudiar'])->assertOk()->assertJsonPath('fila.name', 'Estudiar');
        $ids = ScheduleRow::orderBy('position')->pluck('id')->all();
        $this->postJson('/semana/filas/reorder', ['ids' => array_reverse($ids)])->assertOk();
        $this->assertSame(1, ScheduleRow::find($fila['id'])->position);

        $etiqueta = $this->postJson('/semana/etiquetas', ['name' => 'Estudio', 'color' => '#2e9bd6'])->assertCreated()
            ->assertJsonPath('etiqueta.color', '#2E9BD6')->json('etiqueta');
        $this->postJson('/semana/etiquetas', ['name' => 'Mal', 'color' => 'azul'])->assertJsonValidationErrors('color');

        // Borrar una etiqueta deja sus actividades sin etiqueta; borrar una fila se lleva sus actividades
        $item = ScheduleItem::create(['schedule_row_id' => $fila['id'], 'schedule_tag_id' => $etiqueta['id'], 'day_of_week' => 6, 'title' => 'Repasar']);
        $this->planner()->ensureWeek($this->lunes());
        $this->deleteJson("/semana/etiquetas/{$etiqueta['id']}")->assertOk();
        $this->assertNull($item->fresh()->schedule_tag_id);
        $this->assertNull(ScheduleEntry::where('title', 'Repasar')->value('schedule_tag_id'));
        $this->deleteJson("/semana/filas/{$fila['id']}")->assertOk();
        $this->assertSame(0, ScheduleItem::count());
        $this->assertSame(0, ScheduleEntry::count());

        $nota = $this->postJson('/semana/notas', ['title' => 'Cocina', 'body' => "Lunes: lonche\nMiércoles: viernes"])->assertCreated()->json('nota');
        $this->assertSame(['Lunes: lonche', 'Miércoles: viernes'], WeekNote::find($nota['id'])->lines());
        $this->putJson("/semana/notas/{$nota['id']}", ['title' => 'Cocina', 'body' => 'Solo lunes'])->assertOk()->assertJsonPath('nota.body', 'Solo lunes');
        $this->get('/semana')->assertOk()->assertSee('Solo lunes');
        $this->deleteJson("/semana/notas/{$nota['id']}")->assertOk();
    }

    #[Test]
    public function lo_de_otro_usuario_no_existe(): void
    {
        $this->usuario();
        $ajeno = $this->item(3, 'Privado');
        $this->planner()->ensureWeek($this->lunes());
        $entrada = ScheduleEntry::firstOrFail();
        $fila = $this->fila();
        $etiqueta = ScheduleTag::firstOrFail();
        $nota = WeekNote::create(['title' => 'Mía', 'body' => 'x']);

        $this->usuario();
        $this->patchJson("/semana/entradas/{$entrada->id}", ['status' => 'done'])->assertNotFound();
        $this->deleteJson("/semana/entradas/{$entrada->id}")->assertNotFound();
        $this->putJson("/semana/plantilla/actividades/{$ajeno->id}", ['title' => 'Mío'])->assertNotFound();
        $this->deleteJson("/semana/filas/{$fila->id}")->assertNotFound();
        $this->putJson("/semana/etiquetas/{$etiqueta->id}", ['name' => 'X', 'color' => '#000000'])->assertNotFound();
        $this->deleteJson("/semana/notas/{$nota->id}")->assertNotFound();

        // No puede colgar sus actividades de una fila o etiqueta ajena
        $this->postJson('/semana/entradas', ['date' => '2026-12-02', 'schedule_row_id' => $fila->id, 'title' => 'X'])
            ->assertJsonValidationErrors('schedule_row_id');
        $this->postJson('/semana/plantilla/actividades', ['day_of_week' => 1, 'schedule_row_id' => $this->fila()->id, 'schedule_tag_id' => $etiqueta->id, 'title' => 'X'])
            ->assertJsonValidationErrors('schedule_tag_id');

        $this->get('/semana')->assertOk()->assertDontSee('Privado');
    }

    #[Test]
    public function sin_permiso_no_se_entra(): void
    {
        $this->usuario('rutina');
        $this->get('/semana')->assertForbidden();
        $this->get('/semana/plantilla')->assertForbidden();
    }
}
