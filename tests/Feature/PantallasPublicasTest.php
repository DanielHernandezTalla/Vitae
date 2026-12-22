<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Login y errores con la marca de Vitae (cielo según la hora y escena de noche). */
class PantallasPublicasTest extends TestCase
{
    #[Test]
    public function el_login_muestra_el_cielo_segun_la_hora_y_recordarme(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('class="v-cielo"', false)
            ->assertSee('v-cristal', false)
            ->assertSee('vitaeCielo', false)
            ->assertSee('vitae-isotipo-claro.svg', false)
            ->assertSee('Recordarme')
            ->assertSee('name="remember"', false)
            ->assertDontSee('MTISS');
    }

    #[Test]
    public function el_service_worker_se_pide_con_la_version_de_su_contenido(): void
    {
        $this->get('/login')->assertSee('sw.js?v=' . substr(md5_file(public_path('sw.js')), 0, 10), false);
    }

    #[Test]
    public function una_pagina_que_no_existe_muestra_la_escena_de_noche(): void
    {
        $this->get('/esta-pagina-no-existe')
            ->assertSee('vitae-noche.svg', false)
            ->assertSee('Esta página se perdió en la noche');
    }
}
