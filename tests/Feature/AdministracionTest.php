<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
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
            ->assertOk()->assertJson(['message' => 'Contraseña actualizada. Se cerraron sus sesiones abiertas.']);
        $this->assertTrue(Hash::check($clave, $otro->fresh()->password));
        $this->assertTrue(str_contains($this->get('/core/users')->getContent(), $boton));
    }

    #[Test]
    public function al_cambiar_la_contrasena_se_cierran_las_sesiones_abiertas(): void
    {
        $usuario = $this->usuarioCon()->fresh();
        $sesion = ['password_hash_web' => $usuario->password];
        $token = $usuario->remember_token;

        $this->withSession($sesion)->actingAs($usuario)->get('/')->assertOk();

        User::find($usuario->id)->cambiarContrasena(Str::password(16));

        $this->assertNotSame($token, $usuario->fresh()->remember_token);
        $this->withSession($sesion)->actingAs($usuario->fresh())->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    #[Test]
    public function quien_cambia_su_propia_contrasena_sigue_dentro(): void
    {
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
        $admin = $this->administrador();
        $clave = Str::password(16);

        $this->actingAs($admin)->putJson("/core/users/password/{$admin->id}", ['password' => $clave, 'password_confirmation' => $clave])->assertOk();

        $this->assertTrue(Hash::check($clave, $admin->fresh()->password));
        $this->actingAs($admin->fresh())->get('/')->assertOk();
    }

    #[Test]
    public function editar_un_usuario_conserva_los_datos_que_ya_no_salen_en_la_pantalla(): void
    {
        $otro = $this->usuarioCon();
        $otro->forceFill(['extension' => '1234', 'email_heads' => 'jefe@vitae.test'])->save();

        $this->actingAs($this->administrador())->putJson("/core/users/{$otro->id}", ['name' => 'Nombre nuevo', 'email' => $otro->email])->assertOk();

        $otro = $otro->fresh();
        $this->assertSame(['Nombre nuevo', '1234', 'jefe@vitae.test'], [$otro->name, $otro->extension, $otro->email_heads]);

        $html = $this->get('/core/users')->getContent();
        foreach (['Extensión', 'Correo jefes', 'Correos jefes', 'Afiliaciones'] as $texto) {
            $this->assertFalse(str_contains($html, $texto), "Usuarios ya no lleva $texto");
        }
    }

    #[Test]
    public function administracion_va_en_la_misma_lista_y_abre_su_inicio(): void
    {
        $html = $this->actingAs($this->administrador())->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/id="lado-finanzas".*id="lado-admin"/s', $html);
        $this->assertTrue(str_contains($html, 'href="'.route('home.index').'"'));
    }

    #[Test]
    public function el_alta_de_usuario_no_busca_empleados_y_acomoda_el_nombre(): void
    {
        Mail::fake();
        $this->actingAs($this->administrador());
        $this->assertFalse(str_contains($this->get('/core/users')->assertOk()->getContent(), 'Buscar empleado'));

        $correo = uniqid('alta').'@vitae.test';
        $this->postJson('/core/users', ['name' => 'JUAN DE LA CRUZ', 'email' => $correo])->assertOk();
        $this->assertSame('Juan de la Cruz', User::where('email', $correo)->value('name'));
    }

    #[Test]
    public function el_permiso_de_contrasenas_es_solo_del_administrador(): void
    {
        $this->assertSame(['Administrador'], Permission::findByName('datos.users.password')->roles->pluck('name')->all());
    }
}
