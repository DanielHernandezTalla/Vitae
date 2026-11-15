<?php

return [
    'name' => 'Notas',

    /*
    | Colores de las notas: clave guardada en notas.color => [fondo, borde, nombre en pantalla]. El orden es el de la
    | paleta y la primera es la de las notas nuevas. Tonos de granja (maíz, salvia, cielo, cerdito, paja…); las claves
    | no cambian porque son las que están guardadas en la base.
    */
    'colores' => [
        'amarillo' => ['#FCEBA4', '#EFCB5A', 'Maíz'],
        'verde' => ['#DDEFC8', '#A8CE7C', 'Salvia'],
        'azul' => ['#CFE7F5', '#8EC4E4', 'Cielo'],
        'rosa' => ['#FBD7E3', '#F2A5C0', 'Cerdito'],
        'naranja' => ['#F7DDB6', '#E5B571', 'Paja'],
        'morado' => ['#E3DCF7', '#BFB0EA', 'Lavanda'],
        'gris' => ['#E7E5E4', '#D6D3D1', 'Piedra'],
        'blanco' => ['#FFFFFF', '#E7E5E4', 'Blanco'],
    ],

    // Estilos de hoja (fondo de la nota, como cuaderno): clave guardada en notas.hoja => nombre. La primera es la de omisión.
    'hojas' => [
        'lisa' => 'Lisa',
        'rayada' => 'Rayada',
        'cuadricula' => 'Cuadriculada',
        'puntos' => 'Puntos',
    ],

    // Colores de las carpetas: clave guardada en carpetas.color => color del ícono. La primera es la de omisión.
    'colores_carpeta' => [
        'gris' => '#78716C',
        'rojo' => '#DC2626',
        'naranja' => '#EA580C',
        'amarillo' => '#CA8A04',
        'verde' => '#16A34A',
        'azul' => '#2563EB',
        'morado' => '#9333EA',
        'rosa' => '#DB2777',
    ],

    // Largo máximo del texto de una nota (caracteres)
    'max_contenido' => 20000,

    // Checklist: elementos por nota y largo de cada uno
    'max_elementos' => 200,
    'max_elemento' => 500,
];
