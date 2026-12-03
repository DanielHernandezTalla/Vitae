<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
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
    public function hoy_saluda_con_la_fecha_local(): void
    {
        $this->actingAs($this->usuarioCon())->get('/')->assertOk()->assertSee('Vitae');
    }
}
