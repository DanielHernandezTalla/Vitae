<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Rutina\Entities\Habit;
use Modules\Semana\Entities\ScheduleItem;
use Modules\Semana\Entities\ScheduleRow;
use Modules\Semana\Entities\ScheduleTag;
use Modules\Semana\Entities\WeekNote;

/**
 * Los datos del Anexo de docs/spec.md: la rutina diaria y la semana tipo de las hojas "Mi rutina diaria" y
 * "Mi semana organizada", para empezar con datos reales. Comando: php artisan vitae:cargar-anexo <correo>.
 *
 * Repetible: cada parte se carga solo si el usuario todavía no tiene nada de ella (pasos, actividades, notas, frase).
 * Usa las filas y etiquetas de VitaeStarterKit (las crea si faltan).
 */
class AnexoVitae
{
    public const FRASE = 'Si un día no cumples todo, no pasa nada; retómalo mañana. Importa la constancia, no la perfección.';

    /** bloque => [[nombre, días ISO o null, nota]] */
    public const RUTINA = [
        'morning' => [
            ['Vaso de agua al levantarme', null, null],
            ['Tender la cama', null, null],
            ['Gym', [2, 3, 4, 5, 6, 7], 'Los lunes descanso'],
            ['Bañarme', null, null],
            ['Lavarme la cara (CeraVe)', null, null],
            ['Hydro Boost', null, null],
            ['Protector solar', null, null],
            ['Bálsamo de labios', null, null],
            ['Lavarme los dientes', null, null],
            ['Desodorante', null, null],
            ['Desayunar', null, null],
        ],
        'day' => [
            ['Tomar agua', null, null],
            ['Comer una fruta o verdura', null, null],
            ['Leer 15 a 20 min en mi descanso', null, null],
        ],
        'night' => [
            ['Dejar listo: ropa de gym, mochila y tóper', null, null],
            ['Lavarme la cara (CeraVe)', null, null],
            ['Hydro Boost', null, null],
            ['Bálsamo de labios', null, null],
            ['Dientes e hilo dental', null, null],
            ['Regresar todo a su lugar', null, null],
            ['Ropa sucia en su lugar', null, null],
            ['Celular fuera 30 min antes de dormir', null, null],
            ['Dormir a mi hora (21:30)', null, null],
        ],
        'weekly' => [
            ['Cortarme las uñas', null, null],
            ['Cambiar sábanas y toalla', null, null],
            ['Barrer o trapear', null, null],
            ['Sacudir los cubos y el espejo', null, null],
        ],
    ];

    /** Etiqueta de cada fila (las actividades la toman salvo que digan otra); null = sin etiqueta. */
    public const ETIQUETA_FILA = [
        'Despertar' => null,
        'Gym' => 'Gym',
        'Trabajo' => 'Trabajo',
        'Tarde y noche' => 'Novia',
        'Dejar listo' => 'Dejar listo',
        'Dormir' => null,
    ];

    /**
     * fila => [día ISO => [título, inicio, fin, etiqueta (opcional: null quita la de la fila)]]
     * Los días "Libre" o "Nada" quedan sin etiqueta.
     */
    public const SEMANA = [
        'Despertar' => [
            1 => ['Despertar', '06:15', null],
            2 => ['Despertar', '04:55', null],
            3 => ['Despertar', '04:55', null],
            4 => ['Despertar', '04:55', null],
            5 => ['Despertar', '04:55', null],
            6 => ['Despertar', '04:55', null],
            7 => ['Libre', null, null],
        ],
        'Gym' => [
            1 => ['Descanso y lonche del día', null, null, 'Descanso'],
            2 => ['Gym', '05:20', '06:30'],
            3 => ['Gym', '05:20', '06:30'],
            4 => ['Gym', '05:20', '06:30'],
            5 => ['Gym', '05:20', '06:30'],
            6 => ['Gym', '05:20', '06:30'],
            7 => ['Gym a la hora que quieras', null, null],
        ],
        'Trabajo' => [
            1 => ['Trabajo', '08:00', '17:00'],
            2 => ['Trabajo', '08:00', '17:00'],
            3 => ['Trabajo', '08:00', '17:00'],
            4 => ['Trabajo', '08:00', '17:00'],
            5 => ['Trabajo', '08:00', '15:00'],
            6 => ['Trabajo', '08:00', '13:00'],
            7 => ['Libre', null, null, null],
        ],
        'Tarde y noche' => [
            1 => ['Cocinar para mar., mié. y jue.', null, null, 'Cocinar'],
            2 => ['Novia desde las 19:00', '19:00', null],
            3 => ['Cocinar para el viernes', null, null, 'Cocinar'],
            4 => ['Novia desde las 19:00', '19:00', null],
            5 => ['Sábanas, cuarto y planear', null, null, 'Pendientes de la semana'],
            6 => ['Novia en la tarde', null, null],
            7 => ['Novia o día libre', null, null],
        ],
        'Dejar listo' => [
            1 => ['Dejar listo', '21:00', null],
            2 => ['Dejar listo antes de salir', '18:00', null],
            3 => ['Dejar listo', '21:00', null],
            4 => ['Dejar listo antes de salir', '18:00', null],
            5 => ['Dejar listo', '21:00', null],
            6 => ['Dejar listo antes de dormir', null, null],
            7 => ['Nada, el lunes descansas', null, null, null],
        ],
        'Dormir' => [
            1 => ['Dormir', '21:30', null],
            2 => ['Dormir (meta)', '22:00', null],
            3 => ['Dormir', '21:30', null],
            4 => ['Dormir (meta)', '22:00', null],
            5 => ['Dormir', '21:30', null],
            6 => ['Dormir, flexible', null, null],
            7 => ['Dormir', '22:30', null],
        ],
    ];

