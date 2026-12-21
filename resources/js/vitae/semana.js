/*
    Mi semana (Alpine.data('semanaApp')) y la semana tipo (Alpine.data('plantillaApp')).
    Los datos llegan del servidor (Modules/Semana/Services/WeekPlanner). Cambios optimistas con reversión y aviso.
    - Mi semana: marcar hecha u omitida (solo hoy o días pasados), cambiar una actividad solo esta semana,
      agregar o quitar actividades de esta semana. Nada de esto toca la plantilla.
    - Semana tipo: actividades (fila × día), filas, etiquetas y notas. Lo que cambia aquí llega a los días que vienen.
*/
const aviso = (texto, opciones) => window.Alpine.store('aviso').mostrar(texto, opciones);

/** "05:20" → "5:20"; con fin: "5:20 a 6:30" */
export function horario(inicio, fin) {
    const f = (h) => (h ? h.replace(/^0(\d)/, '$1') : '');
    if (inicio && fin) return `${f(inicio)} a ${f(fin)}`;
    if (inicio) return f(inicio);
    if (fin) return `Hasta ${f(fin)}`;
    return '';
}

// Alto de una hora en el mapa: 9 px en el celular, 22 px en computadora (mapa grande con el nombre en cada bloque)
const PX_HORA = 9;
const PX_HORA_ESCRITORIO = 22;
const consultaEscritorio = window.matchMedia('(min-width: 1024px)');
const minutos = (h) => (h ? Number(h.slice(0, 2)) * 60 + Number(h.slice(3, 5)) : 0);
/** 600 → "10 horas"; 70 → "1 h 10 min" */
function duracion(m) {
    if (m <= 0) return '';
    const h = Math.floor(m / 60);
    const r = m % 60;
    if (!h) return `${r} min`;
    if (!r) return h === 1 ? '1 hora' : `${h} horas`;
    return `${h} h ${r} min`;
}

const porHora = (a, b) => (a.start_time ?? '99:99').localeCompare(b.start_time ?? '99:99') || (a.position - b.position) || (a.id - b.id);

/** Lo común: etiquetas y su color al 12 % para los chips. */
function etiquetas(lista) {
    return {
        etiquetas: lista,
        etiqueta(id) {
            return this.etiquetas.find((t) => t.id === id) ?? null;
        },
        colorDe(id) {
            return this.etiqueta(id)?.color ?? '#8A94A6';
        },
        fondoDe(id) {
            const c = this.etiqueta(id)?.color;
            return c ? `${c}1F` : 'transparent'; // 12 %
        },
        horario,
    };
}

