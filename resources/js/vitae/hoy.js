/*
    Pantalla Hoy (Alpine.data('hoyApp')). Los datos llegan del servidor (Modules\Vitae\Services\Hoy) y cada bloque
    cambia sin recargar: ánimo, pasos de la rutina, pendientes (completar y agregar). Cada cambio es optimista: se ve
    al instante y, si el servidor falla, se revierte con un aviso.
    Al volver a la app (pestaña visible otra vez) después de 5 minutos, o si cambió el día, se piden los datos de
    nuevo a GET / con JSON: la PWA abierta desde ayer amanece con el día correcto.
*/
const aviso = (texto, opciones) => window.Alpine.store('aviso').mostrar(texto, opciones);
const REFRESCAR_CADA = 5 * 60 * 1000;

export function hoyApp({ datos, rutas }) {
    return {
        ...datos,
        rutas,
        nuevaTarea: '',
        agregando: false,
        animoAbierto: false,
        cargadoEn: Date.now(),
        // Computadora (lg+): Pendientes muestra la lista completa en vez de los primeros 3
        escritorio: window.matchMedia('(min-width: 1024px)').matches,

        init() {
            window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => { this.escritorio = e.matches; });
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible' && Date.now() - this.cargadoEn > REFRESCAR_CADA) this.refrescar();
            });
        },

        async refrescar() {
            try {
                const nuevos = await window.api(this.rutas.hoy);
                this.cargadoEn = Date.now();
                // Si cambió el día, el encabezado (saludo, fecha y fondo) es del servidor: mejor recargar
                if (nuevos.fecha !== this.fecha || nuevos.momento !== this.momento) {
                    window.location.reload();
                    return;
                }
                Object.assign(this, nuevos);
            } catch {
                // Sin conexión: se queda lo que hay
            }
        },

        // ---------- Ánimo ----------
        get mood() {
            return this.animo?.mood ?? null;
        },

        async elegirAnimo(valor) {
            const antes = this.animo.mood;
            this.animo.mood = antes === valor ? null : valor;
            try {
                await window.api(this.rutas.diario, 'PUT', { mood: this.animo.mood });
            } catch (e) {
                this.animo.mood = antes;
                aviso(e.message);
            }
        },

        // ---------- Rutina del momento ----------
        get hechos() {
            return this.rutina ? this.rutina.pasos.filter((p) => p.hecho).length : 0;
        },

        get avanceBloque() {
            const total = this.rutina?.pasos.length ?? 0;
            return total ? Math.round(this.hechos * 100 / total) : 0;
        },

        async alternarPaso(paso) {
            paso.hecho = !paso.hecho;
            try {
                const r = await window.api(this.rutas.paso.replace('__ID__', paso.id), 'POST', { date: this.fecha });
                paso.hecho = r.hecho;
            } catch (e) {
                paso.hecho = !paso.hecho;
                aviso(e.message);
            }
        },

        // Celular, "Ahora toca": los primeros pasos sin hacer (el recién marcado se ve un momento con su palomita)
        get pasosAhora() {
            return this.rutina ? this.rutina.pasos.filter((p) => !p.hecho || p.recien).slice(0, 3) : [];
        },

        async marcarAhora(paso) {
            if (paso.hecho) return;
            paso.recien = true;
            setTimeout(() => { paso.recien = false; }, 450);
            await this.alternarPaso(paso);
            if (paso.hecho) aviso('Paso hecho', { accion: 'Deshacer', alHacer: () => this.alternarPaso(paso) });
        },

        // ---------- Pendientes ----------
        async completar(tarea) {
            const lista = this.tareas.lista;
            const i = lista.indexOf(tarea);
            tarea.completed = true;
            // Se ve la palomita un momento y luego se va
            setTimeout(() => {
                if (tarea.completed && lista.includes(tarea)) {
                    lista.splice(lista.indexOf(tarea), 1);
                    this.tareas.total--;
                    this.tareas.pendientes--;
                }
            }, 450);
            try {
                const r = await window.api(this.rutas.tarea.replace('__ID__', tarea.id), 'PATCH');
                aviso(r.siguiente ? r.mensaje : 'Pendiente completado', { accion: 'Deshacer', alHacer: () => this.reabrir(tarea, i) });
            } catch (e) {
                tarea.completed = false;
                if (!lista.includes(tarea)) {
                    lista.splice(i, 0, tarea);
                    this.tareas.total++;
                    this.tareas.pendientes++;
                }
                aviso(e.message);
            }
        },

        async reabrir(tarea, i) {
            try {
                const r = await window.api(this.rutas.tarea.replace('__ID__', tarea.id), 'PATCH');
                this.tareas.lista.splice(Math.min(i, this.tareas.lista.length), 0, { ...r.tarea });
                this.tareas.total++;
                this.tareas.pendientes++;
            } catch (e) {
                aviso(e.message);
            }
        },

        async agregarTarea() {
            const titulo = this.nuevaTarea.trim();
            if (!titulo || this.agregando) return;
            this.agregando = true;
            try {
                const r = await window.api(this.rutas.tareas, 'POST', { title: titulo, due_date: this.fecha });
                this.nuevaTarea = '';
                // Los de hoy van después de los atrasados
                const despuesDe = this.tareas.lista.filter((t) => t.grupo === 'atrasadas' || t.grupo === 'hoy').length;
                this.tareas.lista.splice(despuesDe, 0, r.tarea);
                this.tareas.total++;
                this.tareas.pendientes++;
            } catch (e) {
                aviso(e.message);
            } finally {
                this.agregando = false;
            }
        },

        // ---------- Formatos ----------
        dinero(centavos) {
            return window.dinero(centavos);
        },

        diasPago(dias) {
            return dias === 0 ? 'hoy' : (dias === 1 ? 'mañana' : `en ${dias} días`);
        },
    };
}
