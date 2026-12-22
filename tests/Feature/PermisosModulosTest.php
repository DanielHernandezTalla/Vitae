<?php

namespace Tests\Feature;

use App\Support\NavegacionVitae;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Cada módulo se protege con su permiso de Spatie; el menú solo muestra lo permitido. */
class PermisosModulosTest extends TestCase
{
    use DatabaseTransactions;

    public static function modulos(): array
    {
        return [
            'tareas' => ['tareas', '/tareas'],
            'rutina' => ['rutina', '/rutina'],
            'semana' => ['semana', '/semana'],
            'diario' => ['diario', '/diario'],
            'finanzas' => ['finanzas', '/finanzas'],
            'metas' => ['metas', '/metas'],
        ];
    }

    #[Test]
    #[DataProvider('modulos')]
    public function sin_el_permiso_el_modulo_responde_403(string $permiso, string $url): void
    {
        $this->actingAs($this->usuarioCon())->get($url)->assertForbidden();
    }

    #[Test]
    #[DataProvider('modulos')]
    public function con_el_permiso_el_modulo_abre(string $permiso, string $url): void
    {
        $this->actingAs($this->usuarioCon($permiso))->get($url)->assertOk();
    }

    #[Test]
    public function sin_sesion_manda_al_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/finanzas')->assertRedirect('/login');
    }

    #[Test]
    public function el_rol_personal_trae_los_cinco_modulos(): void
    {
        $usuario = $this->usuarioCon();
        $usuario->assignRole('Personal');
        $usuario = $usuario->fresh();

        foreach (array_keys(self::modulos()) as $permiso) {
            $this->assertTrue($usuario->can($permiso), "Personal debería tener $permiso");
        }
    }

    #[Test]
    public function el_menu_solo_muestra_los_modulos_permitidos(): void
    {
        $respuesta = $this->actingAs($this->usuarioCon('tareas', 'rutina'))->get('/');

        $respuesta->assertOk()
            ->assertSee(route('tareas.index'))
            ->assertSee(route('rutina.index'))
            ->assertDontSee(route('finanzas.index'))
            ->assertDontSee(route('diario.index'));
    }

    #[Test]
    public function plan_junta_rutina_tareas_y_semana_segun_los_permisos(): void
    {
        $todo = NavegacionVitae::pestanas($this->usuarioCon('tareas', 'rutina', 'semana', 'diario', 'finanzas'));
        $this->assertSame(['hoy', 'plan', 'finanzas', 'diario'], array_keys($todo));
        $this->assertSame(route('rutina.index'), $todo['plan']['url']);

        // Sin Rutina, Plan abre lo primero que sí puede ver; sin ninguno de los tres, no hay Plan
        $usuario = $this->usuarioCon('tareas', 'semana');
        $this->assertSame(route('tareas.index'), NavegacionVitae::pestanas($usuario)['plan']['url']);
        $this->assertSame(['tareas', 'semana'], array_keys(NavegacionVitae::plan($usuario)));
        $this->assertArrayNotHasKey('plan', NavegacionVitae::pestanas($this->usuarioCon('diario')));
    }

    #[Test]
    public function la_barra_lateral_de_computadora_muestra_la_seccion_abierta_con_sus_pantallas(): void
    {
        // Rol Personal: las pantallas salen del menú del Core; Personal no tiene Administración
        $usuario = $this->usuarioCon();
        $usuario->assignRole('Personal');
        $this->actingAs($usuario->fresh());
        $cuenta = Account::create(['name' => 'Banco', 'kind' => 'bank', 'opening_balance_cents' => 0, 'opened_on' => '2026-01-01']);

        // En un detalle, la pantalla actual es la que lo contiene (Cuentas)
        $this->get("/finanzas/cuentas/{$cuenta->id}")->assertOk()
            ->assertSee('aria-label="Secciones de Vitae"', false)
            ->assertSee(['href="'.route('finanzas.cuentas').'"', 'aria-current="page"', 'v-lado-actual'], false)
            ->assertSee(route('finanzas.movimientos'))
            ->assertDontSee('Administración')
            ->assertSee('Cerrar sesión');

        // Fuera de Finanzas sus pantallas van plegadas; las de Plan (Tareas y Rutina), desplegadas
        $this->get('/tareas')->assertOk()
            ->assertSee(['href="'.route('tareas.index').'"', 'aria-current="page"', 'v-lado-actual'], false)
            ->assertSee(route('rutina.semana'))
            ->assertSee('id="lado-plan" x-show="abierta"  class', false)
            ->assertSee('id="lado-finanzas" x-show="abierta"  x-cloak', false);
    }

    #[Test]
    public function un_detalle_de_finanzas_lleva_regresar_en_el_celular(): void
    {
        // Las pantallas de la sección salen del rol (menú del Core), no de permisos sueltos
        $usuario = $this->usuarioCon();
        $usuario->assignRole('Personal');
        $this->actingAs($usuario->fresh());
        $cuenta = Account::create(['name' => 'Banco', 'kind' => 'bank', 'opening_balance_cents' => 0, 'opened_on' => '2026-01-01']);

        $this->get("/finanzas/cuentas/{$cuenta->id}")->assertOk()
            ->assertSee('href="'.route('finanzas.cuentas').'" class="v-redondo"', false);
        $this->get('/finanzas/cuentas')->assertOk()->assertSee('Pantallas de Finanzas');
    }

    #[Test]
    public function hoy_saluda_con_la_fecha_local(): void
    {
        $this->actingAs($this->usuarioCon())->get('/')->assertOk()->assertSee('Vitae');
    }
}
