<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\TermDeposit;
use Modules\Finanzas\Services\Ledger;
use Modules\Finanzas\Services\TermDeposits;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CargarInversionesTest extends TestCase
{
    use DatabaseTransactions;

    private string $csv;

    protected function setUp(): void
    {
        parent::setUp();
        $ahora = CarbonImmutable::parse('2026-12-09 18:00:00', 'UTC');
        CarbonImmutable::setTestNow($ahora);
        Carbon::setTestNow($ahora);

        $this->csv = tempnam(sys_get_temp_dir(), 'inv');
        file_put_contents($this->csv, "nombre,capital,tasa,vence,dias\n"
            ."MTISS Enero,130.00,9.09,2027-01-19,365\n"
            ."Cosecha 12,\"112,000.00\",12.50,2027-05-03,365\n"
            ."Incentivo inundacion,5717.00,12.00%,2027-12-24,420\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->csv);
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function preparar(int $saldo): array
    {
        $usuario = $this->usuarioCon('finanzas');
        $this->actingAs($usuario);
        app()->forgetScopedInstances();
        $cuenta = Account::create(['name' => 'Caja', 'kind' => 'fixed_term', 'opening_balance_cents' => $saldo, 'opened_on' => '2025-01-01']);
        app(Ledger::class)->recalcular($cuenta);
        // La primera ya estaba registrada a mano
        app(TermDeposits::class)->crear($cuenta->fresh(), 13_000, '0.0909', '2026-01-19', 365, 'at_maturity', 'MTISS Enero');
        Auth::forgetUser();

        return [$usuario, $cuenta];
    }

    #[Test]
    public function carga_las_que_faltan_y_no_duplica(): void
    {
        [$usuario, $cuenta] = $this->preparar(13_000 + 11_200_000 + 571_700);

        $this->artisan('vitae:cargar-inversiones', ['email' => $usuario->email, 'archivo' => $this->csv])->assertSuccessful();

        $inversiones = TermDeposit::deUsuario($usuario)->where('account_id', $cuenta->id)->orderBy('matures_on')->get();
        $this->assertSame(['MTISS Enero', 'Cosecha 12', 'Incentivo inundacion'], $inversiones->pluck('name')->all());

        $incentivo = $inversiones->last();
        $this->assertSame(571_700, (int) $incentivo->principal_cents);
        $this->assertSame('0.1200', (string) $incentivo->annual_rate);
        $this->assertSame('2026-10-30', $incentivo->started_on->toDateString());
        $this->assertSame(420, (int) $incentivo->term_days);
        $this->assertSame('2027-12-24', $incentivo->matures_on->toDateString());
        $this->assertSame('2026-05-03', $inversiones[1]->started_on->toDateString());
        $this->assertSame(0, (int) Account::deUsuario($usuario)->find($cuenta->id)->balance_cents);

        // Otra vez: no hay nada nuevo
        $this->artisan('vitae:cargar-inversiones', ['email' => $usuario->email, 'archivo' => $this->csv])
            ->expectsOutputToContain('No hay nada que cargar')->assertSuccessful();
        $this->assertSame(3, TermDeposit::deUsuario($usuario)->count());
    }

    #[Test]
    public function sin_disponible_suficiente_no_carga_nada(): void
    {
        [$usuario] = $this->preparar(13_000 + 100_000);

        $this->artisan('vitae:cargar-inversiones', ['email' => $usuario->email, 'archivo' => $this->csv])
            ->expectsOutputToContain('Registra primero el depósito')->assertFailed();
        $this->assertSame(1, TermDeposit::deUsuario($usuario)->count());
    }

    #[Test]
    public function en_prueba_no_guarda(): void
    {
        [$usuario] = $this->preparar(13_000 + 11_200_000 + 571_700);

        $this->artisan('vitae:cargar-inversiones', ['email' => $usuario->email, 'archivo' => $this->csv, '--probar' => true])
            ->expectsOutputToContain('Nuevas: 2')->assertSuccessful();
        $this->assertSame(1, TermDeposit::deUsuario($usuario)->count());
    }
}
