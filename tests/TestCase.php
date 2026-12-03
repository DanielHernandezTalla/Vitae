<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Los tests escriben (y deshacen) en la base: nunca sobre la de la app. La de tests sale de .env.testing.
        $base = (string) config('database.connections.' . config('database.default') . '.database');
        if (! str_contains(strtolower($base), 'test')) {
            $this->fail("Los tests solo corren en una base de pruebas (su nombre lleva \"test\"); la actual es \"{$base}\". Revisa .env.testing.");
        }

        // Las vistas no necesitan los assets compilados para probarse
        $this->withoutVite();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Usuario nuevo con los permisos de Vitae indicados (los permisos ya existen en VITAE_TEST, de los scripts). */
    protected function usuarioCon(string ...$permisos): User
    {
        $usuario = User::factory()->create();
        if ($permisos) {
            $usuario->givePermissionTo($permisos);
        }

        return $usuario->fresh();
    }
}
