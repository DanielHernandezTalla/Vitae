// Favoritos del usuario (pantallas con estrella): Alpine.store('favoritos'), compartido por el menú lateral,
// el buscador y los accesos directos del home. Se guardan en la base (tabla pantallas_favoritas, rutas home.favoritos*).
// Las URL, el usuario y los ids ya marcados vienen en <meta name="gsk-favoritos|gsk-usuario|gsk-favoritos-ids"> del
// layout; sin ellos (login, layouts viejos) el store queda vacío y no hace peticiones.
//
// Las estrellas usan los ids del servidor (sin petición). La lista completa (nombre, url, módulo…) solo se pide
// cuando algo la muestra: home, panel de Inicio o buscador, llamando a $store.favoritos.cargar().
document.addEventListener('alpine:init', () => {
    const meta = n => document.querySelector(`meta[name="${n}"]`)?.content || '';
    const base = meta('gsk-favoritos');
    const usuario = meta('gsk-usuario');
    // Accesos directos que antes se guardaban en el navegador: se pasan a la base una sola vez
    const claveVieja = 'gsk:accesos:' + usuario;

    const pedir = async (url, opciones = {}) => {
        const resp = await fetch(url, {
            credentials: 'same-origin',
            ...opciones,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': meta('csrf-token'),
                ...(opciones.headers || {}),
            },
        });
        const datos = await resp.json().catch(() => null);
        // Mensaje del servidor solo en errores esperados (403/422); un 500 nunca muestra el texto de la excepción
        if (!resp.ok) {
            throw new Error((resp.status < 500 && datos?.message) || 'No se pudo guardar el favorito. Intenta de nuevo.');
        }
        return datos;
    };

    const viejos = () => {
        try {
            const v = JSON.parse(localStorage.getItem(claveVieja) || '[]');
            return Array.isArray(v) ? v : [];
        } catch (e) {
            return [];
        }
    };

    let iniciales = [];
    try { iniciales = JSON.parse(meta('gsk-favoritos-ids') || '[]'); } catch (e) { iniciales = []; }

    window.Alpine.store('favoritos', {
        ids: iniciales,
        lista: [],
        cargado: false,
        cargando: false,
        error: false,

        init() {
            // Solo si quedan accesos viejos en el navegador por pasar a la base
            if (base && viejos().length) this.cargar();
        },

        tiene(id) {
            return this.ids.includes(id);
        },

        poner(lista) {
            this.lista = lista;
            this.ids = lista.map(p => p.id);
            this.cargado = true;
        },

        // Pide la lista completa una sola vez (o importa los accesos viejos del navegador)
        async cargar() {
            if (!base || this.cargado || this.cargando) return;
            this.cargando = true;
            try {
                const anteriores = viejos();
                if (anteriores.length) {
                    const cuerpo = new FormData();
                    anteriores.forEach(a => cuerpo.append('ids[]', a.id));
                    this.poner(await pedir(base + '/importar', { method: 'POST', body: cuerpo }));
                    try { localStorage.removeItem(claveVieja); } catch (e) {}
                } else {
                    this.poner(await pedir(base));
                }
                this.error = false;
            } catch (e) {
                this.error = true;
                this.cargado = true;
            } finally {
                this.cargando = false;
            }
        },

        // Pone o quita la estrella. Se ve al instante; si el servidor falla, se regresa como estaba.
        async alternar(pantalla) {
            const antes = { ids: this.ids, lista: this.lista };
            const quitar = this.tiene(pantalla.id);
            this.ids = quitar ? this.ids.filter(id => id !== pantalla.id) : [...this.ids, pantalla.id];
            this.lista = quitar ? this.lista.filter(p => p.id !== pantalla.id) : [...this.lista, pantalla];
            try {
                const datos = await pedir(base + '/' + pantalla.id, { method: 'POST' });
                this.poner(datos.favoritos);
            } catch (e) {
                this.ids = antes.ids;
                this.lista = antes.lista;
                window.showAlert?.('error', e.message);
            }
        },
    });
});
