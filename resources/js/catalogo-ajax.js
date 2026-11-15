// Catálogos con AJAX: agregar, editar, eliminar, paginar y filtrar sin recargar la pantalla.
//
// Las partes que se refrescan son "regiones": elementos con data-catalogo-region y un id estable
// (x-catalogo.filtros, x-catalogo.listado y x-catalogo.modales ya lo traen). Para refrescar se vuelve a pedir la
// misma URL (con sus filtros y página), se lee el HTML y se cambia solo el contenido de cada región por el nuevo.
// Así el servidor no necesita vistas parciales: la vista del catálogo es la misma de siempre.
//
// Quién lo usa:
// - x-modal-ajax: al guardar con éxito llama a refrescarCatalogo() (en lugar de recargar la página).
// - x-tablas.delete-row (modal global de eliminar): envía el DELETE por fetch y refresca.
// - Paginado (x-tablas.paginate, data-paginacion), filtros (x-catalogo.filtros) y "Limpiar" (data-catalogo-enlace).
// - Botones de las filas: data-abrir-modal="idDelModal" (no data-modal-toggle: Flowbite no conecta los botones nuevos).
// En pantallas sin regiones nada de esto actúa y todo funciona como antes. Receta: docs/CATALOGOS-AJAX.md.

const regiones = () => Array.from(document.querySelectorAll('[data-catalogo-region][id]'));

window.hayCatalogoAjax = () => regiones().length > 0;

let peticionActual = null;

/**
 * Vuelve a pedir la pantalla y reemplaza sus regiones.
 * @param {string} url            URL a cargar (por defecto la actual, con sus filtros y página)
 * @param {object} opciones       historial: true para agregar la URL al historial (paginar, filtrar)
 * @returns {Promise<boolean>}    true si se refrescó
 */
window.refrescarCatalogo = async function (url = window.location.href, { historial = false } = {}) {
    if (!window.hayCatalogoAjax()) return false;

    peticionActual?.abort();
    const controlador = new AbortController();
    peticionActual = controlador;
    regiones().forEach((r) => r.setAttribute('aria-busy', 'true'));

    try {
        const respuesta = await fetch(url, {
            headers: { Accept: 'text/html' },
            credentials: 'same-origin',
            signal: controlador.signal,
        });
        // Sesión vencida u otra pantalla: se navega normal
        if (!respuesta.ok || respuesta.redirected) throw new Error(`HTTP ${respuesta.status}`);

        const doc = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
        regiones().forEach((region) => {
            const nueva = doc.getElementById(region.id);
            if (nueva) region.replaceWith(document.importNode(nueva, true));
        });

        regiones().forEach((region) => window.inicializarModalesAjax?.(region));
        if (historial) window.history.pushState({ catalogo: true }, '', url);
        document.dispatchEvent(new CustomEvent('catalogo:actualizado', { detail: { url } }));
        return true;
    } catch (error) {
        if (error.name === 'AbortError') return false;
        console.error('No se pudo refrescar el catálogo:', error);
        window.location.href = url;
        return false;
    } finally {
        if (peticionActual === controlador) {
            peticionActual = null;
            regiones().forEach((r) => r.removeAttribute('aria-busy'));
        }
    }
};

// Abrir un modal desde una fila (también las que llegan al refrescar)
document.addEventListener('click', (e) => {
    const boton = e.target.closest('[data-abrir-modal]');
    if (!boton) return;
    e.preventDefault();
    const id = boton.dataset.abrirModal;
    if (window.modalesAjaxInstancias?.[id]) {
        window.modalesAjaxInstancias[id].show();
    } else {
        window.FlowbiteInstances?.getInstance('Modal', id)?.show();
    }
});

// Paginado y enlaces del catálogo (p. ej. "Limpiar" filtros): sin recargar, con historial
document.addEventListener('click', (e) => {
    const enlace = e.target.closest('[data-paginacion] a[href], a[data-catalogo-enlace][href]');
    if (!enlace || !window.hayCatalogoAjax()) return;
    if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || enlace.target === '_blank') return;
    e.preventDefault();
    window.refrescarCatalogo(enlace.href, { historial: true });
});

// Filtros (formulario GET de x-catalogo.filtros): misma URL que el envío normal, sin recargar
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form.matches?.('form[data-catalogo-filtros]') || !window.hayCatalogoAjax()) return;
    e.preventDefault();
    const url = new URL(form.getAttribute('action') || window.location.href, window.location.href);
    url.search = new URLSearchParams(new FormData(form)).toString();
    window.refrescarCatalogo(url.toString(), { historial: true });
});

// Atrás / adelante del navegador después de paginar o filtrar
if (window.history.state === null) window.history.replaceState({ catalogo: true }, '');
window.addEventListener('popstate', (e) => {
    if (e.state?.catalogo && window.hayCatalogoAjax()) window.refrescarCatalogo(window.location.href);
});
