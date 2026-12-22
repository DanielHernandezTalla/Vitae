/**
 * Login (sin Alpine): saludo según la hora del celular, recordar la cuenta de este celular ("Hola, Daniel" y solo la
 * contraseña) y "Entrar con huella" cuando aquí se activó. Ver resources/views/auth/login.blade.php.
 */
import { CUENTA, MARCA_HUELLA, fueCancelado, huellaDisponible, usarLlave } from './vitae/huella';

const $ = (sel) => document.querySelector(sel);
const leer = (clave) => {
    try {
        return JSON.parse(localStorage.getItem(clave) ?? 'null');
    } catch {
        return null;
    }
};

function saludo() {
    const h = new Date().getHours();
    return h < 5 ? 'Buenas noches' : h < 12 ? 'Buenos días' : h < 19 ? 'Buenas tardes' : 'Buenas noches';
}

function iniciar() {
    const raiz = $('[data-login]');
    if (!raiz) return;
    const correo = $('#email');
    const conError = raiz.dataset.error === '1';

    raiz.querySelector('[data-saludo]').textContent = saludo();
    // La app instalada puede quedarse abierta horas: al volver, el saludo y el cielo van con la hora
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) return;
        raiz.querySelector('[data-saludo]').textContent = saludo();
        window.vitaeCielo?.();
    });

    // Cuenta recordada: tu nombre y solo la contraseña (si hubo error con otro correo, se respeta lo escrito)
    const cuenta = leer(CUENTA);
    if (cuenta?.correo && (!conError || correo.value === '' || correo.value === cuenta.correo)) {
        correo.value = cuenta.correo;
        raiz.querySelector('[data-nombre]').textContent = cuenta.nombre?.split(' ')[0] || cuenta.correo;
        raiz.querySelector('[data-inicial]').textContent = (cuenta.nombre || cuenta.correo).trim().charAt(0).toUpperCase();
        raiz.classList.add('con-cuenta');
        if (!conError) $('#password')?.focus({ preventScroll: true });
    }

    raiz.querySelector('[data-otra-cuenta]')?.addEventListener('click', () => {
        localStorage.removeItem(CUENTA);
        localStorage.removeItem(MARCA_HUELLA);
        raiz.classList.remove('con-cuenta', 'con-huella');
        window.vitaeTema?.(null);
        correo.value = '';
        correo.focus();
    });

    // Entrar con huella
    const boton = raiz.querySelector('[data-huella]');
    const aviso = raiz.querySelector('[data-huella-error]');
    if (localStorage.getItem(MARCA_HUELLA)) {
        huellaDisponible().then((si) => si && raiz.classList.add('con-huella'));
    }
    boton?.addEventListener('click', async () => {
        aviso.textContent = '';
        boton.disabled = true;
        const token = document.querySelector('meta[name="csrf-token"]').content;
        const enviar = (url, cuerpo) =>
            fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(cuerpo ?? {}),
            }).then(async (r) => {
                const json = await r.json().catch(() => ({}));
                if (!r.ok) throw new Error(json.errors ? Object.values(json.errors)[0][0] : json.message || 'No se pudo entrar.');
                return json;
            });
        try {
            const opciones = await enviar(boton.dataset.opciones);
            const firma = await usarLlave(opciones);
            const { ir } = await enviar(boton.dataset.entrar, firma);
            window.location.assign(ir);
        } catch (e) {
            if (!fueCancelado(e)) aviso.textContent = e.message || 'No se pudo entrar con la huella.';
            boton.disabled = false;
        }
    });
}

document.addEventListener('DOMContentLoaded', iniciar);
