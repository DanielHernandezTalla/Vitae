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

/** Guarda un aviso para mostrarlo después de recargar (con "Deshacer" opcional, que hace POST a esa URL). */
export function avisoTrasRecargar(texto, deshacer = null) {
    try {
        window.sessionStorage.setItem(AVISO_PENDIENTE, JSON.stringify({ texto, deshacer }));
    } catch {
        // Sin almacenamiento: la recarga va sin aviso
    }
    window.location.reload();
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
                account_id: null, to_account_id: null, amount: '', interest: '', category_id: null,
                occurred_on: this.catalogo.hoy, note: '',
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

            this.$nextTick(() => this.$refs.monto?.focus());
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
                        amount: this.form.amount, interest: this.destinoEsDeuda ? this.form.interest : null,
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
                        : await api(this.urls.movimientos, 'POST', { ...cuerpo, type: this.tipo });
                }

                escribir(ULTIMA_CUENTA, String(this.form.account_id));
                window.cerrarHoja('captura-dinero');
                if (enFinanzas()) {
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
