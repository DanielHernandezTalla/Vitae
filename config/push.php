<?php

// Notificaciones push (Web Push con VAPID). Las llaves se generan una vez por servidor con
// `php artisan vitae:llaves-push`, que las escribe en el .env. Sin llaves, Vitae guarda los avisos en la campana
// de Hoy pero no manda push.
return [
    'publica' => env('VAPID_PUBLIC_KEY'),
    'privada' => env('VAPID_PRIVATE_KEY'),
    // Contacto para el servicio de push del navegador (una URL o mailto:)
    'contacto' => env('VAPID_SUBJECT', env('APP_URL', 'https://vitae.mtiss.com.mx')),
];
