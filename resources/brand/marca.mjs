// Genera los archivos de la marca MTISS en public/images/brand a partir del símbolo "S" de MTISS.
// Uso: node resources/brand/marca.mjs    (después: npm run iconos, que arma los íconos de cada app con estos SVG)
//
// El símbolo se trazó a mano sobre el logotipo original (resources/brand/mtiss-logo-original.jpg): una figura de
// 8 lados con dos ranuras en forma de "S". Colores del logotipo: rojo #E5502F sobre grafito #333333.
import { copyFile, mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';

const raiz = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const salida = path.join(raiz, 'public/images/brand');

export const ROJO = '#E5502F';
export const GRAFITO = '#333333';

// Símbolo en su caja original (viewBox 57 20 740 740)
const figura = (color) => `<path fill-rule="evenodd" fill="${color}" d="M432 36 746 212 612 352 650 548 430 745 108 562 295 405 258 207Z`
    + `M443 153 472 170 392 252 415 470 300 563 270 548 385 455 360 236Z`
    + `M562 218 590 236 512 305 545 518 420 628 392 610 510 505 480 292Z"/>`;

// Símbolo dentro de un cuadro de 512 × 512, con margen (escala 0-1 del lado)
const simbolo = (color, escala = 1) => {
    const lado = 512 * escala;
    const m = (512 - lado) / 2;
    return `<svg x="${m}" y="${m}" width="${lado}" height="${lado}" viewBox="57 20 740 740">${figura(color)}</svg>`;
};

const svg = (contenido, titulo = 'MTISS') =>
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" role="img" aria-label="${titulo}">\n${contenido}\n</svg>\n`;

const archivos = {
    // Símbolo rojo sin fondo: sirve sobre grafito (barra lateral, login) y sobre blanco
    'mtiss-mark.svg': svg(simbolo(ROJO)),
    // Símbolo blanco sin fondo: íconos de las apps (iconos.mjs), sello de módulo, insignia de notificaciones
    'mtiss-mark-white.svg': svg(simbolo('#FFFFFF')),
    // Ícono de la app: cuadro grafito redondeado con el símbolo rojo
    'mtiss-icon.svg': svg(`<rect width="512" height="512" rx="112" fill="${GRAFITO}"/>\n${simbolo(ROJO, 0.74)}`),
    // Ícono "maskable" (Android recorta en círculo): el símbolo dentro del 80 % central
    'mtiss-icon-maskable.svg': svg(`<rect width="512" height="512" fill="${GRAFITO}"/>\n${simbolo(ROJO, 0.6)}`),
};

await mkdir(salida, { recursive: true });
for (const [nombre, contenido] of Object.entries(archivos)) {
    await writeFile(path.join(salida, nombre), contenido);
}
// Logotipo completo (símbolo + MTISS + "Mayo - TI Solutions & Services") para el login y reportes
await copyFile(path.join(raiz, 'resources/brand/mtiss-logo-original.jpg'), path.join(salida, 'mtiss-logo.jpg'));
await sharp(path.join(raiz, 'resources/brand/mtiss-logo-original.jpg')).resize({ width: 220 }).jpeg({ quality: 88 })
    .toFile(path.join(salida, 'mtiss-logo-220.jpg'));

console.log('Marca MTISS en public/images/brand:', [...Object.keys(archivos), 'mtiss-logo.jpg', 'mtiss-logo-220.jpg'].join(', '));
