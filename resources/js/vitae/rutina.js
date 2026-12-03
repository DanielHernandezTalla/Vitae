/*
    Rutina (Alpine.data('rutinaApp') y Alpine.data('rutinaSemanaApp')). Los datos llegan del servidor
    (Modules/Rutina/Services/RoutineBoard) y aquí se aplican las mismas reglas:
    - un paso diario está hecho si tiene marca ese día; uno semanal, si tiene marca en esa semana (lunes a domingo);
    - un paso con días (gym de martes a domingo) no aparece los días que no aplica;
    - el avance del día cuenta solo los pasos diarios.
    Marcar es optimista: se ve al instante y, si el servidor falla, se revierte con aviso.
*/
const aviso = (texto, opciones) => window.Alpine.store('aviso').mostrar(texto, opciones);
const DIARIOS = ['morning', 'day', 'night'];
const DIAS = [
    [1, 'L', 'Lunes'], [2, 'M', 'Martes'], [3, 'M', 'Miércoles'], [4, 'J', 'Jueves'],
    [5, 'V', 'Viernes'], [6, 'S', 'Sábado'], [7, 'D', 'Domingo'],
];

const aplica = (p, iso) => p.block === 'weekly' || !p.days_of_week || p.days_of_week.includes(iso);
const enSemana = (fechas, lunes, domingo) => (fechas ?? []).some((f) => f >= lunes && f <= domingo);
const porPosicion = (a, b) => (a.position - b.position) || (a.id - b.id);

/** Lo común de las dos pantallas: marcar un paso un día. */
function marcador(base) {
    return {
        async marcarDia(p, fecha, lunes, domingo) {
            const antes = [...(this.marcas[p.id] ?? [])];
            // Optimista: el semanal se desmarca de toda la semana o se marca ese día
            if (p.block === 'weekly' && enSemana(antes, lunes, domingo)) {
                this.marcas[p.id] = antes.filter((f) => f < lunes || f > domingo);
            } else if (p.block !== 'weekly' && antes.includes(fecha)) {
                this.marcas[p.id] = antes.filter((f) => f !== fecha);
            } else {
                this.marcas[p.id] = [...antes, fecha];
            }
            try {
                const r = await window.api(`${base}/pasos/${p.id}/toggle`, 'POST', { date: fecha });
                this.marcas[p.id] = r.marcas;
                if (this.rachas) this.rachas[p.id] = r.racha;
                return r.hecho;
            } catch (e) {
                this.marcas[p.id] = antes;
                aviso(e.message);
                return null;
            }
        },
    };
}

