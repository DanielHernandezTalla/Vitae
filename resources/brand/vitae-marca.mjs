// Marca de Vitae: genera en public/images/brand/ el logo, los íconos de la app, los patrones y las escenas.
// Uso: npm run marca   (después: npm run iconos, que convierte los íconos a PNG y arma el manifest)
//
// Diseño en el canvas "Logo de Vitae" (https://claude.ai/artifact/VouGmAat777ZNcZaafVLzg):
// - Isotipo: el "Anillo del día" (variante A): una pincelada que empieza delgada y engrosa hasta el destello dorado,
//   cierra el 75 % de la vuelta, con un destello chico de acompañante.
// - Logotipo: "Vitae" escrito en Caveat 700 con el destello como punto de la i (componente <x-vitae-logo>).
// - Patrones: Constelación (encabezados), Órbitas (Hoy), Puntos de la semana (estados vacíos) y Escenas
//   (amanecer en el login, noche en los errores).
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const raiz = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const destino = path.join(raiz, 'public/images/brand');

const MARINO = '#1E2A44';
const CLARO = '#E6EBF3';
const ORO = '#E5A93B';

// El destello de Vitae (caja 40 × 40, centro en 18,19, radio ~13)
const DESTELLO = 'M18 6 C19 15 22 18 31 19 C22 20 19 23 18 32 C17 23 14 20 5 19 C14 18 17 15 18 6Z';
const n = (v) => Number(v.toFixed(2));
const destello = (x, y, escala, color, opacidad = 1) =>
    `<path transform="translate(${n(x)} ${n(y)}) scale(${n(escala)}) translate(-18 -19)" d="${DESTELLO}" fill="${color}"${opacidad < 1 ? ` fill-opacity="${opacidad}"` : ''}/>`;

/**
 * Pincelada en arco que engrosa de w0 a w1. Ángulos en grados, desde las 12 y en sentido del reloj.
 * Devuelve el path y el punto del ángulo pedido (para poner el destello en el hueco).
 */
function pincelada({ cx, cy, R, a0, barrido, w0, w1, N = 96 }) {
    const pt = (ang, r) => {
        const rad = (ang * Math.PI) / 180;
        return [cx + r * Math.sin(rad), cy - r * Math.cos(rad)];
    };
    const f = (p) => `${n(p[0])} ${n(p[1])}`;
    const ext = [];
    const int = [];
    for (let i = 0; i <= N; i++) {
        const t = i / N;
        const w = w0 + (w1 - w0) * Math.pow(t, 0.85);
        const ang = a0 + barrido * t;
        ext.push(pt(ang, R + w / 2));
        int.push(pt(ang, R - w / 2));
    }
    let d = `M${f(ext[0])}`;
    for (let i = 1; i <= N; i++) d += ` L${f(ext[i])}`;
    d += ` A${n(w1 / 2)} ${n(w1 / 2)} 0 0 1 ${f(int[N])}`;
    for (let i = N - 1; i >= 0; i--) d += ` L${f(int[i])}`;
    d += ` A${n(w0 / 2)} ${n(w0 / 2)} 0 0 1 ${f(ext[0])} Z`;
    return { d, pt };
}

// Isotipo en una caja de 100 × 100. simple: trazo parejo y un solo destello (favicon y tamaños chicos)
function isotipo({ anillo, oro = ORO, simple = false }) {
    const cierre = 0.75;
    const G = 28;
    const barrido = 360 * cierre;
    const { d, pt } = pincelada({
        cx: 50, cy: 52, R: 27, a0: G + (360 - barrido) / 2, barrido,
        w0: simple ? 9.5 : 2.2, w1: simple ? 9.5 : 11.5,
    });
    const [x, y] = pt(G, 27);
    let svg = `<path d="${d}" fill="${anillo}"/>` + destello(x, y, simple ? 0.95 : 0.8, oro);
    if (!simple) svg += destello(Math.min(90, x + 16), Math.max(9, y - 12), 0.34, oro);
    return svg;
}

const archivo = (viewBox, contenido, titulo) =>
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${viewBox}"${titulo ? ` role="img" aria-label="${titulo}"` : ' aria-hidden="true"'}>\n${contenido}\n</svg>\n`;

// Patrón Constelación (mosaico 140 × 140, fondo transparente)
const constelacion = () =>
    destello(24, 30, 0.54, ORO, 0.5)
    + destello(96, 18, 0.31, CLARO, 0.32)
    + destello(70, 94, 0.23, CLARO, 0.3)
    + destello(120, 106, 0.35, ORO, 0.45)
    + [[52, 58, 1.3], [12, 112, 1.2], [102, 62, 1.1], [38, 128, 1], [130, 40, 1]]
        .map(([x, y, r]) => `<circle cx="${x}" cy="${y}" r="${r}" fill="${CLARO}" fill-opacity=".3"/>`).join('');

// Patrón Puntos de la semana (mosaico 196 × 196: 7 × 7 días, tres son destellos dorados)
function puntos() {
    const dorados = new Set(['2,1', '5,4', '0,6']);
    let svg = '';
    for (let fila = 0; fila < 7; fila++) {
        for (let col = 0; col < 7; col++) {
            const x = 14 + col * 28;
            const y = 14 + fila * 28;
            svg += dorados.has(`${col},${fila}`)
                ? destello(x, y, 0.34, ORO)
                : `<circle cx="${x}" cy="${y}" r="1.7" fill="#C5CFDF"/>`;
        }
    }
    return svg;
}

