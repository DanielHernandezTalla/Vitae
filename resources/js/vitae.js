/*
    Vitae · interactividad compartida (Alpine). Se importa en app.js antes de Alpine.start().

    api(url, method, body)  fetch con CSRF y JSON; lanza un Error con el mensaje del servidor si falla.
    vitaeHoja(nombre)       hoja inferior (<x-bottom-sheet>): abrir, cerrar y deslizar hacia abajo para cerrar.
    window.abrirHoja(n)     abre la hoja con ese nombre desde cualquier script.
*/
import Alpine from 'alpinejs';
// Pantallas de cada módulo (Alpine.data), registradas antes de Alpine.start()
import { tareasApp } from './vitae/tareas';
import { rutinaApp, rutinaSemanaApp } from './vitae/rutina';
import { semanaApp, plantillaApp } from './vitae/semana';
import { diarioApp } from './vitae/diario';
import { hoyApp } from './vitae/hoy';
import { apartadosApp } from './vitae/apartados';
import { huellaAjustes } from './vitae/huella';
import { avisosAjustes } from './vitae/avisos';
import { capturaDinero, cuentaForm, simuladorCredito, organizarCuentas, dinero, avisoTrasRecargar, mostrarAvisoPendiente } from './vitae/finanzas';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export async function api(url, method = 'GET', body = null) {
    const respuesta = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body === null ? null : JSON.stringify(body),
        credentials: 'same-origin',
    });

    const datos = respuesta.status === 204 ? null : await respuesta.json().catch(() => null);

    if (!respuesta.ok) {
        // Laravel: 422 trae errors por campo; los demás, message
        const primerError = datos?.errors ? Object.values(datos.errors).flat()[0] : null;
        const error = new Error(primerError || datos?.message || 'No se pudo guardar. Revisa tu conexión e inténtalo de nuevo.');
        error.status = respuesta.status;
        error.datos = datos;
        throw error;
    }

    return datos;
}

window.api = api;

window.abrirHoja = (nombre) => window.dispatchEvent(new CustomEvent('hoja:abrir', { detail: nombre }));
window.cerrarHoja = (nombre) => window.dispatchEvent(new CustomEvent('hoja:cerrar', { detail: nombre }));

/*
    Aviso (toast): píldora ink arriba al centro. 2.5 s, o 5 s cuando trae una acción como "Deshacer".
    Alpine.store('aviso').mostrar('Pendiente borrado', { accion: 'Deshacer', alHacer: () => … })
    window.aviso(texto) para usarlo desde cualquier script.
*/
Alpine.store('aviso', {
    visible: false,
    texto: '',
    accion: null,
    alHacer: null,
    temporizador: null,

    mostrar(texto, { accion = null, alHacer = null, duracion = null } = {}) {
        clearTimeout(this.temporizador);
        this.texto = texto;
        this.accion = accion;
        this.alHacer = alHacer;
        this.visible = true;
        this.temporizador = setTimeout(() => this.cerrar(), duracion ?? (accion ? 5000 : 2500));
    },

    hacer() {
        const fn = this.alHacer;
        this.cerrar();
        fn?.();
    },

    cerrar() {
        clearTimeout(this.temporizador);
        this.visible = false;
        this.alHacer = null;
    },
});

window.aviso = (texto, opciones) => Alpine.store('aviso').mostrar(texto, opciones);

Alpine.data('vitaeHoja', (nombre) => ({
    nombre,
    abierta: false,
    arrastre: 0,
    inicioArrastre: null,
    vigilante: null,

    abrir() {
        this.abierta = true;
        // Android: Regresar cierra la hoja en vez de salir de la pantalla (CloseWatcher, sin tocar el historial)
        if ('CloseWatcher' in window && !this.vigilante) {
            this.vigilante = new window.CloseWatcher();
            this.vigilante.onclose = () => {
                this.vigilante = null;
                if (this.abierta) this.cerrar();
            };
        }
        document.documentElement.classList.add('overflow-hidden');
        // Primer campo con foco solo en escritorio (en celular abriría el teclado sobre la hoja)
        if (window.matchMedia('(min-width: 1024px)').matches) {
            this.$nextTick(() => this.$refs.panel?.querySelector('input, textarea, select')?.focus());
        }
    },

    cerrar() {
        this.abierta = false;
        this.arrastre = 0;
        this.vigilante?.destroy();
        this.vigilante = null;
        document.documentElement.classList.remove('overflow-hidden');
        this.$dispatch('hoja:cerrada', this.nombre);
    },

    empezarArrastre(evento) {
        this.inicioArrastre = evento.touches[0].clientY;
    },

    moverArrastre(evento) {
        if (this.inicioArrastre === null) return;
        this.arrastre = Math.max(0, evento.touches[0].clientY - this.inicioArrastre);
    },

    soltarArrastre() {
        if (this.arrastre > 90) {
            this.cerrar();
        } else {
            this.arrastre = 0;
        }
        this.inicioArrastre = null;
    },
}));

// Pantallas
Alpine.data('tareasApp', tareasApp);
Alpine.data('rutinaApp', rutinaApp);
Alpine.data('rutinaSemanaApp', rutinaSemanaApp);
Alpine.data('semanaApp', semanaApp);
Alpine.data('plantillaApp', plantillaApp);
Alpine.data('diarioApp', diarioApp);
Alpine.data('hoyApp', hoyApp);
Alpine.data('apartadosApp', apartadosApp);
Alpine.data('capturaDinero', capturaDinero);
Alpine.data('cuentaForm', cuentaForm);
Alpine.data('simuladorCredito', simuladorCredito);
Alpine.data('organizarCuentas', organizarCuentas);
Alpine.data('huellaAjustes', huellaAjustes);
Alpine.data('avisosAjustes', avisosAjustes);

// Dinero en centavos → "$1,250.50" desde cualquier plantilla; aviso que sobrevive a una recarga
window.dinero = dinero;
window.avisoTrasRecargar = avisoTrasRecargar;
document.addEventListener('alpine:initialized', () => mostrarAvisoPendiente(Alpine));
