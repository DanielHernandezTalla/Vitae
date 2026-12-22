<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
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

    /** Usuario con un rol que trae esos permisos: los botones del Core solo cuentan los permisos que vienen de un rol. */
    private function conRol(string ...$permisos): User
    {
        $rol = Role::create(['name' => 'Prueba '.uniqid(), 'guard_name' => 'web'])->givePermissionTo($permisos);

        return tap($this->usuarioCon(), fn ($u) => $u->assignRole($rol))->fresh();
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

    public static function altas(): array
    {
        return [
            'roles' => ['roles', 'modalCrearRol'],
            'sistemas' => ['sistemas', 'modalCrearSistema'],
            'módulos' => ['modulos', 'modalCrearModulo'],
            'categorías' => ['categorytypepermissions', 'modalCrearCategoria'],
            'pantallas' => ['typepermissions', 'modalCrearPantalla'],
            'permisos' => ['permissions', 'modalCrearEvento'],
        ];
    }

    #[Test]
    #[DataProvider('altas')]
    public function agregar_sale_con_el_permiso_de_alta_y_abre_su_ventana(string $ruta, string $modal): void
    {
        $boton = 'data-modal-toggle="'.$modal.'"';
        $sin = $this->actingAs($this->conRol("datos.$ruta.index"))->get("/core/$ruta")->assertOk()->getContent();
        $con = $this->actingAs($this->conRol("datos.$ruta.index", "datos.$ruta.store"))->get("/core/$ruta")->assertOk()->getContent();

        // str_contains y no assertSee: si falla, no imprime la página completa
        $this->assertFalse(str_contains($sin, $boton), 'Sin permiso de alta no debe salir Agregar');
        $this->assertTrue(str_contains($con, $boton), 'Falta el botón Agregar');
        $this->assertTrue(str_contains($con, 'id="'.$modal.'"'), "Falta la ventana $modal");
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

    #[Test]
    public function cambiar_la_contrasena_de_otro_pide_su_permiso(): void
    {
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
        $otro = $this->usuarioCon();
        $clave = Str::password(16);
        $datos = ['password' => $clave, 'password_confirmation' => $clave];
        $boton = 'data-abrir-modal="modalcambiarcontraseña';

        $sin = $this->conRol('datos.users.index', 'datos.users.update');
        $this->actingAs($sin)->putJson("/core/users/password/{$otro->id}", $datos)->assertForbidden();
        $this->assertFalse(str_contains($this->get('/core/users')->getContent(), $boton));

        $this->actingAs($this->administrador())->putJson("/core/users/password/{$otro->id}", $datos)
            ->assertOk()->assertJson(['message' => 'Contraseña actualizada.']);
        $this->assertTrue(Hash::check($clave, $otro->fresh()->password));
        $this->assertTrue(str_contains($this->get('/core/users')->getContent(), $boton));
    }

    #[Test]
    public function el_permiso_de_contrasenas_es_solo_del_administrador(): void
    {
        $this->assertSame(['Administrador'], Permission::findByName('datos.users.password')->roles->pluck('name')->all());
    }
}
