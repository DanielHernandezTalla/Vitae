/**
 * Entrar con huella (llaves de acceso / WebAuthn): pasa las opciones del servidor (binarios en base64url) a
 * navigator.credentials y regresa la respuesta del celular también en base64url. La usan el login y Ajustes.
 */

/** Marca en este celular: aquí se activó la huella (el login muestra el botón). */
export const MARCA_HUELLA = 'vitae:huella';
/** Cuenta que entró por última vez en este celular: { correo, nombre }. */
export const CUENTA = 'vitae:cuenta';

const aBin = (texto) => {
    const base64 = texto.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - (texto.length % 4)) % 4);
    return Uint8Array.from(atob(base64), (c) => c.charCodeAt(0)).buffer;
};

const aTexto = (buffer) => {
    let binario = '';
    new Uint8Array(buffer).forEach((b) => (binario += String.fromCharCode(b)));
    return btoa(binario).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
};

/** ¿Este equipo tiene huella, rostro o PIN para las llaves de acceso? */
export async function huellaDisponible() {
    if (!window.PublicKeyCredential?.isUserVerifyingPlatformAuthenticatorAvailable) return false;
    try {
        return await window.PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
    } catch {
        return false;
    }
}

/** Crea la llave en este celular (pide la huella). */
export async function crearLlave({ publicKey }) {
    publicKey.challenge = aBin(publicKey.challenge);
    publicKey.user.id = aBin(publicKey.user.id);
    publicKey.excludeCredentials = (publicKey.excludeCredentials ?? []).map((c) => ({ ...c, id: aBin(c.id) }));
    const llave = await navigator.credentials.create({ publicKey });
    return {
        clientDataJSON: aTexto(llave.response.clientDataJSON),
        attestationObject: aTexto(llave.response.attestationObject),
    };
}

/** Firma el reto con la llave guardada (pide la huella). */
export async function usarLlave({ publicKey }) {
    publicKey.challenge = aBin(publicKey.challenge);
    publicKey.allowCredentials = (publicKey.allowCredentials ?? []).map((c) => ({ ...c, id: aBin(c.id) }));
    const llave = await navigator.credentials.get({ publicKey });
    return {
        id: aTexto(llave.rawId),
        clientDataJSON: aTexto(llave.response.clientDataJSON),
        authenticatorData: aTexto(llave.response.authenticatorData),
        signature: aTexto(llave.response.signature),
    };
}

/** El usuario canceló o el tiempo se acabó: no es un error que haya que mostrar con alarma. */
export const fueCancelado = (e) => ['NotAllowedError', 'AbortError'].includes(e?.name);

/**
 * Ajustes → Entrar con huella: lista de celulares, activar en este y quitar. La marca local hace que el login de este
 * celular muestre el botón.
 */
export function huellaAjustes(llaves, rutas) {
    const aviso = (texto) => window.Alpine.store('aviso').mostrar(texto);
    return {
        llaves,
        disponible: null,
        activando: false,
        error: '',

        async init() {
            this.disponible = await huellaDisponible();
            if (!this.llaves.length) localStorage.removeItem(MARCA_HUELLA);
        },

        nombreSugerido() {
            const ua = navigator.userAgent;
            const modelo = ua.match(/Android [\d.]+; ([^;)]+?)(?: Build|\))/)?.[1];
            if (modelo && modelo !== 'K') return modelo.trim().slice(0, 60);
            if (/Android/.test(ua)) return 'Celular Android';
            if (/iPhone/.test(ua)) return 'iPhone';
            return /Windows/.test(ua) ? 'Computadora Windows' : 'Este equipo';
        },

        async activar() {
            this.error = '';
            this.activando = true;
            try {
                const opciones = await window.api(rutas.opciones, 'POST');
                const llave = await crearLlave(opciones);
                const r = await window.api(rutas.guardar, 'POST', { ...llave, name: this.nombreSugerido() });
                this.llaves.unshift(r.llave);
                localStorage.setItem(MARCA_HUELLA, '1');
                aviso(r.mensaje);
            } catch (e) {
                if (e?.name === 'InvalidStateError') this.error = 'La huella ya está activada en este celular.';
                else if (!fueCancelado(e)) this.error = e.message || 'No se pudo activar la huella.';
            } finally {
                this.activando = false;
            }
        },

        async quitar(llave) {
            if (!window.confirm(`¿Quitar la huella de ${llave.nombre}? Ahí tendrás que entrar con tu contraseña.`)) return;
            const antes = [...this.llaves];
            this.llaves = this.llaves.filter((l) => l.id !== llave.id);
            try {
                const r = await window.api(`${rutas.base}/${llave.id}`, 'DELETE');
                if (!this.llaves.length) localStorage.removeItem(MARCA_HUELLA);
                aviso(r.mensaje);
            } catch (e) {
                this.llaves = antes;
                aviso(e.message);
            }
        },

        fecha(iso) {
            return iso ? new Date(iso).toLocaleDateString('es-MX', { day: 'numeric', month: 'short', year: 'numeric' }) : null;
        },
    };
}
