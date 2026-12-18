// Genera los íconos, favicons y manifests de las apps instalables de ERP MTISS a partir de resources/brand/apps.json.
// Uso: npm run iconos            (todas las apps)
//      npm run iconos -- notas   (solo las que se indiquen)
//
// Cada app queda en public/images/apps/{clave}/ y su manifest en public/apps/{clave}.manifest.json.
// En las vistas se usan con @include('partials.app-head', ['pwa' => clave]) y <x-auth.shell pwa="clave">.
// Ícono: fondo del color de la app, símbolo MTISS blanco arriba a la izquierda e insignia con el glifo abajo a la derecha,
// todo dentro del círculo seguro del 80 % (sirve para "maskable"). Favicon: glifo blanco sobre un hexágono del color.
// Las apps sin glifo (la app principal, Vitae) usan los SVG de public/images/brand que genera vitae-marca.mjs (npm run marca).
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';

const raiz = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const marca = (archivo) => readFile(path.join(raiz, 'public/images/brand', archivo), 'utf8');

const apps = JSON.parse(await readFile(path.join(raiz, 'resources/brand/apps.json'), 'utf8'));
const elegidas = process.argv.slice(2);
for (const clave of elegidas) {
    if (!apps[clave]) throw new Error(`La app "${clave}" no está en apps.json`);
}

// Contenido interno de un SVG (sin la etiqueta <svg> que lo envuelve), para anidarlo con otra posición y tamaño
const interior = (svg) => svg.replace(/^[\s\S]*?<svg[^>]*>/, '').replace(/<\/svg>\s*$/, '');
const simboloBlanco = interior(await marca('mtiss-mark-white.svg'));

// Glifos en una caja de 100 × 100: fg = figura, bg = recortes (el color de lo que queda detrás)
const glifos = {
    chat: (fg, bg) => `<path d="M50 14C28 14 12 28 12 46c0 10 5 19 13 25l-4 15 17-9c4 1 8 2 12 2 22 0 38-14 38-33S72 14 50 14Z" fill="${fg}"/>`
        + [33, 50, 67].map((x) => `<circle cx="${x}" cy="46" r="6" fill="${bg}"/>`).join(''),
    carpeta: (fg, bg) => `<path d="M10 26a6 6 0 0 1 6-6h22l9 9h37a6 6 0 0 1 6 6v43a6 6 0 0 1-6 6H16a6 6 0 0 1-6-6Z" fill="${fg}"/>`
        + `<rect x="10" y="38" width="80" height="6" fill="${bg}"/>`,
    kanban: (fg) => [[12, 14, 22], [12, 40, 22], [12, 66, 20], [39, 14, 22], [39, 40, 22], [66, 14, 22]]
        .map(([x, y, h]) => `<rect x="${x}" y="${y}" width="22" height="${h}" rx="4" fill="${fg}"/>`).join(''),
    nota: (fg, bg) => `<path d="M22 10h40l22 22v54a4 4 0 0 1-4 4H22a4 4 0 0 1-4-4V14a4 4 0 0 1 4-4Z" fill="${fg}"/>`
        + `<path d="M62 8v20a4 4 0 0 0 4 4h20" fill="none" stroke="${bg}" stroke-width="6"/>`
        + [[48, 40], [61, 40], [74, 26]].map(([y, w]) => `<rect x="30" y="${y}" width="${w}" height="6" rx="3" fill="${bg}"/>`).join(''),
};

const svg = (contenido, titulo, lado = 512) =>
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${lado} ${lado}" role="img" aria-label="${titulo}">\n${contenido}\n</svg>\n`;

function icono(app, redondeado) {
    const glifo = glifos[app.glifo];
    if (!glifo) throw new Error(`Glifo desconocido: ${app.glifo}`);
    const capas = `<rect width="512" height="512" fill="${app.color}"/>`
        + `<svg x="60" y="60" width="307" height="307" viewBox="0 0 512 512">${simboloBlanco}</svg>`
        + `<circle cx="350" cy="350" r="82" fill="${app.color}"/><circle cx="350" cy="350" r="66" fill="#FFFFFF"/>`
        + `<g transform="translate(306 306) scale(.88)">${glifo(app.color, '#FFFFFF')}</g>`;
    return svg(redondeado
        ? `<defs><clipPath id="esquinas"><rect width="512" height="512" rx="112"/></clipPath></defs><g clip-path="url(#esquinas)">${capas}</g>`
        : capas, app.nombre);
}

const favicon = (app) => svg(
    `<path d="M50 2 91.6 26V74L50 98 8.4 74V26Z" fill="${app.color}"/>`
    + `<g transform="translate(21 21) scale(.58)">${glifos[app.glifo](('#FFFFFF'), app.color)}</g>`,
    app.nombre, 100);