export function rutinaApp(d) {
    return {
        ...marcador(d.base),
        pasos: d.pasos,
        marcas: d.marcas,
        rachas: d.rachas,
        bloques: d.bloques,
        hoy: d.hoy,
        isoHoy: d.isoHoy,
        lunes: d.lunes,
        domingo: d.domingo,
        momento: d.momento,
        base: d.base,
        frase: d.frase ?? '',
        fraseEdit: null,
        abiertos: { [d.momento]: true },
        escritorio: false,
        editando: false,
        form: null,
        guardando: false,
        dias: DIAS,

        init() {
            const mq = window.matchMedia('(min-width: 1024px)');
            this.escritorio = mq.matches;
            mq.addEventListener('change', (e) => { this.escritorio = e.matches; });
            if (d.abrirNuevo) this.$nextTick(() => this.nuevo());
        },

        // ---------- Lectura ----------
        aplicaHoy(p) {
            return aplica(p, this.isoHoy);
        },

        hecho(p) {
            return p.block === 'weekly'
                ? enSemana(this.marcas[p.id], this.lunes, this.domingo)
                : (this.marcas[p.id] ?? []).includes(this.hoy);
        },

        /** Pasos del bloque: los de hoy, o todos al editar. */
        pasosDe(bloque) {
            return this.pasos.filter((p) => p.block === bloque && (this.editando || this.aplicaHoy(p))).sort(porPosicion);
        },

        avance(bloque) {
            const lista = this.pasos.filter((p) => p.block === bloque && this.aplicaHoy(p));
            return { hechos: lista.filter((p) => this.hecho(p)).length, total: lista.length };
        },

        get avanceDia() {
            const lista = this.pasos.filter((p) => DIARIOS.includes(p.block) && this.aplicaHoy(p));
            if (!lista.length) return null;
            return Math.round(lista.filter((p) => this.hecho(p)).length * 100 / lista.length);
        },

        abierto(bloque) {
            return this.escritorio || !!this.abiertos[bloque];
        },

        plegar(bloque) {
            this.abiertos[bloque] = !this.abiertos[bloque];
        },

        racha(p) {
            const r = this.rachas[p.id];
            if (!r || !r.actual) return '';
            return p.block === 'weekly' ? `${r.actual} sem.` : `${r.actual} ${r.actual === 1 ? 'día' : 'días'}`;
        },

        diasTexto(p) {
            if (p.block === 'weekly') return 'Una vez por semana';
            if (!p.days_of_week) return 'Todos los días';
            return p.days_of_week.map((n) => DIAS[n - 1][2].slice(0, 3).toLowerCase()).join(', ');
        },

        // ---------- Marcar ----------
        async alternar(p) {
            if (this.editando) return this.editar(p);
            const nombreBloque = this.bloques.find((b) => b.clave === p.block)?.nombre;
            const hecho = await this.marcarDia(p, this.hoy, this.lunes, this.domingo);
            if (hecho) {
                const a = this.avance(p.block);
                if (a.total && a.hechos === a.total) aviso(`¡${nombreBloque} completo!`);
            }
        },

        // ---------- Editar pasos ----------
        nuevo(bloque = null) {
            this.form = { id: null, name: '', block: bloque ?? this.momento, dias: [1, 2, 3, 4, 5, 6, 7], note: '' };
            window.abrirHoja('paso');
        },

        editar(p) {
            this.form = { id: p.id, name: p.name, block: p.block, dias: p.days_of_week ? [...p.days_of_week] : [1, 2, 3, 4, 5, 6, 7], note: p.note ?? '' };
            window.abrirHoja('paso');
        },

        alternarDia(n) {
            const i = this.form.dias.indexOf(n);
            if (i === -1) this.form.dias.push(n);
            else if (this.form.dias.length > 1) this.form.dias.splice(i, 1);
        },

        async guardarPaso() {
            if (!this.form?.name.trim() || this.guardando) return;
            this.guardando = true;
            const { id, name, block, dias, note } = this.form;
            const datos = { name, block, days_of_week: block === 'weekly' ? [] : dias, note };
            try {
                const { paso, racha } = await window.api(id ? `${this.base}/pasos/${id}` : `${this.base}/pasos`, id ? 'PUT' : 'POST', datos);
                const i = this.pasos.findIndex((p) => p.id === paso.id);
                if (i === -1) this.pasos.push(paso);
                else this.pasos.splice(i, 1, paso);
                this.rachas[paso.id] = racha;
                this.abiertos[paso.block] = true;
                window.cerrarHoja('paso');
                aviso(id ? 'Paso guardado' : 'Paso agregado');
            } catch (e) {
                aviso(e.message);
            } finally {
                this.guardando = false;
            }
        },

        async archivar() {
            const id = this.form?.id;
            if (!id) return;
            const i = this.pasos.findIndex((p) => p.id === id);
            const [quitado] = this.pasos.splice(i, 1);
            window.cerrarHoja('paso');
            try {
                await window.api(`${this.base}/pasos/${id}/archive`, 'PATCH');
                aviso('Paso archivado', {
                    accion: 'Deshacer',
                    alHacer: async () => {
                        try {
                            await window.api(`${this.base}/pasos/${id}/archive`, 'PATCH');
                            this.pasos.push(quitado);
                        } catch (e) { aviso(e.message); }
                    },
                });
            } catch (e) {
                this.pasos.splice(i, 0, quitado);
                aviso(e.message);
            }
        },

        /** Subir o bajar un paso dentro de su bloque. */
        async mover(p, dir) {
            const lista = this.pasos.filter((x) => x.block === p.block).sort(porPosicion);
            const i = lista.findIndex((x) => x.id === p.id);
            const j = i + dir;
            if (j < 0 || j >= lista.length) return;
            [lista[i], lista[j]] = [lista[j], lista[i]];
            const antes = lista.map((x) => ({ x, position: x.position }));
            lista.forEach((x, k) => { x.position = k + 1; });
            try {
                await window.api(`${this.base}/pasos/reorder`, 'POST', { ids: lista.map((x) => x.id) });
            } catch (e) {
                antes.forEach(({ x, position }) => { x.position = position; });
                aviso(e.message);
            }
        },

        // ---------- Frase del día ----------
        editarFrase() {
            this.fraseEdit = this.frase;
            this.$nextTick(() => this.$refs.frase?.focus());
        },

        async guardarFrase() {
            const texto = (this.fraseEdit ?? '').trim();
            const antes = this.frase;
            this.frase = texto;
            this.fraseEdit = null;
            try {
                const r = await window.api(`${this.base}/frase`, 'PUT', { daily_tip: texto });
                this.frase = r.frase ?? '';
            } catch (e) {
                this.frase = antes;
                aviso(e.message);
            }
        },
    };
}