    public const NOTAS = [
        ['Noches de visita', [
            'Martes y jueves a las 18:00 dejas listo la ropa del gym, la mochila y el tóper.',
            'Al regresar solo haces tu rutina de noche y a dormir.',
            'Meta: estar dormido a las 22:00.',
        ]],
        ['Cocina', [
            'Lunes en la mañana: el lonche de ese día (no hay gym).',
            'Lunes en la noche: lonches de martes, miércoles y jueves.',
            'Miércoles en la noche: el lonche del viernes.',
            'Si el domingo está libre, adelanta el del lunes y esa mañana te la tomas tranquilo.',
        ]],
    ];

    public function __construct(private readonly VitaeStarterKit $kit) {}

    /** @return array<string, int> lo que se cargó: pasos, actividades, notas, frase */
    public function cargar(User $usuario): array
    {
        return DB::transaction(function () use ($usuario) {
            $this->kit->sembrar($usuario);

            return [
                'pasos' => $this->rutina($usuario),
                'actividades' => $this->semana($usuario),
                'notas' => $this->notas($usuario),
                'frase' => $this->frase($usuario),
            ];
        });
    }

    private function rutina(User $usuario): int
    {
        if (Habit::deUsuario($usuario)->exists()) {
            return 0;
        }

        $n = 0;
        foreach (self::RUTINA as $bloque => $pasos) {
            foreach ($pasos as $i => [$nombre, $dias, $nota]) {
                $this->guardar(new Habit([
                    'name' => $nombre, 'block' => $bloque, 'days_of_week' => $dias, 'note' => $nota, 'position' => $i + 1,
                ]), $usuario);
                $n++;
            }
        }

        return $n;
    }

    private function semana(User $usuario): int
    {
        if (ScheduleItem::deUsuario($usuario)->exists()) {
            return 0;
        }

        $filas = ScheduleRow::deUsuario($usuario)->pluck('id', 'name');
        $etiquetas = ScheduleTag::deUsuario($usuario)->pluck('id', 'name');

        $n = 0;
        foreach (self::SEMANA as $fila => $dias) {
            $filaId = $filas[$fila] ?? null;
            if (! $filaId) {
                continue; // El usuario renombró o borró esa fila
            }
            foreach ($dias as $dia => $actividad) {
                [$titulo, $inicio, $fin] = $actividad;
                $etiqueta = array_key_exists(3, $actividad) ? $actividad[3] : self::ETIQUETA_FILA[$fila];
                $this->guardar(new ScheduleItem([
                    'schedule_row_id' => $filaId,
                    'schedule_tag_id' => $etiqueta ? ($etiquetas[$etiqueta] ?? null) : null,
                    'day_of_week' => $dia,
                    'title' => $titulo,
                    'start_time' => $inicio,
                    'end_time' => $fin,
                    'position' => 1,
                ]), $usuario);
                $n++;
            }
        }

        return $n;
    }

    private function notas(User $usuario): int
    {
        if (WeekNote::deUsuario($usuario)->exists()) {
            return 0;
        }
        foreach (self::NOTAS as $i => [$titulo, $lineas]) {
            $this->guardar(new WeekNote(['title' => $titulo, 'body' => implode("\n", $lineas), 'position' => $i + 1]), $usuario);
        }

        return count(self::NOTAS);
    }

    private function frase(User $usuario): int
    {
        if ($usuario->daily_tip) {
            return 0;
        }
        $usuario->forceFill(['daily_tip' => self::FRASE])->save();

        return 1;
    }

    private function guardar($modelo, User $usuario): void
    {
        $modelo->user_id = $usuario->id;
        $modelo->save();
    }
}
