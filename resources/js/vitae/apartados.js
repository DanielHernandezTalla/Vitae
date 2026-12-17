/*
    Apartados de una cuenta (Alpine.data('apartadosApp')). Los datos llegan de Modules/Finanzas/Services/Apartados::json.
    Las reglas (nunca más de lo disponible, nunca regresar más de lo que hay) se revisan aquí para avisar al escribir y en
    el servidor, que es quien decide. Como se trata de dinero, la lista cambia cuando el servidor responde.
*/
import { dinero } from './finanzas';

const aviso = (texto, opciones) => window.Alpine.store('aviso').mostrar(texto, opciones);
const aCentavos = (texto) => {
    const limpio = String(texto ?? '').replace(/[,$\s]/g, '');
    if (!limpio) return 0;
    if (!/^\d+(\.\d{1,2})?$/.test(limpio)) return null;
    const [ent, dec = ''] = limpio.split('.');
    return Number(ent) * 100 + Number(dec.padEnd(2, '0'));
};

export function apartadosApp(datos, rutas) {
    return {
        ap: datos,
        form: null,
        guardando: false,
        confirmando: false,
        dinero,

        get actual() {
            return this.form?.id ? this.ap.lista.find((a) => a.id === this.form.id) : null;
        },

        get centavos() {
            return aCentavos(this.form?.monto);
        },

        /** Tope del monto según lo que se hace: lo disponible para apartar, lo del apartado para regresar. */
        get tope() {
            if (!this.form || this.form.modo === 'editar') return null;
            return this.form.modo === 'regresar' ? (this.actual?.monto ?? 0) : Math.max(0, this.ap.disponible);
        },

        get excede() {
            return this.centavos === null || (this.tope !== null && this.centavos > this.tope);
        },

        get ayuda() {
            if (this.centavos === null) return 'Escribe un monto válido, por ejemplo 1250.50.';
            if (this.form.modo === 'regresar') return `En ${this.actual?.nombre}: ${dinero(this.tope)}`;
            if (this.excede) return `No alcanza: hay ${dinero(this.tope)} disponibles.`;
            return `Disponible: ${dinero(this.tope)}`;
        },

        get boton() {
            return { nuevo: 'Crear apartado', apartar: 'Apartar', regresar: 'Regresar al disponible', editar: 'Guardar' }[this.form?.modo];
        },

        nuevo() {
            this.confirmando = false;
            this.form = { modo: 'nuevo', id: null, nombre: '', icono: 'piggy-bank', monto: '' };
            window.abrirHoja('apartado');
        },

        abrir(a) {
            this.confirmando = false;
            this.form = { modo: 'apartar', id: a.id, nombre: a.nombre, icono: a.icono, monto: '' };
            window.abrirHoja('apartado');
        },

        async guardar() {
            if (this.guardando || this.excede) return;
            const f = this.form;
            if ((f.modo === 'nuevo' || f.modo === 'editar') && !f.nombre.trim()) return;
            if ((f.modo === 'apartar' || f.modo === 'regresar') && !this.centavos) return;
            this.guardando = true;
            try {
                const r = f.modo === 'nuevo'
                    ? await window.api(rutas.crear, 'POST', { name: f.nombre, icon: f.icono, amount: f.monto || '0' })
                    : f.modo === 'editar'
                        ? await window.api(`${rutas.base}/${f.id}`, 'PUT', { name: f.nombre, icon: f.icono })
                        : await window.api(`${rutas.base}/${f.id}/mover`, 'POST', { amount: f.monto, direction: f.modo });
                this.ap = r.apartados;
                window.cerrarHoja('apartado');
                aviso(r.mensaje);
            } catch (e) {
                aviso(e.message);
            } finally {
                this.guardando = false;
            }
        },

        async borrar() {
            if (!this.confirmando) {
                this.confirmando = true;
                return;
            }
            try {
                const r = await window.api(`${rutas.base}/${this.form.id}`, 'DELETE');
                this.ap = r.apartados;
                window.cerrarHoja('apartado');
                aviso(r.mensaje);
            } catch (e) {
                aviso(e.message);
            }
        },
    };
}
