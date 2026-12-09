<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UserClock;
use App\Support\Dinero;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\TermDeposit;
use Modules\Finanzas\Services\TermDeposits;
use Throwable;

/**
 * Carga inversiones a plazo desde un CSV a una cuenta de tipo "Inversión a plazo" de un usuario, con el mismo servicio
 * que la pantalla (TermDeposits): aparta el capital, calcula el interés estimado y el vencimiento.
 *
 * CSV con encabezado: nombre,capital,tasa,vence,dias  (capital en pesos "1,250.50"; tasa en por ciento "9.09";
 * vence AAAA-MM-DD; dias = plazo). El inicio es vence − dias. Las que ya existan con el mismo nombre en la cuenta se
 * saltan, así que se puede correr otra vez sin duplicar. Todo o nada: si una falla, no se guarda ninguna.
 */
class CargarInversiones extends Command
{
    protected $signature = 'vitae:cargar-inversiones
        {email : Correo del usuario}
        {archivo : Ruta del CSV}
        {--cuenta= : Nombre de la cuenta de inversión a plazo (si el usuario tiene una sola, no hace falta)}
        {--desde= : Cuenta de donde sale el dinero (si no, se toma del disponible de la cuenta de inversión)}
        {--probar : Solo muestra lo que cargaría, sin guardar}';

    protected $description = 'Carga inversiones a plazo desde un CSV (nombre,capital,tasa,vence,dias)';

