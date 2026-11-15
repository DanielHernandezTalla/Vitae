<?php

return [
    'name' => 'Archivos',

    /*
    | El contenido se guarda en la base ARCHIVOS (tabla contenidos). El disco 'archivos' de config/filesystems.php
    | solo se usa para leer los archivos anteriores, hasta pasarlos a la base con: php artisan archivos:mover-a-bd
    */

    // Tamaño máximo por archivo (MB). Revisar también upload_max_filesize / post_max_size de PHP
    // y maxAllowedContentLength en web.config.
    'max_mb' => (int) env('ARCHIVOS_MAX_MB', 50),

    // Imágenes: se comprimen al subirlas
    'imagenes' => [
        'tipos' => ['image/jpeg', 'image/png', 'image/webp'],
        'ancho_max' => 1920,
        'calidad' => 80,
        'miniatura' => 320,
    ],

    // Días en la papelera antes de borrarse para siempre (tarea diaria archivos:limpiar)
    'papelera_dias' => 30,

    // Versiones anteriores que se guardan de cada archivo
    'versiones' => 5,

    // Días que se guarda el registro de actividad
    'actividad_dias' => 365,

    /*
    | Borrar el contenido físico que ya nadie usa. Apagado por omisión: encenderlo en cada servidor solo después de
    | correr archivos:mover-a-bd y chat:archivos-a-elementos (antes, hay archivos en uso que todavía no tienen vínculo).
    */
    'limpieza' => (bool) env('ARCHIVOS_LIMPIEZA', false),

    // Extensiones que no se aceptan
    'extensiones_bloqueadas' => ['exe', 'bat', 'cmd', 'com', 'msi', 'ps1', 'vbs', 'js', 'jar', 'scr', 'dll'],
];
