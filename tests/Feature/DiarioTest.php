<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Diario\Entities\JournalEntry;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Diario. "Hoy" es el miércoles 2 de diciembre de 2026, 22:00 en Hermosillo (ya es día 3 en UTC). */
class DiarioTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $ahora = CarbonImmutable::parse('2026-12-03 05:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[Test]
    public function escribir_salir_y_volver_conserva_el_texto(): void
    {
        $this->actingAs($this->usuarioCon('diario'));

        $this->putJson('/diario/2026-12-02', ['body' => "Buen día.\nFui al gym."])->assertOk()
            ->assertJsonPath('entrada.body', "Buen día.\nFui al gym.")
            ->assertJsonPath('entrada.mood', null)
            ->assertJsonPath('borrada', false);
        $this->putJson('/diario/2026-12-02', ['mood' => 4])->assertOk()
            ->assertJsonPath('entrada.mood', 4)
            ->assertJsonPath('entrada.body', "Buen día.\nFui al gym.", 'Guardar el ánimo no toca el texto');

        // "Hoy" es el día local (2), aunque en UTC ya sea 3
        $this->get('/diario')->assertOk()
            ->assertViewHas('datos', fn ($d) => $d['fecha'] === '2026-12-02' && $d['body'] === "Buen día.\nFui al gym." && $d['mood'] === 4)
            ->assertSee('Fui al gym.');
        $this->assertSame(1, JournalEntry::count(), 'Una sola entrada por día');
    }

    #[Test]
    public function si_se_borran_el_texto_y_el_animo_la_entrada_se_elimina(): void
    {
        $this->actingAs($this->usuarioCon('diario'));

        $this->putJson('/diario/2026-12-01', ['body' => 'Algo', 'mood' => 2])->assertOk();
        $this->putJson('/diario/2026-12-01', ['body' => '   '])->assertOk()->assertJsonPath('borrada', false);
        $this->putJson('/diario/2026-12-01', ['mood' => null])->assertOk()->assertJsonPath('borrada', true);
        $this->assertSame(0, JournalEntry::count());

        // Mandar nada a un día vacío no crea nada
        $this->putJson('/diario/2026-11-30', ['body' => ''])->assertOk()->assertJsonPath('borrada', true);
        $this->assertSame(0, JournalEntry::count());
    }

    #[Test]
    public function el_texto_no_se_puede_leer_directamente_en_la_base(): void
    {
        $this->actingAs($this->usuarioCon('diario'));
        $this->putJson('/diario/2026-12-02', ['body' => 'Mi secreto'])->assertOk();

        $crudo = DB::table('journal_entries')->value('body');
        $this->assertStringNotContainsString('Mi secreto', $crudo);
        $this->assertSame('Mi secreto', Crypt::decryptString($crudo));
    }

    #[Test]
    public function no_hay_dias_futuros(): void
    {
        $this->actingAs($this->usuarioCon('diario'));

        $this->putJson('/diario/2026-12-03', ['body' => 'Mañana'])->assertUnprocessable();
        $this->get('/diario/2026-12-03')->assertRedirect('/diario');
        $this->get('/diario/2026-12-02')->assertOk()->assertViewHas('siguiente', null);
        $this->get('/diario/2026-12-01')->assertOk()->assertViewHas('siguiente', '2026-12-02')->assertViewHas('anterior', '2026-11-30');
        $this->putJson('/diario/2026-13-01', ['mood' => 3])->assertNotFound();
        $this->putJson('/diario/2026-12-01', ['mood' => 6])->assertJsonValidationErrors('mood');
        $this->get('/diario?ir=2026-11-15')->assertRedirect('/diario/2026-11-15');
    }

    #[Test]
    public function tira_de_28_dias_y_lista_con_extracto(): void
    {
        $this->actingAs($this->usuarioCon('diario'));
        $this->putJson('/diario/2026-12-02', ['mood' => 5])->assertOk();
        $this->putJson('/diario/2026-11-05', ['mood' => 1, 'body' => str_repeat('palabra ', 40)])->assertOk();
        $this->putJson('/diario/2026-11-04', ['mood' => 3])->assertOk(); // fuera de la tira

        $this->get('/diario')->assertOk()
            ->assertViewHas('datos', function ($d) {
                $tira = collect($d['tira'])->keyBy('fecha');

                return count($d['tira']) === 28
                    && $d['tira'][0]['fecha'] === '2026-11-05'
                    && $tira['2026-12-02']['mood'] === 5
                    && $tira['2026-11-05']['escrita'] === true
                    && ! $tira->has('2026-11-04');
            })
            ->assertViewHas('lista', function ($lista) {
                return array_column($lista, 'fecha') === ['2026-12-02', '2026-11-05', '2026-11-04']
                    && mb_strlen($lista[1]['extracto']) <= 123
                    && $lista[0]['extracto'] === '';
            });

        $this->get('/diario?antes=2026-11-05')->assertOk()->assertViewHas('lista', fn ($l) => array_column($l, 'fecha') === ['2026-11-04']);
    }

    #[Test]
    public function el_diario_de_otro_usuario_no_se_ve(): void
    {
        $this->actingAs($this->usuarioCon('diario'));
        $this->putJson('/diario/2026-12-02', ['body' => 'Privado', 'mood' => 2])->assertOk();

        $this->actingAs($this->usuarioCon('diario'));
        $this->get('/diario')->assertOk()->assertDontSee('Privado')->assertViewHas('datos', fn ($d) => $d['mood'] === null);
        // Escribir el mismo día crea la suya, no toca la del otro
        $this->putJson('/diario/2026-12-02', ['body' => 'Mío'])->assertOk();
        $this->assertSame(2, JournalEntry::withoutGlobalScope('user')->where('date', '2026-12-02')->count());
        $this->assertSame(['Mío'], JournalEntry::pluck('body')->all());

        $this->actingAs($this->usuarioCon('tareas'));
        $this->get('/diario')->assertForbidden();
    }
}
