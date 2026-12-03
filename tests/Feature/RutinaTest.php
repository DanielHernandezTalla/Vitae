<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AnexoVitae;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Rutina\Entities\Habit;
use Modules\Rutina\Entities\HabitLog;
use Modules\Rutina\Services\RoutineBoard;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RutinaTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Miércoles 2 de diciembre, 8:00 en Hermosillo (15:00 UTC)
        $this->enHora('2026-12-02 15:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function enHora(string $utc): void
    {
        $ahora = CarbonImmutable::parse($utc, 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    private function paso(array $datos = []): Habit
    {
        return Habit::create($datos + ['name' => 'Tender la cama', 'block' => 'morning', 'position' => 1]);
    }

    private function tablero(): RoutineBoard
    {
        return app(RoutineBoard::class);
    }

    #[Test]
    public function marcar_y_desmarcar_un_paso_hoy(): void
    {
        $this->actingAs($this->usuarioCon('rutina'));
        $paso = $this->paso();

        $this->postJson("/rutina/pasos/{$paso->id}/toggle", ['date' => '2026-12-02'])
            ->assertOk()
            ->assertJsonPath('hecho', true)
            ->assertJsonPath('marcas', ['2026-12-02'])
            ->assertJsonPath('racha.actual', 1);
        $this->assertTrue(HabitLog::where('habit_id', $paso->id)->where('date', '2026-12-02')->exists());

        $this->postJson("/rutina/pasos/{$paso->id}/toggle", ['date' => '2026-12-02'])
            ->assertOk()->assertJsonPath('hecho', false)->assertJsonPath('marcas', []);
        $this->assertFalse(HabitLog::where('habit_id', $paso->id)->exists());

        // Sin fecha = hoy (formulario sin JS)
        $this->post("/rutina/pasos/{$paso->id}/toggle")->assertRedirect();
        $this->assertTrue(HabitLog::where('habit_id', $paso->id)->where('date', '2026-12-02')->exists());
    }

    #[Test]
    public function un_paso_que_no_aplica_ese_dia_no_cuenta_ni_se_marca(): void
    {
        $this->actingAs($this->usuarioCon('rutina'));
        $gym = $this->paso(['name' => 'Gym', 'days_of_week' => [2, 3, 4, 5, 6, 7]]);
        $cama = $this->paso(['position' => 2]);

        // El lunes 30 no hay gym
        $this->postJson("/rutina/pasos/{$gym->id}/toggle", ['date' => '2026-11-30'])->assertUnprocessable()->assertJsonValidationErrors('date');

        $pasos = $this->tablero()->pasos();
        $lunes = CarbonImmutable::parse('2026-11-30', 'America/Hermosillo');
        HabitLog::create(['habit_id' => $cama->id, 'date' => '2026-11-30']);
        $marcas = $this->tablero()->marcas($lunes, $lunes->addDays(6), $pasos);

        $this->assertSame(100, $this->tablero()->avance($lunes, $pasos, $marcas), 'El lunes solo aplica "Tender la cama"');
        $this->assertSame(0, $this->tablero()->avance($lunes->addDays(2), $pasos, $marcas), 'El miércoles aplican los dos');
    }

    #[Test]
    public function un_paso_semanal_marcado_el_miercoles_queda_hecho_hasta_el_domingo(): void
    {
        $this->actingAs($this->usuarioCon('rutina'));
        $unas = $this->paso(['name' => 'Cortarme las uñas', 'block' => 'weekly']);

        $this->postJson("/rutina/pasos/{$unas->id}/toggle", ['date' => '2026-12-02'])->assertOk()->assertJsonPath('hecho', true);

        $t = $this->tablero();
        $pasos = $t->pasos();
        $desde = CarbonImmutable::parse('2026-11-30', 'America/Hermosillo');
        $marcas = $t->marcas($desde, $desde->addDays(13), $pasos);
        foreach (['2026-11-30', '2026-12-02', '2026-12-06'] as $dia) {
            $this->assertTrue($t->hecho($unas, CarbonImmutable::parse($dia, 'America/Hermosillo'), $marcas), "Hecho el $dia");
        }
        $this->assertFalse($t->hecho($unas, CarbonImmutable::parse('2026-12-07', 'America/Hermosillo'), $marcas), 'El lunes siguiente se reinicia');

        // Marcarlo otro día de la misma semana lo desmarca de toda la semana
        $this->enHora('2026-12-04 15:00:00');
        $this->postJson("/rutina/pasos/{$unas->id}/toggle", ['date' => '2026-12-04'])->assertOk()->assertJsonPath('hecho', false);
        $this->assertSame(0, HabitLog::where('habit_id', $unas->id)->count());
    }

    #[Test]
    public function no_se_marca_un_dia_futuro_ni_antes_de_la_semana_pasada(): void
    {
        $this->actingAs($this->usuarioCon('rutina'));
        $paso = $this->paso();

        $this->postJson("/rutina/pasos/{$paso->id}/toggle", ['date' => '2026-12-03'])->assertUnprocessable();
        // Lunes de la semana pasada: sí; el domingo anterior a ese: no
        $this->postJson("/rutina/pasos/{$paso->id}/toggle", ['date' => '2026-11-23'])->assertOk();
        $this->postJson("/rutina/pasos/{$paso->id}/toggle", ['date' => '2026-11-22'])->assertUnprocessable();
    }

    #[Test]
    public function el_bloque_del_momento_cambia_segun_la_hora_local(): void
    {
        $this->actingAs($this->usuarioCon('rutina'));

        $this->enHora('2026-12-02 18:59:00'); // 11:59 local
        $this->assertSame('morning', $this->tablero()->bloqueDelMomento());
        $this->enHora('2026-12-02 19:00:00'); // 12:00 local
        $this->assertSame('day', $this->tablero()->bloqueDelMomento());
        $this->enHora('2026-12-03 02:00:00'); // 19:00 local del día 2
        $this->assertSame('night', $this->tablero()->bloqueDelMomento());

        $this->get('/rutina')->assertOk()->assertViewHas('datos', fn ($d) => $d['momento'] === 'night' && $d['hoy'] === '2026-12-02');
    }

    #[Test]
    public function la_tabla_semanal_coincide_con_lo_marcado_dia_por_dia(): void
    {
        $this->actingAs($this->usuarioCon('rutina'));
        $paso = $this->paso();
        foreach (['2026-11-30', '2026-12-02'] as $dia) {
            $this->postJson("/rutina/pasos/{$paso->id}/toggle", ['date' => $dia])->assertOk();
        }

        $this->get('/rutina/semana')
            ->assertOk()
            ->assertViewHas('datos', fn ($d) => ((array) $d['marcas'])[$paso->id] === ['2026-11-30', '2026-12-02'])
            ->assertSee('Semana del 30 de noviembre al 6 de diciembre');

        // Un día que no es lunes lleva al lunes de su semana
        $this->get('/rutina/semana/2026-12-02')->assertRedirect('/rutina/semana/2026-11-30');
        $this->get('/rutina/semana/2026-11-23')->assertOk()->assertViewHas('datos', fn ($d) => (array) $d['marcas'] === []);
    }

    #[Test]
    public function crear_editar_ordenar_y_archivar_pasos(): void
    {
        $this->actingAs($this->usuarioCon('rutina'));

        $id = $this->postJson('/rutina/pasos', ['name' => ' Gym ', 'block' => 'morning', 'days_of_week' => [2, 3, 4, 5, 6, 7], 'note' => ''])
            ->assertCreated()
            ->assertJsonPath('paso.name', 'Gym')
            ->assertJsonPath('paso.days_of_week', [2, 3, 4, 5, 6, 7])
            ->assertJsonPath('paso.note', null)
            ->json('paso.id');

        // Los 7 días = todos los días (null); un paso semanal no lleva días
        $this->putJson("/rutina/pasos/$id", ['days_of_week' => [1, 2, 3, 4, 5, 6, 7]])->assertOk()->assertJsonPath('paso.days_of_week', null);
        $this->putJson("/rutina/pasos/$id", ['block' => 'weekly', 'days_of_week' => [1]])->assertOk()
            ->assertJsonPath('paso.block', 'weekly')->assertJsonPath('paso.days_of_week', null);

        $this->postJson('/rutina/pasos', ['name' => '', 'block' => 'tarde'])->assertJsonValidationErrors(['name', 'block']);

        $a = $this->paso(['name' => 'A', 'position' => 1]);
        $b = $this->paso(['name' => 'B', 'position' => 2]);
        $this->postJson('/rutina/pasos/reorder', ['ids' => [$b->id, $a->id]])->assertOk();
        $this->assertSame([1, 2], [$b->fresh()->position, $a->fresh()->position]);

        $this->patchJson("/rutina/pasos/{$a->id}/archive")->assertOk()->assertJsonPath('archivado', true);
        $this->assertFalse($this->tablero()->pasos()->contains('id', $a->id));
        $this->patchJson("/rutina/pasos/{$a->id}/archive")->assertOk()->assertJsonPath('archivado', false);
        $this->assertTrue($this->tablero()->pasos()->contains('id', $a->id));
    }

    #[Test]
    public function la_frase_del_dia_se_edita(): void
    {
        $usuario = $this->usuarioCon('rutina');
        $this->actingAs($usuario);

        $this->putJson('/rutina/frase', ['daily_tip' => '  Importa la constancia.  '])->assertOk()->assertJsonPath('frase', 'Importa la constancia.');
        $this->assertSame('Importa la constancia.', $usuario->fresh()->daily_tip);
        $this->putJson('/rutina/frase', ['daily_tip' => ''])->assertOk()->assertJsonPath('frase', null);
    }

    #[Test]
    public function los_pasos_de_otro_usuario_no_existen(): void
    {
        $otro = $this->usuarioCon('rutina');
        $this->actingAs($otro);
        $ajeno = $this->paso(['name' => 'Privado']);
        HabitLog::create(['habit_id' => $ajeno->id, 'date' => '2026-12-01']);

        $this->actingAs($this->usuarioCon('rutina'));
        $this->postJson("/rutina/pasos/{$ajeno->id}/toggle", ['date' => '2026-12-02'])->assertNotFound();
        $this->putJson("/rutina/pasos/{$ajeno->id}", ['name' => 'Mío'])->assertNotFound();
        $this->patchJson("/rutina/pasos/{$ajeno->id}/archive")->assertNotFound();
        $this->postJson('/rutina/pasos/reorder', ['ids' => [$ajeno->id]])->assertOk();
        $this->assertSame(1, Habit::withoutGlobalScope('user')->find($ajeno->id)->position);
        $this->assertSame(0, HabitLog::count(), 'Los registros de otro usuario tampoco se ven');
        $this->get('/rutina')->assertOk()->assertDontSee('Privado');
    }

    #[Test]
    public function sin_permiso_no_se_entra(): void
    {
        $this->actingAs($this->usuarioCon('tareas'));
        $this->get('/rutina')->assertForbidden();
        $this->get('/rutina/semana')->assertForbidden();
    }

    #[Test]
    public function el_anexo_carga_la_rutina_y_la_semana_tipo_una_sola_vez(): void
    {
        $usuario = User::factory()->create();

        $cargado = app(AnexoVitae::class)->cargar($usuario);
        $this->assertSame(['pasos' => 27, 'actividades' => 42, 'notas' => 2, 'frase' => 1], $cargado);

        $gym = Habit::deUsuario($usuario)->where('name', 'Gym')->first();
        $this->assertSame([2, 3, 4, 5, 6, 7], $gym->days_of_week);
        $this->assertSame(4, Habit::deUsuario($usuario)->where('block', 'weekly')->count());
        $this->assertSame(AnexoVitae::FRASE, $usuario->fresh()->daily_tip);

        // Repetible: no duplica
        $this->assertSame(['pasos' => 0, 'actividades' => 0, 'notas' => 0, 'frase' => 0], app(AnexoVitae::class)->cargar($usuario->fresh()));

        $this->artisan('vitae:cargar-anexo', ['email' => $usuario->email])->assertSuccessful();
        $this->artisan('vitae:cargar-anexo', ['email' => 'nadie@ejemplo.com'])->assertFailed();
    }
}
