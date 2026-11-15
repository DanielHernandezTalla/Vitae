<?php

/*
|--------------------------------------------------------------------------
| Dominios de GSK y de sus apps
|--------------------------------------------------------------------------
|
| Ninguna URL se escribe a mano: cada app tiene su variable en el .env y el código usa config('domains.<app>').
| Todas apuntan a la misma carpeta del proyecto; solo cambia el nombre. La sesión se comparte por SESSION_DOMAIN.
| Las apps (todo menos 'gsk') viven en su subdominio con su propio login (SoloRutasApp): en ese nombre solo
| responden sus rutas, que van bajo /<app> (/chat, /archivos).
|
*/

return [
    'gsk' => env('GSK_DOMAIN', parse_url((string) env('APP_URL'), PHP_URL_HOST)),

    'archivos' => env('ARCHIVOS_DOMAIN', 'archivos.gsk.code.com.mx'),

    'notas' => env('NOTAS_DOMAIN', 'notas.gsk.code.com.mx'),
];
