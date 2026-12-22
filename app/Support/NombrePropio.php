<?php

namespace App\Support;

/** Nombre de persona con mayúscula inicial: "DANIEL HERNANDEZ TALLA" → "Daniel Hernandez Talla"; "JUAN DE LA CRUZ" → "Juan de la Cruz". */
class NombrePropio
{
    /** Palabras que se quedan en minúscula dentro de un nombre */
    private const MINUSCULAS = ['de', 'del', 'la', 'las', 'los', 'y', 'e', 'da', 'van', 'von'];

    public static function de(?string $nombre): string
    {
        $nombre = trim(preg_replace('/\s+/', ' ', (string) $nombre));
        $palabras = explode(' ', mb_convert_case($nombre, MB_CASE_TITLE, 'UTF-8'));

        foreach ($palabras as $i => $palabra) {
            if ($i > 0 && in_array(mb_strtolower($palabra, 'UTF-8'), self::MINUSCULAS, true)) {
                $palabras[$i] = mb_strtolower($palabra, 'UTF-8');
            }
        }

        return implode(' ', $palabras);
    }
}