export function rutinaSemanaApp(d) {
    return {
        ...marcador(d.base),
        pasos: d.pasos,
        marcas: d.marcas,
        rachas: null,
        bloques: d.bloques,
        dias: d.dias,
        hoy: d.hoy,
        primerEditable: d.primerEditable,
        bloqueMovil: 'morning',

        get lunes() { return this.dias[0].fecha; },
        get domingo() { return this.dias[6].fecha; },

        pasosDe(bloque) {
            return this.pasos.filter((p) => p.block === bloque).sort(porPosicion);
        },

        /** hecho | semana (semanal hecho otro día) | vacio | na (no aplica) | futuro */
        estado(p, dia) {
            if (!aplica(p, dia.iso)) return 'na';
            const fechas = this.marcas[p.id] ?? [];
            if (fechas.includes(dia.fecha)) return 'hecho';
            if (p.block === 'weekly' && enSemana(fechas, this.lunes, this.domingo)) return 'semana';
            return dia.fecha > this.hoy ? 'futuro' : 'vacio';
        },

        editable(p, dia) {
            return aplica(p, dia.iso) && dia.fecha <= this.hoy && dia.fecha >= this.primerEditable;
        },

        titulo(p, dia) {
            const e = this.estado(p, dia);
            const texto = { hecho: 'hecho', semana: 'hecho esta semana', vacio: 'sin marcar', na: 'no aplica', futuro: 'todavía no llega' }[e];
            return `${p.name}, ${dia.largo}: ${texto}`;
        },

        async alternar(p, dia) {
            if (!this.editable(p, dia)) {
                if (dia.fecha > this.hoy) aviso('Ese día todavía no llega');
                else if (dia.fecha < this.primerEditable) aviso('Solo puedes corregir esta semana y la anterior');
                return;
            }
            await this.marcarDia(p, dia.fecha, this.lunes, this.domingo);
        },

        avanceDia(dia) {
            if (dia.fecha > this.hoy) return null;
            const lista = this.pasos.filter((p) => DIARIOS.includes(p.block) && aplica(p, dia.iso));
            if (!lista.length) return null;
            return Math.round(lista.filter((p) => (this.marcas[p.id] ?? []).includes(dia.fecha)).length * 100 / lista.length);
        },

        hechosBloque(bloque) {
            return this.pasosDe(bloque).reduce((n, p) => n + this.dias.filter((dia) => this.estado(p, dia) === 'hecho').length, 0);
        },
    };
}