// Órbitas del encabezado de Hoy (640 × 220): pinceladas alrededor del sol (mañana) o de la luna (noche)
function orbitas(noche) {
    const fondo = noche ? '#172033' : MARINO;
    const cx = 560;
    const cy = noche ? 92 : 200;
    const arcos = [[82, 205, 140, 5, 0.13], [140, 215, 125, 7, 0.09], [205, 225, 110, 9, 0.06]]
        .map(([R, a0, barrido, w1, o]) => `<path d="${pincelada({ cx, cy, R, a0, barrido, w0: 1, w1, N: 70 }).d}" fill="${CLARO}" fill-opacity="${o}"/>`)
        .join('');
    const oro = pincelada({ cx, cy, R: 110, a0: noche ? 235 : 250, barrido: noche ? 70 : 85, w0: 1, w1: 5, N: 60 });
    const fin = oro.pt((noche ? 235 : 250) + (noche ? 70 : 85), 110);
    const astro = noche
        ? `<circle cx="560" cy="92" r="24" fill="${CLARO}"/><circle cx="572" cy="83" r="22" fill="${fondo}"/>` + destello(470, 40, 0.3, CLARO, 0.6)
        : `<circle cx="560" cy="200" r="38" fill="${ORO}"/>`;
    return `<rect width="640" height="220" fill="${fondo}"/>${arcos}${astro}<path d="${oro.d}" fill="${ORO}" fill-opacity=".85"/>` + destello(fin[0], fin[1], 0.6, ORO);
}

// Escenas (800 × 600): amanecer (login) y noche (errores)
function escena(noche) {
    const cielo = noche ? '#1A2440' : MARINO;
    const patron = `<defs><pattern id="cielo" width="140" height="140" patternUnits="userSpaceOnUse">${constelacion()}</pattern></defs>`;
    let medio;
    if (noche) {
        const anillo = pincelada({ cx: 400, cy: 470, R: 170, a0: 300 + (360 - 162) / 2, barrido: 162, w0: 2, w1: 10, N: 120 });
        medio = `<circle cx="590" cy="150" r="46" fill="${CLARO}"/><circle cx="611" cy="136" r="42" fill="${cielo}"/>`
            + `<path d="${anillo.d}" fill="${CLARO}" fill-opacity=".28"/>` + destello(205, 160, 0.9, ORO);
    } else {
        const barrido = 270;
        const anillo = pincelada({ cx: 400, cy: 470, R: 160, a0: 28 + (360 - barrido) / 2, barrido, w0: 3, w1: 19, N: 120 });
        const [x, y] = anillo.pt(28, 160);
        medio = `<path d="${anillo.d}" fill="${CLARO}" fill-opacity=".92"/>`
            + `<circle cx="400" cy="470" r="96" fill="${ORO}"/>`
            + destello(x, y, 1.55, ORO) + destello(x + 44, y - 34, 0.6, ORO);
    }
    const cerros = noche ? ['#111A2C', '#0A0F1B'] : ['#172033', '#0E1422'];
    return patron
        + `<rect width="800" height="600" fill="${cielo}"/><rect width="800" height="470" fill="url(#cielo)"/>`
        + medio
        + `<path d="M0 480 C150 430 290 445 410 480 C550 520 680 470 800 445 V600 H0 Z" fill="${cerros[0]}"/>`
        + `<path d="M0 540 C170 500 320 525 470 550 C610 575 720 545 800 535 V600 H0 Z" fill="${cerros[1]}"/>`;
}

const archivos = {
    // Isotipo suelto: marino sobre fondos claros / claro sobre fondos oscuros
    'vitae-isotipo.svg': archivo('0 0 100 100', isotipo({ anillo: MARINO }), 'Vitae'),
    'vitae-isotipo-claro.svg': archivo('0 0 100 100', isotipo({ anillo: CLARO }), 'Vitae'),
    // Ícono de la app: cuadro marino con esquinas del 22 %
    'vitae-icon.svg': archivo('0 0 100 100', `<rect width="100" height="100" rx="22" fill="${MARINO}"/>${isotipo({ anillo: CLARO })}`, 'Vitae'),
    // Maskable: fondo completo y el símbolo dentro del círculo seguro (80 %)
    'vitae-icon-maskable.svg': archivo('0 0 100 100', `<rect width="100" height="100" fill="${MARINO}"/><g transform="translate(14 13) scale(.72)">${isotipo({ anillo: CLARO })}</g>`, 'Vitae'),
    // Favicon y pestañas: versión simplificada
    'vitae-favicon.svg': archivo('0 0 100 100', `<rect width="100" height="100" rx="22" fill="${MARINO}"/>${isotipo({ anillo: CLARO, simple: true })}`, 'Vitae'),
    // Insignia de notificaciones de Android: solo cuenta la silueta
    'vitae-badge.svg': archivo('0 0 100 100', isotipo({ anillo: '#FFFFFF', oro: '#FFFFFF', simple: true }), 'Vitae'),
    // Patrones (mosaicos para background-image)
    'vitae-constelacion.svg': archivo('0 0 140 140', constelacion()),
    'vitae-puntos.svg': archivo('0 0 196 196', puntos()),
    // Encabezado de Hoy y escenas
    'vitae-orbitas-manana.svg': archivo('0 0 640 220', orbitas(false)),
    'vitae-orbitas-noche.svg': archivo('0 0 640 220', orbitas(true)),
    'vitae-amanecer.svg': archivo('0 0 800 600', escena(false)),
    'vitae-noche.svg': archivo('0 0 800 600', escena(true)),
};

await mkdir(destino, { recursive: true });
for (const [nombre, contenido] of Object.entries(archivos)) {
    await writeFile(path.join(destino, nombre), contenido);
    console.log(`public/images/brand/${nombre}`);
}
