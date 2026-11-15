<?php

namespace App\Support;

/**
 * Formato de textos para mostrar en pantalla.
 *
 * Uso en Blade: {{ \App\Support\Texto::titulo($f['granja']) }}
 */
class Texto
{
    /** Palabras que van en minúscula dentro de un nombre (salvo al inicio) */
    private const MENORES = ['DE', 'DEL', 'LA', 'LAS', 'EL', 'LOS', 'Y'];

    /**
     * Nombre que viene en MAYÚSCULAS (p. ej. de GCS) en tipo título, sin tocar lo que debe quedar igual:
     * siglas sin vocales (SPR, RL), palabras de 1–2 letras (AP, SA), abreviaturas con punto (S.A., C.V.) y
     * claves con números (4-6). "de/del/la/…" quedan en minúscula.
     *   "DINAMICA DEL PACIFICO SPR DE RL" → "Dinamica del Pacifico SPR de RL"
     *   "GENETIKOWI, S.A. DE C.V."        → "Genetikowi, S.A. de C.V."
     * Solo cambia cómo se ve; el dato no se toca. Si el texto ya trae minúsculas (p. ej. "ThinkPad", "iMac") se
     * respeta tal cual: alguien lo capturó así a propósito.
     */
    public static function titulo(?string $texto): string
    {
        if (preg_match('/\p{Ll}/u', (string) $texto)) {
            return (string) $texto;
        }

        $partes = preg_split('/(\s+)/u', trim((string) $texto), -1, PREG_SPLIT_DELIM_CAPTURE);

        foreach ($partes as $i => $parte) {
            if (trim($parte) === '' || preg_match('/[\d.]/u', $parte) || !preg_match('/[AEIOUÁÉÍÓÚ]/iu', $parte)) {
                continue;
            }

            $limpia = rtrim($parte, ',;');
            if ($i > 0 && in_array(mb_strtoupper($limpia), self::MENORES, true)) {
                $partes[$i] = mb_strtolower($parte);
            } elseif (mb_strlen($limpia) > 2) {
                $partes[$i] = mb_convert_case(mb_strtolower($parte), MB_CASE_TITLE, 'UTF-8');
            }
        }

        return implode('', $partes);
    }
}
