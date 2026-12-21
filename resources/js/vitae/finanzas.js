/*
    Finanzas · captura de dinero (hoja <x-captura-dinero>) y utilidades de dinero.

    Abrir desde cualquier lado:
        window.dispatchEvent(new CustomEvent('finanzas:capturar', { detail: { tipo: 'expense' | 'income' | 'transfer', cuenta, destino, movimiento, monto, intereses } }))
    Tres toques: tipo (ya viene), monto con teclado numérico, categoría. La cuenta recuerda la última usada.
    Al guardar en una pantalla de Finanzas, la recarga (los saldos y resúmenes salen del servidor) y el aviso
    sobrevive a la recarga (avisoTrasRecargar). Fuera de Finanzas solo muestra el aviso.
*/
const api = (...args) => window.api(...args);

const ULTIMA_CUENTA = 'vitae:finanzas:ultima-cuenta';
const AVISO_PENDIENTE = 'vitae:aviso-pendiente';

const leer = (clave) => {
    try {
        return window.localStorage.getItem(clave);
    } catch {
        return null;
    }
};

const escribir = (clave, valor) => {
    try {
        window.localStorage.setItem(clave, valor);
    } catch {
        // Sin almacenamiento (modo privado): solo no se recuerda
    }
};

/** "$1,250.50" desde centavos; con signo, los positivos llevan "+". */
export function dinero(centavos, signo = false) {
    const abs = Math.abs(centavos);
    const texto = '$' + Math.floor(abs / 100).toLocaleString('en-US') + '.' + String(abs % 100).padStart(2, '0');
    if (centavos < 0) return '−' + texto;
    return (signo && centavos > 0 ? '+' : '') + texto;
}

/** Centavos → "1250.50" para un campo. */
const aTexto = (centavos) => (centavos ? (Math.abs(centavos) / 100).toFixed(2) : '');

/** "1,250.50" → 125050 centavos; null si no es un monto. */
const aCentavos = (texto) => {
    const limpio = String(texto ?? '').replace(/[,$\s]/g, '');
    if (!/^\d+(\.\d{0,2})?$|^\.\d{1,2}$/.test(limpio)) return null;
    return Math.round(parseFloat(limpio) * 100);
};

/** Guarda un aviso para mostrarlo después de recargar (con "Deshacer" opcional, que hace POST a esa URL); con url, va a esa página. */
export function avisoTrasRecargar(texto, deshacer = null, url = null) {
    try {
        window.sessionStorage.setItem(AVISO_PENDIENTE, JSON.stringify({ texto, deshacer }));
    } catch {
        // Sin almacenamiento: la recarga va sin aviso
    }
    if (url) window.location.href = url;
    else window.location.reload();
}

/** Muestra el aviso que dejó la página antes de recargar. Se llama una vez, ya iniciado Alpine. */
export function mostrarAvisoPendiente(Alpine) {
    let pendiente = null;
    try {
        pendiente = JSON.parse(window.sessionStorage.getItem(AVISO_PENDIENTE) || 'null');
        window.sessionStorage.removeItem(AVISO_PENDIENTE);
    } catch {
        return;
    }
    if (!pendiente?.texto) return;

    Alpine.store('aviso').mostrar(pendiente.texto, pendiente.deshacer ? {
        accion: 'Deshacer',
        alHacer: async () => {
            try {
                await api(pendiente.deshacer, 'POST');
                window.location.reload();
            } catch (e) {
                Alpine.store('aviso').mostrar(e.message);
            }
        },
    } : {});
}

const enFinanzas = () => window.location.pathname.startsWith('/finanzas');