    public function handle(): int
    {
        $usuario = User::where('email', $this->argument('email'))->first();
        if (! $usuario) {
            $this->error('No existe un usuario con ese correo.');

            return self::FAILURE;
        }

        // Los modelos y servicios trabajan con el usuario en sesión (BelongsToUser) y su reloj
        Auth::setUser($usuario);
        app()->forgetScopedInstances();
        app()->forgetInstance(UserClock::class);

        try {
            $filas = $this->leer($this->argument('archivo'));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $cuenta = $this->cuenta();
        if (! $cuenta) {
            return self::FAILURE;
        }

        $desde = null;
        if ($this->option('desde')) {
            $desde = Account::where('name', $this->option('desde'))->first();
            if (! $desde) {
                $this->error("No existe la cuenta \"{$this->option('desde')}\".");

                return self::FAILURE;
            }
        }

        $existentes = TermDeposit::where('account_id', $cuenta->id)->pluck('name')->map(fn ($n) => mb_strtolower(trim((string) $n)))->all();
        $nuevas = array_values(array_filter($filas, fn ($f) => ! in_array(mb_strtolower($f['nombre']), $existentes, true)));
        $saltadas = count($filas) - count($nuevas);
        $total = array_sum(array_column($nuevas, 'capital'));

        $this->table(
            ['Nombre', 'Capital', 'Tasa', 'Inicio', 'Días', 'Vence', ''],
            array_map(fn ($f) => [
                $f['nombre'], Dinero::formato($f['capital']), Dinero::porcentaje($f['tasa']), $f['inicio'], $f['dias'], $f['vence'],
                in_array(mb_strtolower($f['nombre']), $existentes, true) ? 'ya existe' : 'nueva',
            ], $filas),
        );
        $this->line("Cuenta: {$cuenta->name}. Nuevas: ".count($nuevas).' por '.Dinero::formato($total).". Ya existían: {$saltadas}.");

        if (! $nuevas) {
            $this->comment('No hay nada que cargar.');

            return self::SUCCESS;
        }

        if (! $desde && $total > (int) $cuenta->balance_cents) {
            $this->error('El disponible de '.$cuenta->name.' es '.Dinero::formato((int) $cuenta->balance_cents)
                .' y las nuevas suman '.Dinero::formato($total).'. Registra primero el depósito a esa cuenta o usa --desde=<cuenta>.');

            return self::FAILURE;
        }

        if ($this->option('probar')) {
            $this->comment('Prueba: no se guardó nada.');

            return self::SUCCESS;
        }

        try {
            DB::transaction(function () use ($nuevas, $cuenta, $desde) {
                $servicio = app(TermDeposits::class);
                foreach ($nuevas as $f) {
                    $servicio->crear($cuenta->fresh(), $f['capital'], $f['tasa'], $f['inicio'], $f['dias'], 'at_maturity', $f['nombre'], $desde?->fresh());
                }
            });
        } catch (ValidationException $e) {
            $this->error('No se guardó nada: '.collect($e->errors())->flatten()->first());

            return self::FAILURE;
        }

        Auth::forgetUser();
        $this->info('Listo: '.count($nuevas).' inversiones cargadas en '.$cuenta->name.'.');

        return self::SUCCESS;
    }

    private function cuenta(): ?Account
    {
        $plazos = Account::where('kind', 'fixed_term')->get();
        $nombre = $this->option('cuenta');

        if ($nombre) {
            $cuenta = $plazos->first(fn ($c) => mb_strtolower($c->name) === mb_strtolower($nombre));
            if (! $cuenta) {
                $this->error("No hay una cuenta de inversión a plazo llamada \"{$nombre}\". Tiene: ".($plazos->pluck('name')->implode(', ') ?: 'ninguna').'.');
            }

            return $cuenta;
        }

        if ($plazos->count() === 1) {
            return $plazos->first();
        }

        $this->error($plazos->isEmpty()
            ? 'El usuario no tiene cuentas de inversión a plazo. Créala primero en Finanzas > Cuentas.'
            : 'Tiene varias cuentas de inversión a plazo; elige una con --cuenta="'.$plazos->first()->name.'". Tiene: '.$plazos->pluck('name')->implode(', ').'.');

        return null;
    }

    /** @return array<int, array{nombre: string, capital: int, tasa: string, vence: string, dias: int, inicio: string}> */
    private function leer(string $archivo): array
    {
        if (! is_file($archivo) || ! ($h = fopen($archivo, 'r'))) {
            throw new \RuntimeException("No encuentro el archivo {$archivo}.");
        }

        $encabezado = fgetcsv($h);
        $encabezado = array_map(fn ($c) => mb_strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $c))), $encabezado ?: []);
        $faltan = array_diff(['nombre', 'capital', 'tasa', 'vence', 'dias'], $encabezado);
        if ($faltan) {
            throw new \RuntimeException('Al CSV le faltan las columnas: '.implode(', ', $faltan).'.');
        }

        $filas = [];
        $linea = 1;
        while (($valores = fgetcsv($h)) !== false) {
            $linea++;
            if (count(array_filter($valores, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $f = array_combine($encabezado, array_pad(array_map('trim', $valores), count($encabezado), ''));
            try {
                $capital = Dinero::aCentavos($f['capital']);
                $tasa = BigDecimal::of(str_replace('%', '', $f['tasa']))->dividedBy(100, 4, RoundingMode::HALF_UP);
                $vence = CarbonImmutable::createFromFormat('!Y-m-d', $f['vence']);
                $dias = (int) $f['dias'];
            } catch (Throwable) {
                throw new \RuntimeException("Línea {$linea}: revisa capital, tasa y vence (AAAA-MM-DD).");
            }
            if ($f['nombre'] === '' || ! $capital || $capital <= 0 || ! $vence || $dias < 1 || $tasa->isNegativeOrZero()) {
                throw new \RuntimeException("Línea {$linea}: faltan datos o no son válidos.");
            }
            $filas[] = [
                'nombre' => $f['nombre'],
                'capital' => $capital,
                'tasa' => (string) $tasa,
                'vence' => $vence->toDateString(),
                'dias' => $dias,
                'inicio' => $vence->subDays($dias)->toDateString(),
            ];
        }
        fclose($h);

        if (! $filas) {
            throw new \RuntimeException('El CSV no trae inversiones.');
        }

        return $filas;
    }
}
