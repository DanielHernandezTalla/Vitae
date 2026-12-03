/*
 * Service worker de Vitae (PWA).
 * - Páginas de Laravel: siempre del servidor (son dinámicas y dependen de la sesión). Si no hay red, offline.html.
 * - CSS, JS, fuentes e íconos (/build/, /images/, /fonts/): de la caché primero. Los de /build/ llevan hash en el
 *   nombre, así que un deploy nuevo trae archivos nuevos y los viejos se van al cambiar VERSION.
 * - AJAX, formularios y todo lo que no sea GET pasan directo al servidor: nada de datos personales en la caché.
 * Al cambiar PRECARGA o la lógica, subir VERSION para que se reemplace la caché anterior.
 */
const VERSION = 'vitae-v1';
const PRECARGA = [
    '/offline.html',
    '/images/brand/vitae-icon.svg',
    '/images/brand/vitae-noche.svg',
    '/images/apps/gsk/icon-192.png',
    '/images/apps/gsk/icon-512.png',
];
const ESTATICOS = ['/build/', '/images/', '/fonts/'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll(PRECARGA)));
    self.skipWaiting();
});

// Borra cachés de versiones anteriores (incluidas las de la base: "mtiss-v1", "offline")
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((nombres) => Promise.all(nombres.filter((n) => n !== VERSION).map((n) => caches.delete(n))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const peticion = event.request;
    if (peticion.method !== 'GET') return;

    const url = new URL(peticion.url);
    if (url.origin !== self.location.origin) return;

    if (peticion.mode === 'navigate') {
        event.respondWith(fetch(peticion).catch(() => caches.match('/offline.html')));
        return;
    }

    if (ESTATICOS.some((prefijo) => url.pathname.startsWith(prefijo))) {
        event.respondWith(
            caches.open(VERSION).then((cache) =>
                cache.match(peticion).then((guardado) => guardado || fetch(peticion).then((respuesta) => {
                    if (respuesta.ok) cache.put(peticion, respuesta.clone());
                    return respuesta;
                }))
            )
        );
    }
});