export function capturaDinero(urls) {
    return {
        urls,
        cargado: false,
        errorCarga: null,
        catalogo: { cuentas: [], categorias: [], hoy: '' },
        tipo: 'expense',
        editando: null, // { id, grupo, type } del movimiento que se edita
        form: {},
        guardando: false,
        error: null,
        confirmarBorrar: false,
        // Pago a un crédito: separar capital e intereses con lo que debes ahora según el banco ('saldo') o escribiendo los intereses
        separarCon: 'saldo',
        // Celular: el teclado propio se esconde mientras se escribe en otro campo
        escribiendo: false,

        /** Monto como se ve en el celular: "$1,250.5" mientras se escribe. */
        get montoVisible() {
            const s = String(this.form.amount ?? '').replace(/[^0-9.]/g, '');
            if (!s) return '$0';
            const [entero, dec] = s.split('.');
            return '$' + Number(entero || 0).toLocaleString('en-US') + (dec !== undefined ? '.' + dec : '');
        },

        /** Teclado propio: dígitos, un punto, dos decimales como máximo y borrar. */
        tecla(k) {
            let s = String(this.form.amount ?? '').replace(/[^0-9.]/g, '');
            if (k === 'borrar') {
                s = s.slice(0, -1);
            } else if (k === '.') {
                if (s.includes('.')) return;
                s = (s || '0') + '.';
            } else {
                const [entero, dec] = s.split('.');
                if (dec !== undefined) {
                    if (dec.length >= 2) return;
                    s += k;
                } else {
                    if (entero.length >= 9) return;
                    s = entero === '0' ? k : s + k;
                }
            }
            this.form.amount = s;
            this.error = null;
        },

        get titulo() {
            if (this.editando) {
                return {
                    expense: 'Editar gasto', income: 'Editar ingreso', transfer: 'Editar transferencia',
                    interest: 'Editar rendimiento', adjustment: 'Editar ajuste',
                }[this.editando.type] ?? 'Editar movimiento';
            }
            return { expense: 'Nuevo gasto', income: 'Nuevo ingreso', transfer: 'Transferir o pagar' }[this.tipo];
        },

        get conCategoria() {
            return this.tipo === 'expense' || this.tipo === 'income';
        },

        get categorias() {
            return this.catalogo.categorias.filter((c) => c.type === this.tipo);
        },

        get destinoEsDeuda() {
            return !!this.catalogo.cuentas.find((c) => c.id === this.form.to_account_id)?.esDeuda;
        },

        get destinoEsCredito() {
            return this.catalogo.cuentas.find((c) => c.id === this.form.to_account_id)?.kind === 'loan';
        },

        get conSaldoDelBanco() {
            return this.tipo === 'transfer' && this.destinoEsCredito && this.separarCon === 'saldo';
        },

        /** Capital e intereses estimados con lo que debes hoy (el servidor los calcula con lo que debías en la fecha). */
        get separacion() {
            if (!this.conSaldoDelBanco || this.editando) return null;
            const pago = aCentavos(this.form.amount);
            const despues = aCentavos(this.form.debt_after);
            const credito = this.catalogo.cuentas.find((c) => c.id === this.form.to_account_id);
            if (pago === null || despues === null || !credito) return null;
            const capital = -credito.saldo - despues;
            if (capital <= 0 || capital > pago) return { error: true };
            return { capital: dinero(capital), interes: dinero(pago - capital) };
        },

        async cargar() {
            if (this.cargado) return;
            try {
                this.catalogo = await api(this.urls.catalogo);
                this.cargado = true;
            } catch (e) {
                this.errorCarga = e.message;
            }
        },

        vacio() {
            return {
                account_id: null, to_account_id: null, amount: '', interest: '', debt_after: '', category_id: null,
                occurred_on: this.catalogo.hoy, note: '', income_source_id: null,
            };
        },

        async abrir(detalle) {
            this.error = null;
            this.confirmarBorrar = false;
            this.editando = null;
            window.cerrarHoja('captura-rapida');
            window.abrirHoja('captura-dinero');
            await this.cargar();
            if (!this.cargado) return;

            const m = detalle.movimiento;
            this.form = this.vacio();
            this.separarCon = m ? 'intereses' : 'saldo';

            if (m) {
                // Editar: una transferencia se edita como grupo
                const t = m.transferencia;
                this.tipo = m.grupo ? 'transfer' : m.type;
                this.editando = { id: m.id, grupo: m.grupo, type: m.grupo ? 'transfer' : m.type };
                Object.assign(this.form, t ? {
                    account_id: t.from_account_id, to_account_id: t.to_account_id,
                    amount: aTexto(t.monto), interest: aTexto(t.intereses),
                } : {
                    account_id: m.account_id, amount: aTexto(m.monto), category_id: m.category_id,
                }, { occurred_on: m.fecha, note: m.note ?? '' });
            } else {
                this.tipo = detalle.tipo ?? 'expense';
                const ids = this.catalogo.cuentas.map((c) => c.id);
                const ultima = Number(leer(ULTIMA_CUENTA));
                this.form.account_id = [Number(detalle.cuenta), ultima].find((id) => ids.includes(id)) ?? ids[0] ?? null;
                if (detalle.destino && ids.includes(Number(detalle.destino))) {
                    this.form.to_account_id = Number(detalle.destino);
                    // Pagar una tarjeta desde su detalle: el origen no puede ser ella misma
                    if (this.form.account_id === this.form.to_account_id) {
                        this.form.account_id = this.catalogo.cuentas.find((c) => !c.esDeuda && c.id !== this.form.to_account_id)?.id ?? null;
                    }
                }
                this.ajustarDestino();
                // Pagar un crédito desde su detalle: el pago y sus intereses propuestos (se pueden corregir)
                if (detalle.monto) this.form.amount = aTexto(detalle.monto);
                if (detalle.intereses) this.form.interest = aTexto(detalle.intereses);
            }

            // En el celular no se abre el teclado del sistema: el monto se escribe con el propio
            if (!window.matchMedia('(max-width: 1023.98px)').matches) this.$nextTick(() => this.$refs.monto?.focus());
        },

        /** Ingreso de una fuente: su cuenta, su categoría y lo que llega normalmente (si no escribiste otro monto). */
        elegirFuente(f) {
            const antes = (this.catalogo.fuentes ?? []).find((x) => x.id === this.form.income_source_id);
            this.form.income_source_id = f.id;
            if (!f.id) return;
            if (this.catalogo.cuentas.some((c) => c.id === f.account_id)) this.form.account_id = f.account_id;
            if (this.categorias.some((c) => c.id === f.category_id)) this.form.category_id = f.category_id;
            if (f.monto && (!this.form.amount || (antes && aCentavos(this.form.amount) === antes.monto))) this.form.amount = aTexto(f.monto);
            this.error = null;
        },

        cambiarTipo(tipo) {
            this.tipo = tipo;
            this.error = null;
            if (!this.categorias.some((c) => c.id === this.form.category_id)) this.form.category_id = null;
            this.ajustarDestino();
        },

        ajustarDestino() {
            if (this.tipo !== 'transfer') return;
            if (!this.form.to_account_id || this.form.to_account_id === this.form.account_id) {
                this.form.to_account_id = this.catalogo.cuentas.find((c) => c.id !== this.form.account_id)?.id ?? null;
            }
        },

        init() {
            this.$watch('form.account_id', () => this.ajustarDestino());
        },

        async guardar() {
            if (this.guardando) return;
            this.error = null;
            if (!String(this.form.amount).trim()) {
                this.error = 'Escribe el monto.';
                return this.$refs.monto?.focus();
            }
            if (this.conCategoria && !this.form.category_id && !(this.editando && !['expense', 'income'].includes(this.editando.type))) {
                this.error = 'Elige una categoría.';
                return;
            }

            this.guardando = true;
            try {
                let respuesta;
                if (this.tipo === 'transfer') {
                    const cuerpo = {
                        from_account_id: this.form.account_id, to_account_id: this.form.to_account_id,
                        amount: this.form.amount,
                        interest: this.destinoEsDeuda && !this.conSaldoDelBanco ? this.form.interest : null,
                        debt_after: this.conSaldoDelBanco ? this.form.debt_after : null,
                        occurred_on: this.form.occurred_on, note: this.form.note,
                    };
                    respuesta = this.editando
                        ? await api(`${this.urls.transferencias}/${this.editando.grupo}`, 'PUT', cuerpo)
                        : await api(this.urls.transferencias, 'POST', cuerpo);
                } else {
                    const cuerpo = {
                        account_id: this.form.account_id, amount: this.form.amount, category_id: this.form.category_id,
                        occurred_on: this.form.occurred_on, note: this.form.note,
                    };
                    respuesta = this.editando
                        ? await api(`${this.urls.movimientos}/${this.editando.id}`, 'PUT', cuerpo)
                        : await api(this.urls.movimientos, 'POST', {
                            ...cuerpo, type: this.tipo, ...(this.tipo === 'income' && this.form.income_source_id ? { income_source_id: this.form.income_source_id } : {}),
                        });
                }

                escribir(ULTIMA_CUENTA, String(this.form.account_id));
                window.cerrarHoja('captura-dinero');
                if (respuesta.repartir) {
                    // Ingreso con reparto: se abre la hoja para aprobarlo en Ingresos
                    avisoTrasRecargar(respuesta.mensaje, null, respuesta.repartir);
                } else if (enFinanzas()) {
                    avisoTrasRecargar(respuesta.mensaje);
                } else {
                    this.catalogo.cuentas = this.catalogo.cuentas.map((c) => (c.id === respuesta.cuenta?.id ? { ...c, saldo: respuesta.cuenta.saldo } : c));
                    window.aviso(respuesta.mensaje);
                }
            } catch (e) {
                this.error = e.message;
            } finally {
                this.guardando = false;
            }
        },

        async borrar() {
            if (!this.editando) return;
            if (!this.confirmarBorrar) {
                this.confirmarBorrar = true;
                setTimeout(() => (this.confirmarBorrar = false), 4000);
                return;
            }
            this.guardando = true;
            try {
                const respuesta = this.editando.grupo
                    ? await api(`${this.urls.transferencias}/${this.editando.grupo}`, 'DELETE')
                    : await api(`${this.urls.movimientos}/${this.editando.id}`, 'DELETE');
                window.cerrarHoja('captura-dinero');
                avisoTrasRecargar(respuesta.mensaje, respuesta.deshacer);
            } catch (e) {
                this.error = e.message;
            } finally {
                this.guardando = false;
            }
        },
    };
}

