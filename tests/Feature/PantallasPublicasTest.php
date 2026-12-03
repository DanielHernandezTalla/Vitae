<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Login y errores con la marca de Vitae (escenas de amanecer y de noche). */
class PantallasPublicasTest extends TestCase
{
    #[Test]
    public function el_login_muestra_la_escena_del_amanecer_y_recordarme(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('vitae-amanecer.svg', false)
            ->assertSee('vitae-isotipo-claro.svg', false)
            ->assertSee('Recordarme en este equipo')
            ->assertSee('name="remember"', false)
            ->assertDontSee('MTISS');
    }

    #[Test]
    public function una_pagina_que_no_existe_muestra_la_escena_de_noche(): void
    {
        $this->get('/esta-pagina-no-existe')
            ->assertSee('vitae-noche.svg', false)
            ->assertSee('Esta página se perdió en la noche');
    }
}
