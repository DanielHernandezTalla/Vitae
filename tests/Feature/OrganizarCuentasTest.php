<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Finanzas\Entities\Account;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Finanzas en el celular: la pila de cuentas en el orden del usuario y las cuentas ocultas (Rediseño móvil, fase R3). */
class OrganizarCuentasTest extends TestCase
{
    use DatabaseTransactions;

    private function cuenta(string $nombre, string $tipo = 'bank'): Account
    {
        return Account::create(['name' => $nombre, 'kind' => $tipo, 'opened_on' => '2026-12-01', 'position' => Account::max('position') + 1]);
    }

    #[Test]
    public function ordenar_y_ocultar_cambian_la_pila_pero_no_el_patrimonio(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $a = $this->cuenta('Primera cuenta');
        $b = $this->cuenta('Segunda cuenta');
        $c = $this->cuenta('Tercera cuenta', 'cash');

        $this->putJson('/finanzas/cuentas/orden', ['ids' => [$c->id, $a->id, $b->id]])->assertOk();
        $this->assertSame([1, 2, 3], [$c->fresh()->position, $a->fresh()->position, $b->fresh()->position]);

        $this->patchJson("/finanzas/cuentas/{$b->id}/visible", ['hidden' => true])->assertOk()
            ->assertJsonPath('mensaje', 'Segunda cuenta ya no sale en Finanzas.');
        $this->assertTrue($b->fresh()->hidden_in_summary);

        $pila = $this->get('/finanzas')->assertOk()->assertSee('1 cuenta oculta')->viewData('pila');
        $this->assertSame([$c->id, $a->id], array_column($pila, 'id'));

        $this->get('/finanzas/cuentas')->assertOk()->assertSee('Segunda cuenta');
    }

    #[Test]
    public function no_se_pueden_ordenar_ni_ocultar_cuentas_de_otro_usuario(): void
    {
        $this->actingAs($this->usuarioCon('finanzas'));
        $ajena = $this->cuenta('Ajena');

        $this->actingAs($this->usuarioCon('finanzas'));
        $propia = $this->cuenta('Propia');
        $this->putJson('/finanzas/cuentas/orden', ['ids' => [$ajena->id, $propia->id]])->assertNotFound();
        $this->patchJson("/finanzas/cuentas/{$ajena->id}/visible", ['hidden' => true])->assertNotFound();

        $this->assertFalse(Account::deUsuario($ajena->user_id)->find($ajena->id)->hidden_in_summary);
    }
}
