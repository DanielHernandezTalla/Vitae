<?php

namespace Modules\Core\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Directorio de empleados de Kowi para dar de alta usuarios de GSK.
 *
 * Hoy se lee de la base de Vacaciones (DatJefeEmpleados), que mantiene RH. Si más adelante los
 * empleados pasan a una base propia, solo cambia la consulta de buscar(): el resto (controlador y
 * modal de alta) recibe siempre los mismos campos.
 */
class DirectorioEmpleados
{
    /** Palabras que se quedan en minúscula dentro de un nombre ("Juan de la Cruz") */
    private const MINUSCULAS = ['de', 'del', 'la', 'las', 'los', 'y', 'e', 'da', 'van', 'von'];

    /**
     * Busca por número de nómina (exacto o que empiece igual) o por nombre (todas las palabras, en
     * cualquier orden). Regresa hasta $limite empleados con: nomina, nombre, puesto, area, correo,
     * correo_jefe, y usuario (id y nombre del usuario de GSK que ya tiene esa nómina, o null).
     */
    public function buscar(string $texto, int $limite = 10): Collection
    {
        $texto = trim(preg_replace('/\s+/', ' ', $texto));
        if (mb_strlen($texto) < 2) {
            return collect();
        }

        $consulta = DB::connection('VACACIONES')
            ->table('DatJefeEmpleados')
            ->select('Empleado', 'NombreEmpleado', 'PUESTOS', 'AREAS', 'CorreoEmpleado', 'CorreoJefe')
            ->limit($limite);

        if (ctype_digit($texto)) {
            $consulta->where('Empleado', 'like', $texto . '%')->orderByRaw('LEN(Empleado)')->orderBy('Empleado');
        } else {
            foreach (explode(' ', $texto) as $palabra) {
                $consulta->where('NombreEmpleado', 'like', '%' . $palabra . '%');
            }
            $consulta->orderBy('NombreEmpleado');
        }

        $empleados = $consulta->get();

        // ¿Cuáles ya tienen usuario en GSK? (una sola consulta para toda la lista)
        $usuarios = User::whereIn('no_nomina', $empleados->pluck('Empleado')->map(fn ($n) => trim($n))->all())
            ->get(['id', 'name', 'no_nomina'])
            ->keyBy(fn ($u) => trim((string) $u->no_nomina));

        return $empleados->map(function ($e) use ($usuarios) {
            $nomina = trim((string) $e->Empleado);
            $usuario = $usuarios->get($nomina);

            return [
                'nomina' => $nomina,
                'nombre' => self::nombrePropio($e->NombreEmpleado),
                'puesto' => trim((string) $e->PUESTOS) ?: null,
                'area' => trim((string) $e->AREAS) ?: null,
                'correo' => self::correo($e->CorreoEmpleado),
                'correo_jefe' => self::correo($e->CorreoJefe),
                'usuario' => $usuario ? ['id' => $usuario->id, 'nombre' => $usuario->name] : null,
            ];
        })->values();
    }

    /** "DANIEL HERNANDEZ TALLA" → "Daniel Hernandez Talla"; "JUAN DE LA CRUZ" → "Juan de la Cruz" */
    public static function nombrePropio(?string $nombre): string
    {
        $nombre = trim(preg_replace('/\s+/', ' ', (string) $nombre));
        $palabras = explode(' ', mb_convert_case(mb_strtolower($nombre, 'UTF-8'), MB_CASE_TITLE, 'UTF-8'));

        foreach ($palabras as $i => $palabra) {
            if ($i > 0 && in_array(mb_strtolower($palabra, 'UTF-8'), self::MINUSCULAS, true)) {
                $palabras[$i] = mb_strtolower($palabra, 'UTF-8');
            }
        }

        return implode(' ', $palabras);
    }

    /** Correo en minúsculas, o null si viene vacío o no parece correo */
    private static function correo(?string $correo): ?string
    {
        $correo = mb_strtolower(trim((string) $correo), 'UTF-8');

        return filter_var($correo, FILTER_VALIDATE_EMAIL) ? $correo : null;
    }
}