const png = (fuente, lado, fondo) => {
    let img = sharp(Buffer.from(fuente), { density: Math.max(72, Math.ceil(72 * lado / 100)) }).resize(lado, lado);
    if (fondo) img = img.flatten({ background: fondo });   // el ícono de Apple no admite transparencia
    return img.png({ compressionLevel: 9 }).toBuffer();
};

// .ico con PNG embebidos (Windows Vista en adelante y todos los navegadores actuales)
function ico(pngs) {
    const cabecera = Buffer.alloc(6 + 16 * pngs.length);
    cabecera.writeUInt16LE(0, 0);
    cabecera.writeUInt16LE(1, 2);
    cabecera.writeUInt16LE(pngs.length, 4);
    let desplazamiento = cabecera.length;
    pngs.forEach(({ lado, datos }, i) => {
        const e = 6 + 16 * i;
        cabecera.writeUInt8(lado >= 256 ? 0 : lado, e);
        cabecera.writeUInt8(lado >= 256 ? 0 : lado, e + 1);
        cabecera.writeUInt16LE(1, e + 4);
        cabecera.writeUInt16LE(32, e + 6);
        cabecera.writeUInt32LE(datos.length, e + 8);
        cabecera.writeUInt32LE(desplazamiento, e + 12);
        desplazamiento += datos.length;
    });
    return Buffer.concat([cabecera, ...pngs.map((p) => p.datos)]);
}

function manifest(clave, app) {
    const url = (archivo) => `/images/apps/${clave}/${archivo}?v=${app.version}`;
    return {
        id: app.inicio,
        name: app.nombre,
        short_name: app.corto,
        description: app.descripcion,
        start_url: app.inicio,
        scope: app.alcance,
        display: 'standalone',
        orientation: 'any',
        background_color: app.fondo ?? app.color,   // fondo: color de la app instalada (arranque y barra de navegación de Android)
        // barraDelSistema: sin theme_color, Chrome pinta la barra de navegación de Android con el tema del celular
        // (claro u oscuro); la barra de estado la sigue dando la meta theme-color de cada página.
        ...(app.barraDelSistema ? {} : { theme_color: app.fondo ?? app.tema }),
        lang: 'es',
        dir: 'ltr',
        categories: app.categorias,
        icons: [
            ...[192, 512].map((lado) => ({ src: url(`icon-${lado}.png`), sizes: `${lado}x${lado}`, type: 'image/png', purpose: 'any' })),
            ...[192, 512].map((lado) => ({ src: url(`maskable-${lado}.png`), sizes: `${lado}x${lado}`, type: 'image/png', purpose: 'maskable' })),
            { src: url('icon.svg'), sizes: 'any', type: 'image/svg+xml', purpose: 'any' },
        ],
        prefer_related_applications: false,
    };
}

await mkdir(path.join(raiz, 'public/apps'), { recursive: true });

for (const [clave, app] of Object.entries(apps)) {
    if (elegidas.length && !elegidas.includes(clave)) continue;
    if (app.corto.length > 12) console.warn(`  ${clave}: "${app.corto}" tiene más de 12 caracteres y se cortará bajo el ícono`);

    const fuentes = app.glifo
        ? { redondeado: icono(app, true), completo: icono(app, false), favicon: favicon(app) }
        : { redondeado: await marca('vitae-icon.svg'), completo: await marca('vitae-icon-maskable.svg'), favicon: await marca('vitae-favicon.svg') };

    const carpeta = path.join(raiz, 'public/images/apps', clave);
    await mkdir(carpeta, { recursive: true });
    const escribir = (archivo, datos) => writeFile(path.join(carpeta, archivo), datos);

    await escribir('icon.svg', fuentes.redondeado);
    await escribir('favicon.svg', fuentes.favicon);
    for (const lado of [192, 512]) {
        await escribir(`icon-${lado}.png`, await png(fuentes.redondeado, lado));
        await escribir(`maskable-${lado}.png`, await png(fuentes.completo, lado));
    }
    await escribir('apple-touch-icon.png', await png(fuentes.completo, 180, app.color));
    // Insignia de las notificaciones de Android: solo se usa su silueta (canal alfa), así que va el isotipo de Vitae en blanco
    await escribir('badge-96.png', await png(await marca('vitae-badge.svg'), 96));
    await escribir('favicon-32.png', await png(fuentes.favicon, 32));
    await escribir('favicon.ico', ico(await Promise.all([16, 32, 48].map(async (lado) => ({ lado, datos: await png(fuentes.favicon, lado) })))));

    await writeFile(path.join(raiz, 'public/apps', `${clave}.manifest.json`), JSON.stringify(manifest(clave, app), null, 4) + '\n');
    console.log(`${clave}: public/images/apps/${clave}/ y public/apps/${clave}.manifest.json`);
}