export function semanaApp(d) {
    return {
        ...etiquetas(d.etiquetas),
        filas: d.filas,
        entradas: d.entradas,
        dias: d.dias,
        hoy: d.hoy,
        dia: d.dia,
        avance: d.avance,
        hora: d.hora,
        rango: d.rango,
        escritorio: consultaEscritorio.matches,
        init() {
            consultaEscritorio.addEventListener('change', (e) => { this.escritorio = e.matches; });
        },
        tareas: d.tareas,
        animo: d.animo,
        base: d.base,
        form: null,
        guardando: false,
        confirmando: false,

        /** Color del ánimo del diario ese día (null si no hay o no tiene Diario). */
        colorAnimo(fecha) {
            return this.animo?.[fecha] ?? null;
        },

        get diaSel() {
            return this.dias.find((x) => x.fecha === this.dia) ?? this.dias[0];
        },

        entradasDe(filaId, fecha) {
            return this.entradas.filter((e) => e.row_id === filaId && e.date === fecha).sort(porHora);
        },

        /** Agenda del día (celular): por hora; las sin hora, en el orden de sus filas. */
        agenda(fecha) {
            const ordenFila = Object.fromEntries(this.filas.map((f, i) => [f.id, i]));
            return this.entradas.filter((e) => e.date === fecha).sort((a, b) =>
                (a.start_time ?? '99:99').localeCompare(b.start_time ?? '99:99')
                || ((ordenFila[a.row_id] ?? 99) - (ordenFila[b.row_id] ?? 99))
                || (a.position - b.position) || (a.id - b.id));
        },

        // ---------- Mapa de la semana ----------

        /** Rango de horas del mapa: de las 5 a las 23, o más si alguna actividad se sale. */
        get mapa() {
            const conHora = this.entradas.filter((e) => e.start_time);
            const desde = Math.min(5, ...conHora.map((e) => minutos(e.start_time) / 60).map(Math.floor));
            const hasta = Math.max(23, ...conHora.map((e) => minutos(e.end_time ?? e.start_time) / 60).map(Math.ceil));
            const px = this.escritorio ? PX_HORA_ESCRITORIO : PX_HORA;
            const y = (m) => Math.round((m / 60 - desde) * px);
            const ahora = minutos(this.hora);
            return {
                desde, px, y,
                alto: (hasta - desde) * px,
                eje: (this.escritorio ? [6, 8, 10, 12, 14, 16, 18, 20, 22] : [6, 12, 18]).filter((h) => h > desde && h < hasta).map((h) => ({ hora: h, y: (h - desde) * px })),
                ahora: ahora / 60 >= desde && ahora / 60 <= hasta ? y(ahora) : null,
            };
        },

        bloquesDe(fecha) {
            const { y, px } = this.mapa;
            return this.entradas.filter((e) => e.date === fecha && e.start_time && e.status !== 'skipped').map((e) => {
                const ini = minutos(e.start_time);
                const fin = e.end_time ? minutos(e.end_time) : ini + 30;
                return { id: e.id, titulo: e.title, y: y(ini), alto: Math.max(6, Math.round((fin - ini) / 60 * px) - 1), color: this.colorDe(e.tag_id), luz: e.status === 'done' || fecha < this.hoy ? 0.4 : 1 };
            });
        },

        /** Horas planeadas por etiqueta en la semana (sin las omitidas). */
        get horasPorEtiqueta() {
            const suma = {};
            this.entradas.filter((e) => e.start_time && e.end_time && e.tag_id && e.status !== 'skipped')
                .forEach((e) => { suma[e.tag_id] = (suma[e.tag_id] ?? 0) + Math.max(0, minutos(e.end_time) - minutos(e.start_time)); });
            return this.etiquetas.filter((t) => suma[t.id]).map((t) => ({
                id: t.id, name: t.name, color: t.color,
                horas: suma[t.id] >= 60 ? `${Math.round(suma[t.id] / 60)} h` : `${suma[t.id]} min`,
            }));
        },

        /** La siguiente actividad de hoy que no está hecha (la etiqueta "Sigue"). */
        get sigue() {
            if (this.dia !== this.hoy) return null;
            return this.agenda(this.hoy).find((e) => e.status === 'planned' && e.start_time && (e.end_time ?? e.start_time) > this.hora)?.id ?? null;
        },

        altoAgenda(e) {
            if (!e.start_time || !e.end_time) return 60;
            return Math.min(100, Math.max(60, 44 + (minutos(e.end_time) - minutos(e.start_time)) / 60 * 7));
        },

        veloDe(id) {
            const c = this.etiqueta(id)?.color;
            return c ? `${c}${document.documentElement.classList.contains('dark') ? '33' : '1C'}` : 'transparent';
        },

        subAgenda(e) {
            const partes = [];
            if (e.start_time && e.end_time) partes.push(duracion(minutos(e.end_time) - minutos(e.start_time)));
            const t = this.etiqueta(e.tag_id)?.name;
            if (t && t !== e.title) partes.push(t);
            if (e.status === 'skipped') partes.push('Omitida');
            return partes.join(' · ') || this.fila(e.row_id);
        },

        hora12: (h) => (h ? h.replace(/^0(\d)/, '$1') : ''),

        fila(id) {
            return this.filas.find((f) => f.id === id)?.name ?? '';
        },

        tareasDe(fecha) {
            return (this.tareas ?? []).filter((t) => t.due_date === fecha);
        },

        avanceDe(fecha) {
            return this.avance ? this.avance[fecha] : null;
        },

        esFuturo(fecha) {
            return fecha > this.hoy;
        },

        // ---------- Marcar hecha / omitida ----------
        async marcar(e, estado) {
            if (this.esFuturo(e.date)) {
                aviso('Ese día todavía no llega');
                return;
            }
            const antes = e.status;
            e.status = e.status === estado ? 'planned' : estado;
            if (this.form?.id === e.id) this.form.status = e.status;
            try {
                const { entrada } = await window.api(`${this.base}/entradas/${e.id}`, 'PATCH', { status: e.status });
                this.reemplazar(entrada);
            } catch (err) {
                e.status = antes;
                aviso(err.message);
            }
        },

        reemplazar(entrada) {
            const i = this.entradas.findIndex((x) => x.id === entrada.id);
            if (i === -1) this.entradas.push(entrada);
            else this.entradas.splice(i, 1, entrada);
        },

        // ---------- Editar solo esta semana ----------
        nueva(fecha = null, filaId = null) {
            this.confirmando = false;
            this.form = {
                id: null, title: '', start_time: '', end_time: '', status: 'planned',
                schedule_tag_id: null, schedule_row_id: filaId ?? this.filas[0]?.id ?? null, date: fecha ?? this.dia,
            };
            window.abrirHoja('actividad');
        },

        editar(e) {
            this.confirmando = false;
            this.form = {
                id: e.id, title: e.title, start_time: e.start_time ?? '', end_time: e.end_time ?? '', status: e.status,
                schedule_tag_id: e.tag_id, schedule_row_id: e.row_id, date: e.date, is_customized: e.is_customized,
            };
            window.abrirHoja('actividad');
        },

        async guardar() {
            if (!this.form?.title.trim() || !this.form.schedule_row_id || this.guardando) return;
            this.guardando = true;
            const { id, title, start_time, end_time, schedule_tag_id, schedule_row_id, date } = this.form;
            const datos = { title, start_time, end_time, schedule_tag_id, schedule_row_id, date };
            try {
                const { entrada } = await window.api(id ? `${this.base}/entradas/${id}` : `${this.base}/entradas`, id ? 'PATCH' : 'POST', datos);
                this.reemplazar(entrada);
                window.cerrarHoja('actividad');
                aviso(id ? 'Cambiada solo esta semana' : 'Agregada a esta semana');
            } catch (err) {
                aviso(err.message);
            } finally {
                this.guardando = false;
            }
        },

        async quitar() {
            if (!this.confirmando) {
                this.confirmando = true;
                return;
            }
            const id = this.form.id;
            const i = this.entradas.findIndex((x) => x.id === id);
            const [quitada] = this.entradas.splice(i, 1);
            window.cerrarHoja('actividad');
            try {
                await window.api(`${this.base}/entradas/${id}`, 'DELETE');
                aviso('Quitada de esta semana');
            } catch (err) {
                this.entradas.splice(i, 0, quitada);
                aviso(err.message);
            }
        },
    };
}

