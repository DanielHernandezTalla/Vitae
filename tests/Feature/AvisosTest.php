<?php

namespace Tests\Feature;

use App\Models\Notice;
use App\Models\PushSubscription;
use App\Services\Avisos;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Rutina\Entities\Habit;
use Modules\Tareas\Entities\Task;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Notificaciones y centro de avisos (fase R5): qué se arma, a qué hora local, una vez al día, y quién lo ve. */
class AvisosTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Hora local de Hermosillo (UTC−7) del 17 de diciembre de 2026. */
    private function hora(string $hora): void
    {
        $ahora = CarbonImmutable::parse("2026-12-17 $hora", 'America/Hermosillo')->utc();
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    private function generar(): array
    {
        app()->forgetScopedInstances();

        return app(Avisos::class)->generar(auth()->user()->fresh())->map(fn ($a) => [$a->kind, $a->title, $a->body])->all();
    }

    #[Test]
    public function el_resumen_de_pendientes_sale_a_su_hora_una_vez_al_dia(): void
    {
        $this->hora('07:00');
        $this->actingAs($this->usuarioCon('tareas'));
        Task::create(['title' => 'Renovar la licencia', 'due_date' => '2026-12-15']);
        Task::create(['title' => 'Agendar dentista', 'due_date' => '2026-12-17', 'priority' => 1]);
        Task::create(['title' => 'Para mañana', 'due_date' => '2026-12-18']);

        $this->hora('07:59');
        $this->assertSame([], $this->generar());

        $this->hora('08:05');
        $this->assertSame([['tareas', '2 pendientes para hoy', 'Agendar dentista y Renovar la licencia. 1 viene atrasado.']], $this->generar());
        $this->assertSame([], $this->generar());

        // Fuera de la ventana de 3 horas ya no se manda el de otro día
        Notice::query()->delete();
        $this->hora('11:30');
        $this->assertSame([], $this->generar());

        // Apagado en Ajustes
        $this->putJson('/ajustes/avisos', ['tareas' => false, 'hora' => '11:00', 'hora_rutina' => '21:00'])->assertOk();
        $this->assertSame([], $this->generar());
        $this->putJson('/ajustes/avisos', ['tareas' => true, 'hora' => '11:00', 'hora_rutina' => '21:00'])->assertOk();
        $this->assertCount(1, $this->generar());
        $this->putJson('/ajustes/avisos', ['hora' => '25:00', 'hora_rutina' => '21:00'])->assertUnprocessable();
    }

    #[Test]
    public function pagos_de_tarjeta_gastos_fijos_y_rutina(): void
    {
        $this->hora('07:00');
        $this->actingAs($this->usuarioCon('finanzas', 'rutina'));
        $nomina = Account::create(['name' => 'Nómina', 'kind' => 'bank', 'opened_on' => '2026-01-01', 'opening_balance_cents' => 2000000]);
        $casa = Category::create(['type' => 'expense', 'name' => 'ZZ Casa', 'icon' => '🏠']);
        $this->post('/finanzas/fijos', ['name' => 'Internet', 'amount' => '549', 'day_of_month' => 18, 'account_id' => $nomina->id, 'category_id' => $casa->id]);
        Habit::create(['name' => 'Leer', 'block' => 'night', 'position' => 1]);
        Habit::create(['name' => 'Gym', 'block' => 'weekly', 'position' => 2]);

        $this->hora('08:00');
        $this->assertSame([['fijos', 'Gastos fijos', 'Toca pagar Internet ($549.00, mañana). Confírmalo cuando lo pagues.']], $this->generar());

        $this->hora('21:10');
        $this->assertSame([['rutina', 'Tu rutina de hoy', 'Te falta 1 paso: Leer.']], $this->generar());
        $this->assertSame(['fijos', 'rutina'], Notice::orderBy('id')->pluck('kind')->all());
    }

    #[Test]
    public function la_campana_y_la_pantalla_de_avisos(): void
    {
        $this->hora('09:00');
        $yo = $this->usuarioCon('tareas');
        $this->actingAs($yo);
        app(Avisos::class)->guardar('tareas', CarbonImmutable::parse('2026-12-17'), '1 pendiente para hoy', 'Agendar dentista.', '/tareas');

        $this->get('/')->assertOk()->assertSee('Avisos, 1 sin leer');
        $this->get('/avisos')->assertOk()->assertSee('Agendar dentista.')->assertSee('Nuevo');
        $this->assertNotNull(Notice::first()->read_at);
        $this->get('/')->assertOk()->assertDontSee('1 sin leer');

        // Otro usuario no los ve
        $this->actingAs($this->usuarioCon());
        $this->get('/avisos')->assertOk()->assertDontSee('Agendar dentista.')->assertSee('Sin avisos');
    }

    #[Test]
    public function activar_y_quitar_un_celular(): void
    {
        $yo = $this->usuarioCon();
        $this->actingAs($yo);
        $celular = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123', 'keys' => ['p256dh' => 'BPfake', 'auth' => 'authfake']];

        $this->postJson('/avisos/celulares', $celular)->assertOk()->assertJsonPath('celulares', 1);
        $this->postJson('/avisos/celulares', $celular)->assertOk()->assertJsonPath('celulares', 1);
        $this->postJson('/avisos/celulares', ['endpoint' => 'http://inseguro.test', 'keys' => $celular['keys']])->assertUnprocessable();

        // El mismo navegador con otra cuenta pasa a esa cuenta
        $otro = $this->usuarioCon();
        $this->actingAs($otro)->postJson('/avisos/celulares', $celular)->assertOk();
        $this->assertSame([$otro->id], PushSubscription::withoutGlobalScopes()->pluck('user_id')->map(fn ($id) => (int) $id)->all());

        // Sin llaves de push no se manda la prueba
        config(['push.publica' => null]);
        $this->postJson('/avisos/prueba')->assertUnprocessable();

        $this->deleteJson('/avisos/celulares', ['endpoint' => $celular['endpoint']])->assertOk()->assertJsonPath('celulares', 0);
        $this->get('/ajustes')->assertOk()->assertSee('Avisos');
    }

    #[Test]
    public function el_comando_arma_los_de_cada_usuario_a_su_hora(): void
    {
        $this->hora('07:00');
        $sonora = $this->usuarioCon('tareas');
        $cdmx = $this->usuarioCon('tareas');
        $cdmx->forceFill(['timezone' => 'America/Mexico_City'])->save();
        foreach ([$sonora, $cdmx] as $u) {
            $this->actingAs($u);
            Task::create(['title' => 'Algo de hoy', 'due_date' => '2026-12-17']);
        }

        // 07:05 en Hermosillo = 08:05 en la Ciudad de México: solo le toca a la segunda
        $this->hora('07:05');
        Artisan::call('vitae:avisos');
        $this->assertSame(0, Notice::deUsuario($sonora)->count());
        $this->assertSame(1, Notice::deUsuario($cdmx)->count());
    }
}
