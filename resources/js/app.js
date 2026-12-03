// En celular no se enfoca nada solo al cargar (no abrir el teclado en cada pantalla)
import './sin-autofocus-tactil';
import './bootstrap';
// Favoritos del usuario (Alpine.store('favoritos')): se registra antes de Alpine.start()
import './favoritos';
// Catálogos con AJAX (agregar, editar, eliminar, paginar y filtrar sin recargar): window.refrescarCatalogo
import './catalogo-ajax';
// Vitae: api() con CSRF y JSON, y Alpine.data compartidos (hoja inferior, …). Antes de Alpine.start()
import './vitae';

// Flowbite: solo desde aquí (sin CDN). Registra window.Modal, window.Dropdown, etc. y se
// inicializa en window 'load', después de los DOMContentLoaded de x-modal-ajax / x-modal-editar.
import 'flowbite';
import 'flowbite-datepicker';
// import 'flowbite/dist/datepicker.turbo.js';
import Datepicker from 'flowbite-datepicker/Datepicker';

// Alpine.js: antes venía del CDN. Este módulo se ejecuta al terminar de leer el HTML, así que los
// <script> de las vistas (Alpine.data / Alpine.store en 'alpine:init') ya están registrados.
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();
