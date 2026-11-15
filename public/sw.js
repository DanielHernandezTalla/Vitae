/*
 * Service worker de ERP MTISS (PWA).
 * No guarda páginas de Laravel (son dinámicas y dependen de la sesión): solo muestra offline.html
 * cuando una navegación falla por falta de red. CSS, JS, imágenes, AJAX y formularios pasan directo al servidor.
 * Al cambiar los archivos de ARCHIVOS, subir VERSION para que se reemplace la caché anterior.
 */
const VERSION = "mtiss-v1";
const ARCHIVOS = ["/offline.html", "/images/brand/mtiss-mark.svg"];

self.addEventListener("install", (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll(ARCHIVOS)));
    self.skipWaiting();
});

// Borra cachés de versiones anteriores (incluida la vieja "offline")
self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches.keys()
            .then((nombres) => Promise.all(nombres.filter((n) => n !== VERSION).map((n) => caches.delete(n))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener("fetch", (event) => {
    if (event.request.mode !== "navigate") return;

    event.respondWith(
        fetch(event.request).catch(() => caches.match("/offline.html"))
    );
});
