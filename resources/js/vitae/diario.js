/*
    Diario (Alpine.data('diarioApp')). Autoguardado 1 segundo después de dejar de escribir, con indicador
    "Guardando… / Guardado". El ánimo se guarda al tocarlo (tocar el mismo lo quita). Si se borran el texto y el
    ánimo, el servidor borra la entrada. Antes de salir de la página se manda lo pendiente (keepalive).
*/
const aviso = (texto, opciones) => window.Alpine.store('aviso').mostrar(texto, opciones);

export function diarioApp(d) {
    return {
        fecha: d.fecha,
        hoy: d.hoy,
        url: d.url,
        mood: d.mood,
        body: d.body,
        animos: d.animos,
        tira: d.tira,
        estado: d.guardada ? 'guardado' : '',   // '' | 'pendiente' | 'guardando' | 'guardado' | 'error'
        temporizador: null,
        enviando: null,

        init() {
            window.addEventListener('beforeunload', (e) => {
                if (this.estado === 'pendiente' || this.estado === 'guardando' || this.estado === 'error') {
                    this.enviarAlSalir();
                    if (this.estado === 'error') e.preventDefault();
                }
            });
            // Los enlaces de la página (días, flechas) esperan a que se guarde lo pendiente
            this.$root.addEventListener('click', async (e) => {
                const a = e.target.closest('a[href]');
                if (!a || this.estado !== 'pendiente') return;
                e.preventDefault();
                await this.guardar();
                window.location.href = a.href;
            });
        },

        get textoEstado() {
            return { pendiente: 'Sin guardar…', guardando: 'Guardando…', guardado: 'Guardado', error: 'No se pudo guardar' }[this.estado] ?? '';
        },

        colorDe(mood) {
            return this.animos.find((a) => a.valor === mood)?.color ?? null;
        },

        nombreDe(mood) {
            return this.animos.find((a) => a.valor === mood)?.nombre ?? 'Sin ánimo';
        },

        escribir() {
            this.estado = 'pendiente';
            clearTimeout(this.temporizador);
            this.temporizador = setTimeout(() => this.guardar(), 1000);
        },

        async elegirAnimo(valor) {
            const antes = this.mood;
            this.mood = this.mood === valor ? null : valor;
            const ok = await this.guardar({ mood: this.mood });
            if (!ok) this.mood = antes;
        },

        /** Guarda el texto (y lo que se pase). Devuelve true si el servidor lo aceptó. */
        async guardar(extra = {}) {
            clearTimeout(this.temporizador);
            if (this.enviando) await this.enviando.catch(() => {});
            const datos = { body: this.body, ...extra };
            this.estado = 'guardando';
            this.enviando = window.api(this.url, 'PUT', datos);
            try {
                const r = await this.enviando;
                // Si se siguió escribiendo mientras se guardaba, queda pendiente otra vuelta
                this.estado = this.body !== datos.body ? 'pendiente' : 'guardado';
                this.actualizarTira(r.entrada);
                if (r.borrada) this.estado = '';
                return true;
            } catch (e) {
                this.estado = 'error';
                aviso(e.message);
                return false;
            } finally {
                this.enviando = null;
            }
        },

        enviarAlSalir() {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            fetch(this.url, {
                method: 'PUT',
                keepalive: true,
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ body: this.body }),
            });
        },

        actualizarTira(entrada) {
            const dia = this.tira.find((t) => t.fecha === this.fecha);
            if (dia) {
                dia.mood = entrada.mood;
                dia.escrita = !!entrada.body;
            }
        },
    };
}