/** Formulario de cuenta (crear o editar): muestra los campos según el tipo. */
export function cuentaForm(inicial = {}) {
    return {
        kind: inicial.kind ?? 'bank',
        get esTarjeta() {
            return this.kind === 'credit_card';
        },
        get esCredito() {
            return this.kind === 'loan';
        },
        get esDeuda() {
            return this.esTarjeta || this.esCredito;
        },
    };
}

/**
 * Simulador de un crédito: cuánto te ahorras abonando de más una vez o en cada pago. Pide el cálculo al servidor
 * (el mismo de la tabla de pagos) al dejar de escribir.
 */
export function simuladorCredito(url) {
    return {
        extra: '1000',
        modo: 'una',
        resultado: null,
        error: null,
        cargando: false,
        espera: null,

        init() {
            this.calcular();
            this.$watch('extra', () => this.programar());
            this.$watch('modo', () => this.calcular());
        },

        programar() {
            clearTimeout(this.espera);
            this.espera = setTimeout(() => this.calcular(), 400);
        },

        async calcular() {
            this.error = null;
            if (aCentavos(this.extra) === null || aCentavos(this.extra) <= 0) {
                this.resultado = null;
                return;
            }
            this.cargando = true;
            try {
                this.resultado = await api(`${url}?${new URLSearchParams({ extra: this.extra, modo: this.modo })}`);
            } catch (e) {
                this.error = e.message;
                this.resultado = null;
            } finally {
                this.cargando = false;
            }
        },

        dinero: (centavos) => dinero(centavos),

        mes(fecha) {
            if (!fecha) return '—';
            const texto = new Date(`${fecha}T12:00:00`).toLocaleDateString('es-MX', { month: 'long', year: 'numeric' });
            return texto.charAt(0).toUpperCase() + texto.slice(1);
        },
    };
}

/** Organizar cuentas (celular): orden de la pila de Finanzas y ocultar. Optimista con reversión y aviso. */
export function organizarCuentas(cuentas, rutas, activo = false) {
    const aviso = (texto) => window.Alpine.store('aviso').mostrar(texto);
    return {
        cuentas,
        activo,

        async mover(i, dir) {
            const j = i + dir;
            if (j < 0 || j >= this.cuentas.length) return;
            const antes = [...this.cuentas];
            [this.cuentas[i], this.cuentas[j]] = [this.cuentas[j], this.cuentas[i]];
            try {
                await window.api(rutas.orden, 'PUT', { ids: this.cuentas.map((c) => c.id) });
            } catch (e) {
                this.cuentas = antes;
                aviso(e.message);
            }
        },

        async ocultar(c) {
            c.oculta = !c.oculta;
            try {
                const r = await window.api(`${rutas.base}/${c.id}/visible`, 'PATCH', { hidden: c.oculta });
                aviso(r.mensaje);
            } catch (e) {
                c.oculta = !c.oculta;
                aviso(e.message);
            }
        },
    };
}
