<script>
    /*
     * Lógica de las notas, compartida por la app (tablero/index) y el panel de las pantallas de GSK (panel/boton).
     * cfg.pantalla = { ruta, url, titulo } activa el modo panel: pestañas "En esta pantalla" / "Todas mis notas",
     * contador de la pantalla y ligar / desligar. Sin cfg.pantalla es el tablero de la app.
     */
    function notasApp(cfg) {
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const conId = (url, id) => url.replace(/\/0(?=\/|$)/, '/' + id);
        const esPanel = !!cfg.pantalla;

        return {
            cfg,
            esPanel,
            panel: { abierto: false, pestana: 'pantalla', total: 0 },
            vista: 'activas',
            q: '',
            notas: [],
            cargando: !esPanel,
            nueva: { abierta: false, titulo: '', contenido: '', color: Object.keys(cfg.colores)[0] },
            editor: { nota: null, estado: 'listo', temporizador: null, sucio: false, verCompletados: true },
            compartir: { abierto: false, tipo: 'nota', nota: null, accesos: [], q: '', candidatos: [], nivel: 'editar' },
            arrastrada: null,
            reordenado: false,
            confirmacion: { abierta: false, titulo: '', texto: '', boton: '', resolver: null },
            avisos: [],
            ultimaCarga: 0,

            // Carpetas: árbol (mias / compartidas conmigo), la abierta, las desplegadas y los diálogos
            carpetas: { mias: [], compartidas: [], total: 0, cargadas: false },
            carpetaActual: null,
            abiertas: [],
            barraMovil: false,
            destinoDrop: null,
            formCarpeta: { abierto: false, id: null, padre_id: null, nombre: '', color: Object.keys(cfg.coloresCarpeta)[0] },
            mover: { abierto: false, nota: null },

            init() {
                try { this.abiertas = JSON.parse(localStorage.getItem('notas.abiertas') || '[]'); } catch (e) {}
                // La carpeta abierta va en la URL (#carpeta-12) para que sobreviva a recargar
                const enUrl = !esPanel && location.hash.match(/^#carpeta-(\d+)$/);
                if (enUrl) this.carpetaActual = +enUrl[1];
                // En el panel solo se pide el contador; la lista se carga al abrirlo
                if (esPanel) this.contar(); else { this.cargar(); this.cargarCarpetas(); }
                // Lo que otros cambian en notas compartidas se ve al volver a la ventana o cada minuto
                setInterval(() => { if (!document.hidden) this.alVolver(); }, 60000);
                // Si cierran la pestaña con cambios sin guardar
                window.addEventListener('beforeunload', (e) => { if (this.editor.sucio) e.preventDefault(); });
            },

            // ---------- Tablero ----------

            async cargar() {
                this.cargando = true;
                try {
                    const params = new URLSearchParams({ vista: this.vista });
                    if (this.q.trim()) params.set('q', this.q.trim());
                    if (this.enPantalla()) params.set('ruta', cfg.pantalla.ruta);
                    else if (this.carpetaActual && this.vista === 'activas') params.set('carpeta', this.carpetaActual);
                    this.notas = await this.api('GET', cfg.rutas.datos + '?' + params);
                    this.ultimaCarga = Date.now();
                    if (this.enPantalla() && !this.q.trim()) this.panel.total = this.notas.length;
                } catch (e) {
                    // La carpeta abierta ya no existe o ya no está compartida conmigo: regresar a todas
                    if (e.estado === 404 && this.carpetaActual) { this.avisar(e.mensaje, 'error'); this.abrirCarpeta(null); return; }
                    this.avisar(e.mensaje, 'error');
                }
                finally { this.cargando = false; }
            },

            alVolver() {
                if (this.editor.nota || this.compartir.abierto || this.nueva.abierta || this.arrastrada || this.formCarpeta.abierto || this.mover.abierto) return;
                if (Date.now() - this.ultimaCarga < 15000) return;
                if (esPanel && !this.panel.abierto) { this.ultimaCarga = Date.now(); this.contar(); return; }
                this.cargar();
                if (!esPanel || this.carpetas.cargadas) this.cargarCarpetas();
            },

            // ---------- Panel (pantallas de GSK) ----------

            // ¿La lista que se ve es la de la pantalla actual?
            enPantalla() { return esPanel && this.panel.pestana === 'pantalla'; },

            async contar() {
                try { this.panel.total = (await this.api('GET', cfg.rutas.contar + '?' + new URLSearchParams({ ruta: cfg.pantalla.ruta }))).total; }
                catch (e) { /* el globito no es crítico */ }
            },

            abrirPanel(pestana = null) {
                this.panel.abierto = true;
                // Sin notas en la pantalla, empieza en "Todas" solo si se pidió; si no, en la pantalla para escribir una
                this.panel.pestana = pestana || 'pantalla';
                this.q = '';
                this.notas = [];
                this.cargar();
                if (this.panel.pestana === 'todas' && !this.carpetas.cargadas) this.cargarCarpetas();
            },

            cerrarPanel() {
                if (this.nueva.abierta) this.guardarNueva();
                this.panel.abierto = false;
            },

            cambiarPestana(p) {
                if (this.panel.pestana === p) return;
                this.panel.pestana = p;
                this.q = '';
                this.notas = [];
                this.cargar();
                if (p === 'todas' && !this.carpetas.cargadas) this.cargarCarpetas();
            },

            // Datos de la pantalla para crear o ligar una nota
            datosPantalla() { return { ruta: cfg.pantalla.ruta, url: location.href, titulo: cfg.pantalla.titulo }; },

            // ¿La nota está ligada a la pantalla actual?
            deEstaPantalla(n) { return esPanel && n.pantalla?.ruta === cfg.pantalla.ruta; },

            async ligar(nota) {
                try {
                    const guardada = await this.api('PUT', conId(cfg.rutas.ligar, nota.id), { pantalla: this.datosPantalla() });
                    this.reemplazar(guardada);
                    if (this.editor.nota?.id === guardada.id) this.editor.nota.pantalla = guardada.pantalla;
                    this.avisar('Nota ligada a esta pantalla.');
                    this.contar();
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            async desligar(nota) {
                try {
                    const guardada = await this.api('DELETE', conId(cfg.rutas.ligar, nota.id));
                    this.reemplazar(guardada);
                    if (this.editor.nota?.id === guardada.id) this.editor.nota.pantalla = guardada.pantalla;
                    this.avisar('La nota ya no está ligada a una pantalla.');
                    if (esPanel) this.contar();
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            // "Todas las notas" (activas, sin carpeta) o "Archivadas"
            cambiarVista(v) {
                if (this.vista === v && !this.carpetaActual) return;
                this.vista = v;
                this.fijarCarpeta(null);
                this.notas = [];
                this.cargar();
            },

            // ---------- Carpetas ----------

            async cargarCarpetas() {
                try {
                    Object.assign(this.carpetas, await this.api('GET', cfg.rutas.carpetas), { cargadas: true });
                    // La abierta se borró o dejó de estar compartida
                    if (this.carpetaActual && !this.buscarCarpeta(this.carpetaActual)) this.abrirCarpeta(null);
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            // Totales de la barra lateral después de crear, mover, archivar o borrar (agrupado: varias seguidas = 1)
            refrescarCarpetas() {
                clearTimeout(this._tCarpetas);
                this._tCarpetas = setTimeout(() => this.cargarCarpetas(), 400);
            },

            abrirCarpeta(id) {
                this.vista = 'activas';
                this.fijarCarpeta(id);
                this.barraMovil = false;
                this.notas = [];
                this.cargar();
            },

            fijarCarpeta(id) {
                this.carpetaActual = id;
                if (esPanel) return;
                history.replaceState(null, '', id ? '#carpeta-' + id : location.pathname + location.search);
                // Al abrir una subcarpeta se despliegan sus padres en la barra
                this.camino(id).slice(0, -1).forEach(c => { if (!this.abiertas.includes(c.id)) this.abiertas.push(c.id); });
            },

            todasCarpetas() { return [...this.carpetas.mias, ...this.carpetas.compartidas]; },
            buscarCarpeta(id) { return this.todasCarpetas().find(c => c.id === id) || null; },
            carpetaAbierta() { return this.buscarCarpeta(this.carpetaActual); },
            // ¿La carpeta abierta es de alguien más? (sus notas son heredadas: no se reordenan ni se fijan)
            carpetaAjena() { const c = this.carpetaAbierta(); return !!c && c.nivel !== 'dueno'; },
            puedeEscribirAqui() { const c = this.carpetaAbierta(); return !c || c.nivel !== 'ver'; },
            colorCarpeta(c) { return cfg.coloresCarpeta[c?.color] || Object.values(cfg.coloresCarpeta)[0]; },
            hijas(id) { return this.todasCarpetas().filter(c => c.padre_id === id); },

            // De la raíz a la carpeta (para la ruta "Trabajo › Juntas")
            camino(id) {
                const camino = [];
                let c = this.buscarCarpeta(id);
                while (c) { camino.unshift(c); c = c.padre_id ? this.buscarCarpeta(c.padre_id) : null; }
                return camino;
            },

            // Notas de la carpeta y todo lo de adentro
            totalArbol(c) { return c.total + this.hijas(c.id).reduce((s, h) => s + this.totalArbol(h), 0); },

            // Árbol aplanado con profundidad, solo lo desplegado (Alpine no hace recursión de plantillas)
            visibles(lista) {
                const salida = [];
                const ids = new Set(lista.map(c => c.id));
                const agregar = (padre, nivel) => lista.filter(c => padre === null ? (c.padre_id === null || !ids.has(c.padre_id)) : c.padre_id === padre)
                    .forEach(c => { salida.push({ c, nivel }); if (this.abiertas.includes(c.id)) agregar(c.id, nivel + 1); });
                agregar(null, 0);
                return salida;
            },

            desplegar(c) {
                const i = this.abiertas.indexOf(c.id);
                if (i === -1) this.abiertas.push(c.id); else this.abiertas.splice(i, 1);
                try { localStorage.setItem('notas.abiertas', JSON.stringify(this.abiertas)); } catch (e) {}
            },

            nuevaCarpeta(padreId = null) {
                Object.assign(this.formCarpeta, { abierto: true, id: null, padre_id: padreId, nombre: '', color: Object.keys(cfg.coloresCarpeta)[0] });
            },

            editarCarpeta(c) {
                Object.assign(this.formCarpeta, { abierto: true, id: c.id, padre_id: c.padre_id, nombre: c.nombre, color: c.color });
            },

            async guardarCarpeta() {
                const f = this.formCarpeta;
                if (!f.nombre.trim()) return;
                try {
                    if (f.id) {
                        await this.api('PUT', conId(cfg.rutas.carpeta, f.id), { nombre: f.nombre.trim(), color: f.color });
                    } else {
                        const { id } = await this.api('POST', cfg.rutas.carpetas, { nombre: f.nombre.trim(), color: f.color, padre_id: f.padre_id });
                        if (f.padre_id && !this.abiertas.includes(f.padre_id)) this.abiertas.push(f.padre_id);
                        this.avisar('Carpeta creada.');
                        f.nuevaId = id;
                    }
                    f.abierto = false;
                    await this.cargarCarpetas();
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            async borrarCarpeta(c) {
                const hijas = this.hijas(c.id).length;
                const ok = await this.confirmar({
                    titulo: '¿Borrar la carpeta «' + c.nombre + '»?',
                    texto: (hijas ? 'También se borran sus subcarpetas. ' : '') + 'Las notas no se borran: quedan sin carpeta.'
                        + (c.compartida ? ' Las personas con quienes la compartiste dejarán de verla.' : ''),
                    boton: 'Borrar carpeta',
                });
                if (!ok) return;
                try {
                    await this.api('DELETE', conId(cfg.rutas.carpeta, c.id));
                    this.avisar('Carpeta borrada.');
                    if (this.camino(this.carpetaActual).some(x => x.id === c.id)) this.abrirCarpeta(null);
                    else this.cargar();
                    this.cargarCarpetas();
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            // ---------- Mover a carpeta ----------

            // ¿Se puede cambiar de carpeta? Las heredadas solo con "editar" (y solo dentro de la carpeta compartida)
            puedeMover(n) { return !n.heredada || n.nivel === 'editar'; },

            // Raíz de la carpeta compartida que contiene a la carpeta id
            raizCompartida(id) { return this.camino(id)[0] || null; },

            // Carpetas a las que se puede mover la nota (con su sangría)
            destinosMover(n) {
                if (!n) return [];
                if (!n.heredada) return this.visiblesTodo(this.carpetas.mias);
                const raiz = this.raizCompartida(n.carpeta?.id);
                return this.visiblesTodo(this.carpetas.compartidas).filter(x => x.c.nivel === 'editar' && this.raizCompartida(x.c.id)?.id === raiz?.id);
            },

            // Árbol completo aplanado (ignora lo plegado)
            visiblesTodo(lista) {
                const salida = [];
                const ids = new Set(lista.map(c => c.id));
                const agregar = (padre, nivel) => lista.filter(c => padre === null ? (c.padre_id === null || !ids.has(c.padre_id)) : c.padre_id === padre)
                    .forEach(c => { salida.push({ c, nivel }); agregar(c.id, nivel + 1); });
                agregar(null, 0);
                return salida;
            },

            abrirMover(n) {
                if (!this.carpetas.cargadas) this.cargarCarpetas();
                Object.assign(this.mover, { abierto: true, nota: n });
            },

            async moverA(nota, carpetaId) {
                this.mover.abierto = false;
                if ((nota.carpeta?.id || null) === carpetaId) return;
                try {
                    const guardada = await this.api('PUT', conId(cfg.rutas.mover, nota.id), { carpeta_id: carpetaId });
                    this.reemplazar(guardada);
                    if (this.editor.nota?.id === guardada.id) this.editor.nota.carpeta = guardada.carpeta;
                    this.avisar(carpetaId ? 'Nota movida a «' + (guardada.carpeta?.nombre || '') + '».' : 'La nota quedó sin carpeta.');
                    this.refrescarCarpetas();
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            // Soltar una nota arrastrada sobre una carpeta de la barra (o en "Todas las notas" = sin carpeta)
            soltarEnCarpeta(carpetaId) {
                const nota = this.notas.find(n => n.id === this.arrastrada);
                this.destinoDrop = null;
                if (!nota) return;
                this.reordenado = false;
                if (!this.puedeMover(nota)) { this.avisar('Esta nota es de solo lectura para ti.', 'error'); return; }
                if (nota.heredada && !this.destinosMover(nota).some(x => x.c.id === carpetaId)) {
                    this.avisar('Esta nota solo se puede mover dentro de la carpeta compartida.', 'error');
                    return;
                }
                if (!nota.heredada && carpetaId && this.buscarCarpeta(carpetaId)?.nivel !== 'dueno') {
                    this.avisar('Solo puedes mover tus notas a tus carpetas.', 'error');
                    return;
                }
                this.moverA(nota, carpetaId);
            },

            grupos() {
                if (this.vista === 'archivadas') return [{ id: 'archivadas', titulo: '', notas: this.notas }];
                const fijadas = this.notas.filter(n => n.fijada);
                const otras = this.notas.filter(n => !n.fijada);
                if (!fijadas.length) return [{ id: 'otras', titulo: '', notas: otras }];
                return [{ id: 'fijadas', titulo: 'Fijadas', notas: fijadas }, { id: 'otras', titulo: otras.length ? 'Otras' : '', notas: otras }];
            },

            estiloColor(clave) {
                const c = cfg.colores[clave] || Object.values(cfg.colores)[0];
                // backgroundColor (no "background"): el atajo borraría el fondo de la hoja (rayada, cuadrícula...)
                return { backgroundColor: c[0], borderColor: c[1] };
            },

            // Elementos del checklist con texto, para la tarjeta
            pendientes(n) { return (n.lista || []).filter(e => !e.hecho && e.texto.trim()); },
            completados(n) { return (n.lista || []).filter(e => e.hecho && e.texto.trim()); },

            reemplazar(nota) {
                const i = this.notas.findIndex(n => n.id === nota.id);
                // Si cambió de vista (archivada / desarchivada) o ya no es de esta pantalla, sale de esta lista
                const enCarpeta = this.carpetaActual && this.vista === 'activas' && !this.enPantalla();
                const pertenece = (this.vista === 'archivadas') === !!nota.archivada
                    && (!this.enPantalla() || this.deEstaPantalla(nota))
                    && (!enCarpeta || nota.carpeta?.id === this.carpetaActual);
                if (i === -1) { if (pertenece) this.notas.unshift(nota); }
                else if (pertenece) this.notas.splice(i, 1, nota); else this.notas.splice(i, 1);
                if (this.enPantalla() && !this.q.trim()) this.panel.total = this.notas.length;
                if (this.carpetas.cargadas) this.refrescarCarpetas();
            },

            // ---------- Nueva nota ----------

            async guardarNueva() {
                const { titulo, contenido, color } = this.nueva;
                if (!titulo.trim() && !contenido.trim()) { this.cancelarNueva(); return; }
                this.cancelarNueva();
                try {
                    const nota = await this.api('POST', cfg.rutas.store, { titulo: titulo.trim() || null, contenido: contenido || null, color, ...this.pantallaNueva() });
                    this.agregarALista(nota);
                } catch (e) {
                    // No se pierde lo escrito
                    Object.assign(this.nueva, { abierta: true, titulo, contenido, color });
                    this.avisar(e.mensaje, 'error');
                }
            },

            // Botón de checklist de "Escribe una nota…": crea la nota con un primer elemento y la abre para escribirlo
            async nuevaLista() {
                const { titulo, contenido, color } = this.nueva;
                const primero = { id: this.nuevoId(), texto: '', hecho: false };
                this.cancelarNueva();
                try {
                    const nota = await this.api('POST', cfg.rutas.store, { titulo: titulo.trim() || null, contenido: contenido || null, color, lista: [primero], ...this.pantallaNueva() });
                    this.agregarALista(nota);
                    this.abrir(nota);
                    this.enfocarElemento(primero.id);
                } catch (e) {
                    Object.assign(this.nueva, { abierta: true, titulo, contenido, color });
                    this.avisar(e.mensaje, 'error');
                }
            },

            // Dónde nace la nota nueva: en la pestaña "En esta pantalla" del panel, ligada a la pantalla; con una carpeta
            // abierta, dentro de ella
            pantallaNueva() {
                if (this.enPantalla()) return { pantalla: this.datosPantalla() };
                return this.carpetaActual && this.vista === 'activas' ? { carpeta_id: this.carpetaActual } : {};
            },

            // La nueva va después de las fijadas
            agregarALista(nota) {
                this.notas.splice(this.notas.filter(n => n.fijada).length, 0, nota);
                if (this.enPantalla() && !this.q.trim()) this.panel.total = this.notas.length;
                if (this.carpetas.cargadas) this.refrescarCarpetas();
            },

            cancelarNueva() {
                Object.assign(this.nueva, { abierta: false, titulo: '', contenido: '', color: Object.keys(cfg.colores)[0] });
                if (this.$refs.nuevaTexto) this.$refs.nuevaTexto.style.height = '';
                this.$refs.nuevaTexto?.blur();
            },

            // ---------- Editor ----------

            abrir(nota) {
                if (this.arrastrada) return;
                this.editor.nota = JSON.parse(JSON.stringify(nota));
                this.editor.estado = 'listo';
                this.editor.sucio = false;
            },

            programarGuardado() {
                if (this.editor.nota?.nivel === 'ver') return;
                this.editor.sucio = true;
                clearTimeout(this.editor.temporizador);
                this.editor.temporizador = setTimeout(() => this.guardarEditor(), 800);
            },

            async guardarEditor() {
                clearTimeout(this.editor.temporizador);
                const nota = this.editor.nota;
                if (!nota || nota.nivel === 'ver') return;
                this.editor.sucio = false;
                this.editor.estado = 'guardando';
                try {
                    const guardada = await this.api('PUT', conId(cfg.rutas.nota, nota.id), {
                        titulo: nota.titulo || null, contenido: nota.contenido || null, color: nota.color, hoja: nota.hoja,
                        lista: nota.lista.map(({ id, texto, hecho }) => ({ id, texto, hecho })), version: nota.version,
                    });
                    this.reemplazar(guardada);
                    // Solo la versión: no pisar lo que se haya escrito mientras se guardaba
                    if (this.editor.nota?.id === guardada.id) {
                        Object.assign(this.editor.nota, { version: guardada.version, actualizado: guardada.actualizado, actualizado_por: guardada.actualizado_por });
                    }
                } catch (e) {
                    if (e.estado === 409 && e.json.nota) {
                        this.reemplazar(e.json.nota);
                        if (this.editor.nota?.id === e.json.nota.id) this.editor.nota = JSON.parse(JSON.stringify(e.json.nota));
                        this.avisar(e.mensaje + ' Se cargó su versión.', 'error');
                    } else {
                        this.editor.sucio = true;
                        this.avisar(e.mensaje, 'error');
                    }
                } finally { this.editor.estado = 'listo'; }
            },

            async cerrarEditor() {
                // Los elementos que se quedaron vacíos no se guardan
                const nota = this.editor.nota;
                if (nota && nota.nivel !== 'ver' && nota.lista.some(e => !e.texto.trim())) {
                    nota.lista = nota.lista.filter(e => e.texto.trim());
                    this.editor.sucio = true;
                }
                if (this.editor.sucio) await this.guardarEditor();
                if (this.editor.sucio) return; // no se pudo guardar: se queda abierto
                this.editor.nota = null;
            },

            // ---------- Checklist ----------

            nuevoId() { return Math.random().toString(36).slice(2, 10); },

            // Reintenta unos cuadros: al abrir el editor, la transición lo tiene oculto un momento y focus() no surte efecto
            // (setTimeout y no requestAnimationFrame: este último se pausa si la pestaña no está al frente)
            enfocarElemento(id, intentos = 20) {
                setTimeout(() => {
                    const el = document.querySelector(`[data-elemento="${id}"]`);
                    el?.focus();
                    if (document.activeElement !== el && intentos > 0) this.enfocarElemento(id, intentos - 1);
                }, 15);
            },

            // Nuevo elemento debajo de "despuesDe" (o al final de los pendientes) y con el cursor en él
            agregarElemento(despuesDe = null) {
                const nota = this.editor.nota;
                if (!nota || nota.nivel === 'ver') return;
                const nuevo = { id: this.nuevoId(), texto: '', hecho: false };
                const i = despuesDe ? nota.lista.indexOf(despuesDe) : nota.lista.findLastIndex(e => !e.hecho);
                nota.lista.splice(i + 1, 0, nuevo);
                this.enfocarElemento(nuevo.id);
                this.programarGuardado();
            },

            borrarElemento(e) {
                const nota = this.editor.nota;
                nota.lista.splice(nota.lista.indexOf(e), 1);
                this.programarGuardado();
            },

            // Retroceso en un elemento vacío: lo quita y regresa al anterior
            borrarSiVacio(evento, e) {
                if (e.texto !== '') return;
                evento.preventDefault();
                const pendientes = this.editor.nota.lista.filter(x => !x.hecho);
                const anterior = pendientes[pendientes.indexOf(e) - 1];
                this.borrarElemento(e);
                if (anterior) this.enfocarElemento(anterior.id); else this.$refs.editorTexto?.focus();
            },

            // Palomear desde la tarjeta (sin abrir la nota)
            async marcar(nota, elemento, hecho) {
                elemento.hecho = hecho;
                try {
                    const url = conId(cfg.rutas.marcar, nota.id).replace('__E__', encodeURIComponent(elemento.id));
                    this.reemplazar(await this.api('PUT', url, { hecho }));
                } catch (e) {
                    elemento.hecho = !hecho;
                    this.avisar(e.mensaje, 'error');
                    if (e.estado === 404) this.cargar();
                }
            },

            textoEditado(n) {
                const fecha = new Date(n.actualizado);
                const hoy = new Date();
                const f = fecha.toDateString() === hoy.toDateString()
                    ? fecha.toLocaleTimeString('es-MX', { hour: 'numeric', minute: '2-digit' })
                    : fecha.toLocaleDateString('es-MX', { day: 'numeric', month: 'short', year: fecha.getFullYear() === hoy.getFullYear() ? undefined : 'numeric' });
                return 'Editada ' + f + (n.actualizado_por ? ' por ' + n.actualizado_por : '');
            },

            // ---------- Acciones de la tarjeta ----------

            async cambiarHoja(nota, hoja) {
                const antes = nota.hoja;
                nota.hoja = hoja;
                try { this.reemplazar(await this.api('PUT', conId(cfg.rutas.nota, nota.id), { hoja })); }
                catch (e) { nota.hoja = antes; this.avisar(e.mensaje, 'error'); }
            },

            async cambiarColor(nota, color) {
                const antes = nota.color;
                nota.color = color;
                try { this.reemplazar(await this.api('PUT', conId(cfg.rutas.nota, nota.id), { color })); }
                catch (e) { nota.color = antes; this.avisar(e.mensaje, 'error'); }
            },

            // deshaciendo: viene del botón "Deshacer" del aviso, así que no se avisa otra vez
            async preferencia(nota, cambios, deshaciendo = false) {
                try {
                    const guardada = await this.api('PUT', conId(cfg.rutas.preferencias, nota.id), cambios);
                    this.reemplazar(guardada);
                    if (this.editor.nota?.id === guardada.id && 'archivada' in cambios) this.editor.nota = null;
                    if ('archivada' in cambios && !deshaciendo) {
                        this.avisar(cambios.archivada ? 'Nota archivada.' : 'Nota desarchivada.', 'ok',
                            () => this.preferencia(guardada, { archivada: !cambios.archivada }, true));
                    }
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            async borrar(nota) {
                const mia = nota.nivel === 'dueno';
                const ok = await this.confirmar(mia
                    ? {
                        titulo: '¿Borrar esta nota?',
                        texto: nota.compartida ? 'También desaparece para las personas con quienes la compartiste.' : 'No se puede recuperar después.',
                        boton: 'Borrar',
                    }
                    : {
                        titulo: '¿Quitar esta nota de tu tablero?',
                        texto: 'Seguirá existiendo para quien la compartió contigo.',
                        boton: 'Quitar',
                    });
                if (!ok) return;
                try {
                    await this.api('DELETE', conId(cfg.rutas.nota, nota.id));
                    this.notas = this.notas.filter(n => n.id !== nota.id);
                    if (this.enPantalla() && !this.q.trim()) this.panel.total = this.notas.length;
                    if (this.editor.nota?.id === nota.id) this.editor.nota = null;
                    this.avisar(nota.nivel === 'dueno' || nota.heredada ? 'Nota borrada.' : 'Nota quitada de tu tablero.');
                    if (this.carpetas.cargadas) this.refrescarCarpetas();
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            // ¿Se puede borrar desde aquí? En una carpeta compartida, solo las que yo creé (con "editar")
            puedeBorrar(n) { return !n.heredada || (n.creada_por_mi && n.nivel === 'editar'); },

            // ---------- Arrastrar: ordenar (escritorio, sin búsqueda) y soltar en una carpeta ----------

            puedeOrdenar() { return !esPanel && this.vista === 'activas' && !this.q.trim() && !this.carpetaAjena(); },

            // Se arrastra para ordenar o para soltar en una carpeta de la barra
            puedeArrastrar(n) { return !esPanel && this.vista === 'activas' && this.puedeMover(n); },

            empezarArrastre(e, nota) {
                if (!this.puedeArrastrar(nota)) { e.preventDefault(); return; }
                this.arrastrada = nota.id;
                this.reordenado = false;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', String(nota.id));
            },

            arrastrarSobre(destino) {
                if (!this.arrastrada || destino.id === this.arrastrada || !this.puedeOrdenar()) return;
                this.reordenado = true;
                const origen = this.notas.find(n => n.id === this.arrastrada);
                // Fijadas y otras se ordenan cada una en su grupo
                if (!origen || origen.fijada !== destino.fijada) return;
                const de = this.notas.indexOf(origen);
                const a = this.notas.indexOf(destino);
                this.notas.splice(de, 1);
                this.notas.splice(a, 0, origen);
            },

            async terminarArrastre() {
                // El click que sigue al soltar no debe abrir la nota
                setTimeout(() => { this.arrastrada = null; this.destinoDrop = null; }, 50);
                if (!this.reordenado) return;
                this.reordenado = false;
                try { await this.api('PUT', cfg.rutas.orden, { ids: this.notas.map(n => n.id) }); }
                catch (e) { this.avisar(e.mensaje, 'error'); this.cargar(); }
            },

            // ---------- Compartir (una nota o una carpeta completa) ----------

            async abrirCompartir(nota, tipo = 'nota') {
                Object.assign(this.compartir, { abierto: true, tipo, nota, accesos: [], q: '', candidatos: [], nivel: 'editar' });
                try { this.compartir.accesos = await this.api('GET', conId(this.rutaCompartir(), nota.id)); }
                catch (e) { this.compartir.abierto = false; this.avisar(e.mensaje, 'error'); }
            },

            // La carpeta va como { id, nivel } para usar el mismo diálogo
            abrirCompartirCarpeta(c) { return this.abrirCompartir({ id: c.id, nivel: c.nivel, nombre: c.nombre }, 'carpeta'); },

            rutaCompartir() { return this.compartir.tipo === 'carpeta' ? cfg.rutas.carpetaCompartir : cfg.rutas.compartir; },

            async buscarUsuarios() {
                const q = this.compartir.q.trim();
                if (q.length < 2) { this.compartir.candidatos = []; return; }
                try {
                    const yaEstan = this.compartir.accesos.map(a => a.usuario_id);
                    this.compartir.candidatos = (await this.api('GET', cfg.rutas.candidatos + '?' + new URLSearchParams({ q })))
                        .filter(u => !yaEstan.includes(u.id));
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            async agregarUsuario(u) {
                await this.guardarAcceso(u.id, this.compartir.nivel, u.nombre + (this.compartir.tipo === 'carpeta' ? ' ya puede ver la carpeta.' : ' ya puede ver la nota.'));
                this.compartir.q = '';
                this.compartir.candidatos = [];
            },

            cambiarNivel(a, nivel) { return this.guardarAcceso(a.usuario_id, nivel); },

            async guardarAcceso(usuarioId, nivel, mensaje = null) {
                const nota = this.compartir.nota;
                try {
                    this.compartir.accesos = await this.api('POST', conId(this.rutaCompartir(), nota.id), { usuario_id: usuarioId, nivel });
                    this.marcarCompartida(nota.id);
                    if (mensaje) this.avisar(mensaje);
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            async quitarUsuario(a) {
                const nota = this.compartir.nota;
                try {
                    const base = this.compartir.tipo === 'carpeta' ? cfg.rutas.carpetaDejarDeCompartir : cfg.rutas.dejarDeCompartir;
                    this.compartir.accesos = await this.api('DELETE', base.replace(/\/0\/compartir\/0$/, '/' + nota.id + '/compartir/' + a.usuario_id));
                    this.marcarCompartida(nota.id);
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            marcarCompartida(id) {
                if (this.compartir.tipo === 'carpeta') { this.cargarCarpetas(); return; }
                const n = this.notas.find(x => x.id === id);
                if (n) n.compartida = this.compartir.accesos.length > 1;
            },

            // ---------- Utilidades ----------

            // Diálogo de confirmación propio (en lugar de confirm()): resuelve true / false
            confirmar({ titulo, texto = '', boton = 'Aceptar' }) {
                this.confirmacion.resolver?.(false);
                return new Promise(resolver => Object.assign(this.confirmacion, { abierta: true, titulo, texto, boton, resolver }));
            },

            responder(si) {
                const resolver = this.confirmacion.resolver;
                Object.assign(this.confirmacion, { abierta: false, resolver: null });
                resolver?.(si);
            },

            cerrarTodo() {
                if (this.confirmacion.abierta) { this.responder(false); return; }
                if (this.compartir.abierto) { this.compartir.abierto = false; return; }
                if (this.formCarpeta.abierto) { this.formCarpeta.abierto = false; return; }
                if (this.mover.abierto) { this.mover.abierto = false; return; }
                if (this.editor.nota) { this.cerrarEditor(); return; }
                if (this.nueva.abierta) { this.guardarNueva(); return; }
                if (this.panel.abierto) this.cerrarPanel();
            },

            autoAlto(el) {
                el.style.height = 'auto';
                el.style.height = el.scrollHeight + 'px';
            },

            iniciales(nombre) {
                return (nombre || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(p => p[0]).join('').toUpperCase();
            },

            async api(metodo, url, datos = null) {
                const cabeceras = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf };
                // IIS con WebDAV rechaza PUT y DELETE: van como POST con el método en una cabecera
                if (metodo === 'PUT' || metodo === 'DELETE') cabeceras['X-HTTP-Method-Override'] = metodo;
                if (datos) cabeceras['Content-Type'] = 'application/json';
                const r = await fetch(url, { method: metodo === 'GET' ? 'GET' : 'POST', headers: cabeceras, body: datos ? JSON.stringify(datos) : undefined });
                const texto = await r.text();
                if (!r.ok) throw this.error(r.status, texto);
                return texto ? JSON.parse(texto) : null;
            },

            error(estado, texto) {
                let json = {};
                try { json = JSON.parse(texto); } catch (e) {}
                const mensaje = json.errors ? Object.values(json.errors).flat()[0]
                    : estado === 401 || estado === 419 ? 'Tu sesión terminó: vuelve a entrar.'
                    : json.message && estado < 500 ? json.message
                    : 'Algo salió mal. Intenta de nuevo.';
                if (estado === 401 || estado === 419) setTimeout(() => location.reload(), 1500);
                return { estado, mensaje, json };
            },

            // Un solo aviso a la vez: el nuevo reemplaza al anterior
            avisar(texto, tipo = 'ok', deshacer = null) {
                const id = Date.now() + Math.random();
                this.avisos = [{ id, texto, tipo, deshacer }];
                setTimeout(() => this.avisos = this.avisos.filter(a => a.id !== id), deshacer ? 6000 : 3500);
            },
        };
    }
</script>
