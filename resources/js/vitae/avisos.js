/**
 * Notificaciones push (Ajustes > Avisos): activar o quitar este celular (Web Push con la llave pública VAPID del
 * servidor), qué tipos manda y a qué hora, y mandar una de prueba. El service worker (public/sw.js) las muestra.
 */
const aClave = (base64) => {
    const relleno = '='.repeat((4 - (base64.length % 4)) % 4);
    const texto = atob((base64 + relleno).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(texto, (c) => c.charCodeAt(0));
};

export function avisosAjustes({ publica, celulares, ajustes, rutas }) {
    const aviso = (texto) => window.Alpine.store('aviso').mostrar(texto);
    return {
        publica,
        celulares,
        a: { ...ajustes },
        soporte: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
        permiso: 'Notification' in window ? Notification.permission : 'denied',
        activo: false,
        ocupado: false,

        async init() {
            if (!this.soporte) return;
            const registro = await navigator.serviceWorker.getRegistration();
            this.activo = !!(await registro?.pushManager.getSubscription());
        },

        async activar() {
            this.ocupado = true;
            try {
                this.permiso = await Notification.requestPermission();
                if (this.permiso !== 'granted') return;
                const registro = await navigator.serviceWorker.ready;
                const suscripcion = (await registro.pushManager.getSubscription())
                    || await registro.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: aClave(this.publica) });
                const r = await window.api(rutas.suscribir, 'POST', suscripcion.toJSON());
                this.activo = true;
                this.celulares = r.celulares;
                aviso(r.mensaje);
            } catch (e) {
                aviso(e.message || 'No se pudieron activar los avisos en este celular.');
            } finally {
                this.ocupado = false;
            }
        },

        async quitar() {
            this.ocupado = true;
            try {
                const registro = await navigator.serviceWorker.getRegistration();
                const suscripcion = await registro?.pushManager.getSubscription();
                if (suscripcion) {
                    const r = await window.api(rutas.desuscribir, 'DELETE', { endpoint: suscripcion.endpoint });
                    await suscripcion.unsubscribe();
                    this.celulares = r.celulares;
                    aviso(r.mensaje);
                }
                this.activo = false;
            } catch (e) {
                aviso(e.message);
            } finally {
                this.ocupado = false;
            }
        },

        async probar() {
            this.ocupado = true;
            try {
                aviso((await window.api(rutas.probar, 'POST')).mensaje);
            } catch (e) {
                aviso(e.message);
            } finally {
                this.ocupado = false;
            }
        },

        async guardar() {
            try {
                aviso((await window.api(rutas.ajustes, 'PUT', this.a)).mensaje);
            } catch (e) {
                aviso(e.message);
            }
        },
    };
}
