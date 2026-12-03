<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\VitaeStarterKit;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Category;
use Modules\Semana\Entities\ScheduleItem;
use Modules\Semana\Entities\ScheduleRow;
use Modules\Semana\Entities\ScheduleTag;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Usuario nuevo: categorías de finanzas, filas y etiquetas de Mi semana, sin actividades. */
class ConfiguracionInicialTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function crear_un_usuario_le_siembra_su_configuracion_inicial(): void
    {
        // Lo da de alta el administrador: los datos quedan a nombre del usuario nuevo, no del admin
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $nuevo = User::factory()->create();

        $gastos = Category::deUsuario($nuevo)->where('type', 'expense')->count();
        $ingresos = Category::deUsuario($nuevo)->where('type', 'income')->count();

        $this->assertSame(count(VitaeStarterKit::GASTOS), $gastos);
        $this->assertSame(count(VitaeStarterKit::INGRESOS), $ingresos);
        $this->assertTrue(Category::deUsuario($nuevo)->where('name', 'Intereses')->exists());
        $this->assertSame(VitaeStarterKit::FILAS_SEMANA, ScheduleRow::deUsuario($nuevo)->orderBy('position')->pluck('name')->all());
        $this->assertSame(count(VitaeStarterKit::ETIQUETAS_SEMANA), ScheduleTag::deUsuario($nuevo)->count());
        $this->assertSame(0, ScheduleItem::deUsuario($nuevo)->count(), 'La semana tipo empieza en blanco');
    }

    #[Test]
    public function sembrar_otra_vez_no_duplica(): void
    {
        $usuario = User::factory()->create();

        app(VitaeStarterKit::class)->sembrar($usuario);
        $this->artisan('vitae:preparar-usuario', ['email' => $usuario->email])->assertSuccessful();

        $this->assertSame(count(VitaeStarterKit::FILAS_SEMANA), ScheduleRow::deUsuario($usuario)->count());
        $this->assertSame(
            count(VitaeStarterKit::GASTOS) + count(VitaeStarterKit::INGRESOS),
            Category::deUsuario($usuario)->count()
        );
    }

    #[Test]
    public function borrar_una_etiqueta_suelta_las_actividades_sin_borrarlas(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario);

        $fila = ScheduleRow::first();
        $etiqueta = ScheduleTag::first();
        $actividad = ScheduleItem::create([
            'schedule_row_id' => $fila->id, 'schedule_tag_id' => $etiqueta->id, 'day_of_week' => 2, 'title' => 'Gym 5:20 a 6:30',
        ]);

        $etiqueta->delete();

        $this->assertNull($actividad->fresh()->schedule_tag_id);
    }
}
