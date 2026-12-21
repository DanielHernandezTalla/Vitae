/*
    Pantalla de Tareas (Alpine.data('tareasApp')). Los datos llegan del servidor (TaskBoard) y aquí se agrupan con la
    misma regla: así cambiar una fecha, completar o borrar mueve la tarea sin recargar.
    Cada cambio es optimista: se ve al instante y, si el servidor falla, se revierte y sale un aviso.
*/
const GRUPOS = [
    ['atrasadas', 'Atrasadas'],
    ['hoy', 'Hoy'],
    ['manana', 'Mañana'],
    ['proximas', 'Próximas'],
    ['sin_fecha', 'Sin fecha'],
    ['completadas', 'Completadas'],
];

const vacia = () => ({ id: null, title: '', notes: '', due_date: null, priority: 0, repeat: '' });
const aviso = (texto, opciones) => window.Alpine.store('aviso').mostrar(texto, opciones);

export function tareasApp({ tareas, hoy, manana, base, abrirNueva = false }) {
    return {
        tareas,
        hoy,
        manana,
        base,
        plegadas: { completadas: true },
        rapido: '',
        nueva: vacia(),
        sel: null,          // copia de la tarea que se está editando
        guardando: false,
        desliz: { id: null, dx: 0, x0: 0, y0: 0, activo: false },
        arrastrando: null,

        init() {
            if (abrirNueva) this.$nextTick(() => this.abrirNueva());
        },

        // ---------- Grupos ----------
        grupoDe(t) {
            if (t.completed) return 'completadas';
            if (!t.due_date) return 'sin_fecha';
            if (t.due_date < this.hoy) return 'atrasadas';
            if (t.due_date === this.hoy) return 'hoy';
            if (t.due_date === this.manana) return 'manana';
            return 'proximas';
        },

        get grupos() {
            const orden = (a, b) => (b.priority - a.priority)
                || (a.due_date ?? '9999-12-31').localeCompare(b.due_date ?? '9999-12-31')
                || (a.position - b.position)
                || (a.id - b.id);
            const porCompletar = (a, b) => (b.completed_at ?? '').localeCompare(a.completed_at ?? '');
            return GRUPOS.map(([clave, nombre]) => {
                const lista = this.tareas.filter((t) => this.grupoDe(t) === clave);
                return { clave, nombre, tareas: lista.sort(clave === 'completadas' ? porCompletar : orden) };
            });
        },

        get pendientes() {
            return this.tareas.filter((t) => !t.completed).length;
        },

        // ---------- Formato ----------
        fecha(t) {
            if (!t.due_date) return '';
            if (t.due_date === this.hoy) return 'Hoy';
            if (t.due_date === this.manana) return 'Mañana';
            const texto = new Date(t.due_date + 'T12:00:00Z').toLocaleDateString('es-MX', { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' });
            return !t.completed && t.due_date < this.hoy ? 'Atrasada · ' + texto : texto;
        },

        // ---------- Servidor ----------
        reemplazar(tarea) {
            const i = this.tareas.findIndex((t) => t.id === tarea.id);
            if (i === -1) this.tareas.push(tarea);
            else this.tareas.splice(i, 1, tarea);
        },

        async crear(datos) {
            const { tarea } = await window.api(this.base, 'POST', datos);
            this.tareas.push(tarea);
            return tarea;
        },

        async agregarRapido() {
            const title = this.rapido.trim();
            if (!title) return;
            this.rapido = '';
            try {
                await this.crear({ title, priority: 0 });
                aviso('Pendiente agregado');
            } catch (e) {
                this.rapido = title;
                aviso(e.message);
            }
        },

        abrirNueva(fecha = null) {
            this.nueva = { ...vacia(), due_date: fecha };
            window.abrirHoja('nueva-tarea');
        },

        async guardarNueva() {
            if (!this.nueva.title.trim() || this.guardando) return;
            this.guardando = true;
            try {
                await this.crear({ ...this.nueva });
                window.cerrarHoja('nueva-tarea');
                aviso('Pendiente agregado');
                this.nueva = vacia();
            } catch (e) {
                aviso(e.message);
            } finally {
                this.guardando = false;
            }
        },

        async alternar(t) {
            const antes = { ...t };
            t.completed = !t.completed;
            t.completed_at = t.completed ? new Date().toISOString() : null;
            if (this.sel?.id === t.id) this.sel.completed = t.completed;
            try {
                const { tarea, siguiente, quitada, mensaje } = await window.api(`${this.base}/${t.id}/toggle`, 'PATCH');
                this.reemplazar(tarea);
                // Las que se repiten: al completar llega la siguiente; al reabrir se quita la que se había creado
                if (siguiente) this.reemplazar(siguiente);
                if (quitada) this.tareas = this.tareas.filter((x) => x.id !== quitada);
                if (siguiente) aviso(mensaje, { accion: 'Deshacer', alHacer: () => this.alternar(this.tareas.find((x) => x.id === tarea.id)) });
                else if (tarea.completed) aviso('¡Listo! Pendiente completado');
            } catch (e) {
                this.reemplazar(antes);
                aviso(e.message);
            }
        },

        async borrar(t) {
            const i = this.tareas.findIndex((x) => x.id === t.id);
            if (i === -1) return;
            const [quitada] = this.tareas.splice(i, 1);
            if (this.sel?.id === t.id) this.cerrarEdicion();
            try {
                await window.api(`${this.base}/${t.id}`, 'DELETE');
                aviso('Pendiente borrado', { accion: 'Deshacer', alHacer: () => this.deshacer(quitada) });
            } catch (e) {
                this.tareas.splice(i, 0, quitada);
                aviso(e.message);
            }
        },

        async deshacer(t) {
            try {
                const { tarea } = await window.api(`${this.base}/${t.id}/restore`, 'POST');
                this.reemplazar(tarea);
                aviso('Pendiente recuperado');
            } catch (e) {
                aviso(e.message);
            }
        },

        async borrarCompletadas() {
            const antes = [...this.tareas];
            this.tareas = this.tareas.filter((t) => !t.completed);
            try {
                const { borradas } = await window.api(`${this.base}/completadas`, 'DELETE');
                aviso(borradas === 1 ? '1 completada borrada' : `${borradas} completadas borradas`);
            } catch (e) {
                this.tareas = antes;
                aviso(e.message);
            }
        },

        // ---------- Edición: panel en escritorio, hoja en celular ----------
        seleccionar(t) {
            if (this.desliz.activo) return;
            this.sel = { ...t, notes: t.notes ?? '', repeat: t.repeat ?? '' };
            // El panel de detalle solo existe en computadora ancha (xl); antes, la hoja de edición
            if (!window.matchMedia('(min-width: 1280px)').matches) window.abrirHoja('editar-tarea');
        },

        cerrarEdicion() {
            this.sel = null;
            window.cerrarHoja('editar-tarea');
        },

        async guardarEdicion() {
            if (!this.sel || !this.sel.title.trim() || this.guardando) return;
            this.guardando = true;
            const { id, title, notes, due_date, priority, repeat } = this.sel;
            const antes = { ...this.tareas.find((t) => t.id === id) };
            this.reemplazar({ ...antes, title, notes, due_date, priority, repeat: repeat || null });
            try {
                const { tarea } = await window.api(`${this.base}/${id}`, 'PUT', { title, notes, due_date, priority, repeat });
                this.reemplazar(tarea);
                this.cerrarEdicion();
                aviso('Pendiente guardado');
            } catch (e) {
                this.reemplazar(antes);
                aviso(e.message);
            } finally {
                this.guardando = false;
            }
        },

        // Atajos de fecha en los formularios
        ponerFecha(obj, cual) {
            obj.due_date = cual === 'hoy' ? this.hoy : cual === 'manana' ? this.manana : null;
        },

        // ---------- Celular: deslizar a la derecha completa, a la izquierda borra ----------
        tocar(e, t) {
            this.desliz = { id: t.id, dx: 0, x0: e.touches[0].clientX, y0: e.touches[0].clientY, activo: false };
        },

        mover(e, t) {
            if (this.desliz.id !== t.id) return;
            const dx = e.touches[0].clientX - this.desliz.x0;
            const dy = e.touches[0].clientY - this.desliz.y0;
            if (!this.desliz.activo && Math.abs(dx) > 12 && Math.abs(dx) > Math.abs(dy)) this.desliz.activo = true;
            if (this.desliz.activo) this.desliz.dx = Math.max(-140, Math.min(140, dx));
        },

        soltar(t) {
            if (this.desliz.id !== t.id) return;
            const { dx, activo } = this.desliz;
            this.desliz.dx = 0;
            if (activo && dx > 90) this.alternar(t);
            if (activo && dx < -90) this.borrar(t);
            // El clic que sigue a un deslizamiento no abre la edición
            setTimeout(() => { this.desliz = { id: null, dx: 0, x0: 0, y0: 0, activo: false }; }, 60);
        },

        dx(t) {
            return this.desliz.id === t.id ? this.desliz.dx : 0;
        },

        // ---------- Escritorio: arrastrar para reordenar ----------
        empezarArrastre(e, t) {
            this.arrastrando = t.id;
            e.dataTransfer.effectAllowed = 'move';
        },

        async soltarSobre(destino, grupo) {
            const origen = this.tareas.find((t) => t.id === this.arrastrando);
            this.arrastrando = null;
            if (!origen || origen.id === destino.id) return;
            if (origen.priority !== destino.priority || origen.due_date !== destino.due_date || this.grupoDe(origen) !== grupo.clave) {
                aviso('Solo se reordenan pendientes con la misma fecha y prioridad');
                return;
            }
            // Los del mismo "empate" (misma fecha y prioridad), en el orden nuevo
            const pares = grupo.tareas.filter((t) => t.priority === origen.priority && t.due_date === origen.due_date && t.id !== origen.id);
            pares.splice(pares.findIndex((t) => t.id === destino.id), 0, origen);
            const desde = Math.min(...pares.map((t) => t.position));
            const antes = pares.map((t) => ({ id: t.id, position: t.position }));
            pares.forEach((t, i) => { t.position = desde + i; });
            try {
                await window.api(`${this.base}/reorder`, 'POST', { ids: pares.map((t) => t.id) });
            } catch (e) {
                antes.forEach(({ id, position }) => { this.tareas.find((t) => t.id === id).position = position; });
                aviso(e.message);
            }
        },

        // N = nuevo pendiente (si no se está escribiendo en un campo)
        atajo(e) {
            if (e.key.toLowerCase() !== 'n' || e.ctrlKey || e.metaKey || e.altKey) return;
            if (e.target?.closest?.('input, textarea, select, [contenteditable], [role=dialog]')) return;
            e.preventDefault();
            this.abrirNueva();
        },
    };
}
