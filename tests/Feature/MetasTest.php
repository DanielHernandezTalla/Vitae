<?php

namespace Tests\Feature;

use App\Support\NavegacionVitae;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\AccountPocket;
use Modules\Metas\Entities\Goal;
use Modules\Metas\Entities\GoalStep;
use Modules\Rutina\Entities\Habit;
use Modules\Rutina\Entities\HabitLog;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Metas (fase R5): avance a mano, por pasos, con un apartado o con un paso de la rutina; y que cada quien vea las suyas. */
class MetasTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $ahora = CarbonImmutable::parse('2026-12-17 19:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function meta(array $datos): Goal
    {
        $this->postJson('/metas', $datos)->assertCreated();

        return Goal::latest('id')->firstOrFail();
    }

    #[Test]
    public function a_mano_suma_y_resta_hasta_lograrla(): void
    {
        $this->actingAs($this->usuarioCon('metas'));
        $libros = $this->meta(['name' => 'Leer 6 libros', 'icon' => '📚', 'kind' => 'count', 'target' => 6, 'due_on' => '2027-06']);
        $this->assertSame(['2026-12-17', '2027-06-01'], [$libros->starts_on->toDateString(), $libros->due_on->toDateString()]);

        $this->postJson("/metas/{$libros->id}/sumar", ['cambio' => 1])->assertOk()
            ->assertJsonPath('meta.sub', 'La avanzas a mano: 1 de 6')
            ->assertJsonPath('meta.pct', 16)
            ->assertJsonPath('meta.fecha', 'Para junio de 2027');
        $this->postJson("/metas/{$libros->id}/sumar", ['cambio' => -1])->assertOk();
        $this->postJson("/metas/{$libros->id}/sumar", ['cambio' => -1])->assertOk()->assertJsonPath('meta.actual', 0);
        $this->postJson("/metas/{$libros->id}/sumar", ['cambio' => 5])->assertUnprocessable();

        $libros->update(['progress' => 5]);
        $this->postJson("/metas/{$libros->id}/sumar", ['cambio' => 1])->assertOk()
            ->assertJsonPath('mensaje', '¡Lo lograste! Leer 6 libros.')
            ->assertJsonPath('meta.logrado', true);

        $this->get('/metas')->assertOk()->assertSee('Logradas')->assertSee('Leer 6 libros');
    }

    #[Test]
    public function por_pasos_y_con_pasos_al_crearla(): void
    {
        $this->actingAs($this->usuarioCon('metas'));
        $viaje = $this->meta(['name' => 'Sacar pasaporte', 'kind' => 'steps', 'pasos' => "Cita en la SRE\n\nPagar derechos\nIr con fotos"]);
        $this->assertSame(['Cita en la SRE', 'Pagar derechos', 'Ir con fotos'], $viaje->steps->pluck('title')->all());
        $this->assertSame('🎯', $viaje->icon);

        $paso = $viaje->steps->first();
        $this->patchJson("/metas/{$viaje->id}/pasos/{$paso->id}")->assertOk()->assertJsonPath('meta.sub', '1 de 3 pasos')->assertJsonPath('meta.pct', 33);
        $this->postJson("/metas/{$viaje->id}/pasos", ['title' => 'Recogerlo'])->assertOk()->assertJsonPath('meta.sub', '1 de 4 pasos');
        foreach ($viaje->steps()->whereNull('done_at')->get() as $p) {
            $r = $this->patchJson("/metas/{$viaje->id}/pasos/{$p->id}")->assertOk();
        }
        $r->assertJsonPath('mensaje', '¡Lo lograste! Sacar pasaporte.');
        $this->deleteJson("/metas/{$viaje->id}/pasos/{$paso->id}")->assertOk()->assertJsonPath('meta.sub', '3 de 3 pasos');

        // Un paso de otra meta no se toca por esta ruta
        $otra = $this->meta(['name' => 'Otra', 'kind' => 'steps', 'pasos' => 'Uno']);
        $this->patchJson("/metas/{$viaje->id}/pasos/{$otra->steps->first()->id}")->assertNotFound();
    }

    #[Test]
    public function con_un_apartado_y_con_la_rutina(): void
    {
        $this->actingAs($this->usuarioCon('metas', 'finanzas', 'rutina'));
        $this->post('/finanzas/cuentas', ['name' => 'Ahorro', 'kind' => 'bank', 'opening_balance' => '30,000', 'opened_on' => '2026-12-01'])->assertRedirect();
        $cuenta = Account::latest('id')->firstOrFail();
        $this->postJson("/finanzas/cuentas/{$cuenta->id}/apartados", ['name' => 'Vacaciones', 'icon' => 'plane', 'amount' => '8,000'])->assertCreated();
        $vacaciones = AccountPocket::latest('id')->firstOrFail();

        $playa = $this->meta(['name' => 'Viaje a la playa', 'kind' => 'pocket', 'amount' => '20,000', 'pocket_id' => $vacaciones->id, 'due_on' => '2027-07']);
        $this->getJson('/metas')->assertOk();
        $this->get("/metas/{$playa->id}")->assertOk()->assertSee('Ligada a tu apartado Vacaciones: $8,000.00 de $20,000.00')->assertSee('40');

        $gym = Habit::create(['name' => 'Gym', 'block' => 'day', 'position' => 1]);
        HabitLog::create(['habit_id' => $gym->id, 'date' => '2026-12-10']); // antes de crear la meta: no cuenta
        $meta = $this->meta(['name' => 'Gym 100 veces', 'kind' => 'habit', 'target' => 100, 'habit_id' => $gym->id]);
        HabitLog::create(['habit_id' => $gym->id, 'date' => '2026-12-17']);
        $this->get("/metas/{$meta->id}")->assertOk()->assertSee('Ligada a tu rutina (Gym): 1 de 100 días');

        // Sin el apartado, la meta lo dice
        $vacaciones->delete();
        $this->get("/metas/{$playa->id}")->assertOk()->assertSee('El apartado ya no existe');

        // Cambiar el tipo reinicia el avance a mano y valida lo que pide cada tipo
        $this->putJson("/metas/{$meta->id}", ['name' => 'Gym', 'kind' => 'pocket'])->assertUnprocessable()->assertJsonValidationErrors(['amount', 'pocket_id']);
    }

    #[Test]
    public function no_liga_lo_de_otro_ni_sin_permiso_y_cada_quien_ve_las_suyas(): void
    {
        $this->actingAs($this->usuarioCon('rutina'));
        $ajeno = Habit::create(['name' => 'Ajeno', 'block' => 'day', 'position' => 1]);

        $yo = $this->usuarioCon('metas');
        $this->actingAs($yo);
        $this->postJson('/metas', ['name' => 'X', 'kind' => 'habit', 'target' => 10, 'habit_id' => $ajeno->id])->assertUnprocessable()->assertJsonValidationErrors('habit_id');
        $mia = $this->meta(['name' => 'Correr un medio maratón', 'kind' => 'steps', 'pasos' => 'Correr 10 km']);

        $this->actingAs($this->usuarioCon('metas'));
        $this->get('/metas')->assertOk()->assertDontSee('Correr un medio maratón');
        $this->get("/metas/{$mia->id}")->assertNotFound();
        $this->postJson("/metas/{$mia->id}/pasos", ['title' => 'X'])->assertNotFound();
        $this->deleteJson("/metas/{$mia->id}")->assertNotFound();
        $this->assertSame(0, GoalStep::withoutGlobalScopes()->where('goal_id', $mia->id)->where('title', 'X')->count());

        $this->actingAs($this->usuarioCon('tareas'))->get('/metas')->assertForbidden();

        // Metas va dentro de Plan
        $this->assertSame(['tareas', 'metas'], array_keys(NavegacionVitae::plan($this->usuarioCon('tareas', 'metas'))));
        $this->actingAs($yo)->deleteJson("/metas/{$mia->id}")->assertOk();
        $this->assertSame(0, GoalStep::withoutGlobalScopes()->where('goal_id', $mia->id)->count());
    }
}