export function plantillaApp(d) {
    return {
        ...etiquetas(d.etiquetas),
        filas: d.filas,
        items: d.items,
        notas: d.notas,
        dias: d.dias,
        diaMovil: d.isoHoy,
        base: d.base,
        form: null,
        guardando: false,
        confirmando: null,      // clave de lo que espera el segundo toque para borrar
        arrastrando: null,
        nuevaFila: '',
        colores: ['#E5A93B', '#8A94A6', '#2FA37C', '#E0566B', '#2E9BD6', '#8B6FD6', '#7C8CE0', '#E08A4F', '#1E2A44'],

        itemsDe(filaId, dia) {
            return this.items.filter((i) => i.row_id === filaId && i.day === dia).sort(porHora);
        },

        // ---------- Actividades ----------
        nuevoItem(filaId, dia) {
            this.confirmando = null;
            this.form = { id: null, title: '', start_time: '', end_time: '', schedule_tag_id: null, schedule_row_id: filaId, day_of_week: dia };
            window.abrirHoja('actividad-tipo');
        },

        editarItem(i) {
            this.confirmando = null;
            this.form = {
                id: i.id, title: i.title, start_time: i.start_time ?? '', end_time: i.end_time ?? '',
                schedule_tag_id: i.tag_id, schedule_row_id: i.row_id, day_of_week: i.day,
            };
            window.abrirHoja('actividad-tipo');
        },

        reemplazarItem(item) {
            const k = this.items.findIndex((x) => x.id === item.id);
            if (k === -1) this.items.push(item);
            else this.items.splice(k, 1, item);
        },

        async guardarItem() {
            if (!this.form?.title.trim() || this.guardando) return;
            this.guardando = true;
            const { id, ...datos } = this.form;
            try {
                const { item } = await window.api(id ? `${this.base}/plantilla/actividades/${id}` : `${this.base}/plantilla/actividades`, id ? 'PUT' : 'POST', datos);
                this.reemplazarItem(item);
                window.cerrarHoja('actividad-tipo');
                aviso(id ? 'Actividad guardada' : 'Actividad agregada');
            } catch (e) {
                aviso(e.message);
            } finally {
                this.guardando = false;
            }
        },

        async borrarItem() {
            if (this.confirmando !== 'item') {
                this.confirmando = 'item';
                return;
            }
            const id = this.form.id;
            const k = this.items.findIndex((x) => x.id === id);
            const [quitado] = this.items.splice(k, 1);
            window.cerrarHoja('actividad-tipo');
            try {
                await window.api(`${this.base}/plantilla/actividades/${id}`, 'DELETE');
                aviso('Actividad quitada de tu semana tipo');
            } catch (e) {
                this.items.splice(k, 0, quitado);
                aviso(e.message);
            }
        },

        // Arrastrar una actividad a otra celda (escritorio)
        empezarArrastre(ev, i) {
            this.arrastrando = i.id;
            ev.dataTransfer.effectAllowed = 'move';
        },

        async soltarEn(filaId, dia) {
            const item = this.items.find((x) => x.id === this.arrastrando);
            this.arrastrando = null;
            if (!item || (item.row_id === filaId && item.day === dia)) return;
            const antes = { row_id: item.row_id, day: item.day };
            item.row_id = filaId;
            item.day = dia;
            try {
                const r = await window.api(`${this.base}/plantilla/actividades/${item.id}`, 'PUT', { schedule_row_id: filaId, day_of_week: dia });
                this.reemplazarItem(r.item);
            } catch (e) {
                Object.assign(item, antes);
                aviso(e.message);
            }
        },

        // ---------- Filas ----------
        async agregarFila() {
            const name = this.nuevaFila.trim();
            if (!name) return;
            this.nuevaFila = '';
            try {
                const { fila } = await window.api(`${this.base}/filas`, 'POST', { name });
                this.filas.push(fila);
            } catch (e) {
                this.nuevaFila = name;
                aviso(e.message);
            }
        },

        async renombrarFila(f, nombre) {
            nombre = nombre.trim();
            if (!nombre || nombre === f.name) return;
            const antes = f.name;
            f.name = nombre;
            try {
                await window.api(`${this.base}/filas/${f.id}`, 'PUT', { name: nombre });
            } catch (e) {
                f.name = antes;
                aviso(e.message);
            }
        },

        async moverFila(f, dir) {
            const i = this.filas.indexOf(f);
            const j = i + dir;
            if (j < 0 || j >= this.filas.length) return;
            const antes = [...this.filas];
            [this.filas[i], this.filas[j]] = [this.filas[j], this.filas[i]];
            try {
                await window.api(`${this.base}/filas/reorder`, 'POST', { ids: this.filas.map((x) => x.id) });
            } catch (e) {
                this.filas = antes;
                aviso(e.message);
            }
        },

        async borrarFila(f) {
            if (this.confirmando !== `fila-${f.id}`) {
                this.confirmando = `fila-${f.id}`;
                return;
            }
            this.confirmando = null;
            const antes = { filas: [...this.filas], items: [...this.items] };
            this.filas = this.filas.filter((x) => x.id !== f.id);
            this.items = this.items.filter((x) => x.row_id !== f.id);
            try {
                await window.api(`${this.base}/filas/${f.id}`, 'DELETE');
                aviso(`Fila "${f.name}" borrada`);
            } catch (e) {
                Object.assign(this, antes);
                aviso(e.message);
            }
        },

        // ---------- Etiquetas ----------
        async agregarEtiqueta() {
            try {
                const { etiqueta } = await window.api(`${this.base}/etiquetas`, 'POST', { name: 'Nueva etiqueta', color: this.colores[this.etiquetas.length % this.colores.length] });
                this.etiquetas.push(etiqueta);
                this.$nextTick(() => document.getElementById(`etiqueta-${etiqueta.id}`)?.select());
            } catch (e) {
                aviso(e.message);
            }
        },

        async guardarEtiqueta(t) {
            if (!t.name.trim()) return;
            try {
                const { etiqueta } = await window.api(`${this.base}/etiquetas/${t.id}`, 'PUT', { name: t.name, color: t.color });
                Object.assign(t, etiqueta);
            } catch (e) {
                aviso(e.message);
            }
        },

        async borrarEtiqueta(t) {
            if (this.confirmando !== `etiqueta-${t.id}`) {
                this.confirmando = `etiqueta-${t.id}`;
                return;
            }
            this.confirmando = null;
            const antes = [...this.etiquetas];
            this.etiquetas = this.etiquetas.filter((x) => x.id !== t.id);
            this.items.forEach((i) => { if (i.tag_id === t.id) i.tag_id = null; });
            try {
                await window.api(`${this.base}/etiquetas/${t.id}`, 'DELETE');
                aviso('Etiqueta borrada');
            } catch (e) {
                this.etiquetas = antes;
                aviso(e.message);
            }
        },

        // ---------- Notas ----------
        agregarNota() {
            this.notas.push({ id: null, title: '', body: '', editando: true });
        },

        async guardarNota(n) {
            if (!n.title.trim() || !n.body.trim()) {
                aviso('La nota necesita título y al menos un punto');
                return;
            }
            try {
                const { nota } = await window.api(n.id ? `${this.base}/notas/${n.id}` : `${this.base}/notas`, n.id ? 'PUT' : 'POST', { title: n.title, body: n.body });
                Object.assign(n, nota, { editando: false });
                aviso('Nota guardada');
            } catch (e) {
                aviso(e.message);
            }
        },

        async borrarNota(n) {
            if (!n.id) {
                this.notas = this.notas.filter((x) => x !== n);
                return;
            }
            if (this.confirmando !== `nota-${n.id}`) {
                this.confirmando = `nota-${n.id}`;
                return;
            }
            this.confirmando = null;
            const antes = [...this.notas];
            this.notas = this.notas.filter((x) => x !== n);
            try {
                await window.api(`${this.base}/notas/${n.id}`, 'DELETE');
                aviso('Nota borrada');
            } catch (e) {
                this.notas = antes;
                aviso(e.message);
            }
        },

        lineas(texto) {
            return (texto ?? '').split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
        },
    };
}
