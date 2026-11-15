// flatpickr local (sin CDN), en español. Solo lo cargan las pantallas que lo usan:
//     @vite(['resources/css/flatpickr.css', 'resources/js/flatpickr.js'])
// El CSS va como entrada aparte (resources/css/flatpickr.css): importado desde este módulo no se
// aplicaba con el servidor de desarrollo de Vite.
// Es un módulo: úsalo dentro de DOMContentLoaded / window.onload.
import flatpickr from 'flatpickr';
import { Spanish } from 'flatpickr/dist/l10n/es.js';

flatpickr.localize(Spanish);

window.flatpickr = flatpickr;
