<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Las pantallas del Core (usuarios, roles, permisos…) abren con el layout de Vitae. */
class AdministracionTest extends TestCase
{
    use DatabaseTransactions;

    public static function pantallas(): array
    {
        return array_map(fn ($url) => [$url], [
            '/core', '/core/users', '/core/users/create', '/core/roles', '/core/rolesypermisos', '/core/sistemas', '/core/modulos',
            '/core/categorytypepermissions', '/core/typepermissions', '/core/permissions', '/perfil', '/herramientas',
        ]);
    }

    private function administrador(): User
    {
        return tap($this->usuarioCon(), fn ($u) => $u->assignRole('Administrador'))->fresh();
    }

    #[Test]
    #[DataProvider('pantallas')]
    public function la_pantalla_abre_con_el_estilo_de_vitae(string $url): void
    {
        $this->actingAs($this->administrador())->get($url)->assertOk()
            ->assertSee('class="vitae v-admin', false)
            ->assertSee('Secciones de Vitae', false);
    }

    #[Test]
    public function el_catalogo_de_usuarios_marca_su_pantalla_y_ofrece_agregar(): void
    {
        $this->actingAs($this->administrador())->get('/core/users')->assertOk()
            ->assertSee('Administración')
            ->assertSee('data-modal-toggle="modalCrearUsuario"', false);
    }

    #[Test]
    public function el_detalle_de_un_usuario_lleva_al_catalogo(): void
    {
        $admin = $this->administrador();

        $this->actingAs($admin)->get('/core/users/'.$admin->id)->assertRedirect('/core/users');
    }

    #[Test]
    public function sin_permiso_no_se_abre_ni_sale_en_la_barra(): void
    {
        $usuario = $this->usuarioCon('tareas');

        $this->actingAs($usuario)->get('/core/users')->assertForbidden();
        $this->actingAs($usuario)->get('/tareas')->assertOk()->assertDontSee('Administración');
    }
}
