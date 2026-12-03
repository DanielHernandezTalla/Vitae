<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AnexoVitae;
use Illuminate\Console\Command;

/**
 * Carga la rutina diaria, la semana tipo, las notas de la semana y la frase del día del Anexo de docs/spec.md
 * a un usuario. Repetible: lo que el usuario ya tenga no se toca.
 */
class CargarAnexoVitae extends Command
{
    protected $signature = 'vitae:cargar-anexo {email : Correo del usuario}';

    protected $description = 'Carga la rutina y la semana tipo del Anexo (docs/spec.md) a un usuario';

    public function handle(AnexoVitae $anexo): int
    {
        $usuario = User::where('email', $this->argument('email'))->first();

        if (! $usuario) {
            $this->error('No existe un usuario con ese correo.');

            return self::FAILURE;
        }

        $cargado = $anexo->cargar($usuario);

        $this->info("Listo para {$usuario->name}:");
        $this->line("  Pasos de rutina:          {$cargado['pasos']}");
        $this->line("  Actividades de la semana: {$cargado['actividades']}");
        $this->line("  Notas de la semana:       {$cargado['notas']}");
        $this->line('  Frase del día:            ' . ($cargado['frase'] ? 'sí' : 'ya tenía'));
        if (! array_sum($cargado)) {
            $this->comment('No se cargó nada: el usuario ya tenía sus datos.');
        }

        return self::SUCCESS;
    }
}
