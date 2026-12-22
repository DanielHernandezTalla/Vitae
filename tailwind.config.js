const defaultColors = require("tailwindcss/colors");
const defaultTheme = require("tailwindcss/defaultTheme");

// Tonos que ponía el flowbite.min.css del CDN (cargado después de app.css, así que ganaba).
// Ya no se carga el CDN: se fijan aquí para que la interfaz conserve exactamente los mismos colores.
// Los tonos que no aparecen se quedan con el valor por defecto de Tailwind.
// Acento MTISS (prototipo ERP MTISS V1): 600 = botones y activo, 500 = color del logotipo, 50/100 = fondos suaves
// Vitae: el acento de las pantallas heredadas (Core) pasa del rojo MTISS al azul marino de Vitae (600 = ink #1E2A44).
// Así botones, activos y enlaces de la administración quedan en la misma familia que la app.
const acentoMtiss = { 50: "#f3f5f9", 100: "#e1e7f0", 200: "#c5cfdf", 300: "#9eadc6", 400: "#6f82a3", 500: "#3b4d70", 600: "#1e2a44", 700: "#172033", 800: "#121a2b", 900: "#0e1422", 950: "#080c15" };

// Tokens de Vitae (docs/diseno-visual.md): variables CSS en resources/css/app.css, que cambian con la clase "dark".
// Se declaran como canales RGB para que funcione la opacidad (bg-gold/20).
const token = (nombre) => "rgb(var(--v-" + nombre + ") / <alpha-value>)";
const tokensVitae = Object.fromEntries(["ink", "muted", "canvas", "surface", "soft", "gold", "gain", "loss", "linea", "borde", "azul", "boton"].map((n) => [n, token(n)]));

const tonosFlowbite = {
    red: { 50: "#fdf2f2", 100: "#fde8e8", 200: "#fbd5d5", 300: "#f8b4b4", 400: "#f98080", 500: "#f05252", 600: "#e02424", 700: "#c81e1e", 800: "#9b1c1c", 900: "#771d1d" },
    orange: { 50: "#fff8f1", 100: "#feecdc", 300: "#fdba8c", 500: "#ff5a1f", 600: "#d03801", 800: "#8a2c0d" },
    yellow: { 50: "#fdfdea", 100: "#fdf6b2", 200: "#fce96a", 300: "#faca15", 400: "#e3a008", 500: "#c27803", 600: "#9f580a", 700: "#8e4b10", 800: "#723b13", 900: "#633112" },
    green: { 50: "#f3faf7", 100: "#def7ec", 200: "#bcf0da", 300: "#84e1bc", 400: "#31c48d", 500: "#0e9f6e", 600: "#057a55", 700: "#046c4e", 800: "#03543f", 900: "#014737" },
    teal: { 50: "#edfafa", 100: "#d5f5f6", 500: "#0694a2", 600: "#047481" },
    blue: { 50: "#ebf5ff", 100: "#e1effe", 200: "#c3ddfd", 300: "#a4cafe", 400: "#76a9fa", 500: "#3f83f8", 600: "#1c64f2", 700: "#1a56db", 800: "#1e429f", 900: "#233876" },
    // Identidad MTISS: "indigo" es el color de acento de toda la interfaz (rojo MTISS #c93c1e en 600). Ver también "mtiss".
    indigo: acentoMtiss,
    purple: { 50: "#f6f5ff", 100: "#edebfe", 200: "#dcd7fe", 300: "#cabffd", 400: "#ac94fa", 500: "#9061f9", 600: "#7e3af2", 700: "#6c2bd9", 800: "#5521b5", 900: "#4a1d96" },
    pink: { 100: "#fce8f3", 200: "#fad1e8", 300: "#f8b4d9", 400: "#f17eb8", 500: "#e74694", 600: "#d61f69", 700: "#bf125d", 800: "#99154b", 900: "#751a3d" },
};
const paletasFlowbite = Object.fromEntries(
    Object.entries(tonosFlowbite).map(([nombre, tonos]) => [nombre, { ...defaultColors[nombre], ...tonos }])
);

const grafito = { 50: "#f3f5f9", 100: "#e1e7f0", 200: "#c5cfdf", 300: "#98a3b8", 400: "#6f7d96", 500: "#4a5875", 600: "#34405a", 700: "#243049", 800: "#1e2a44", 900: "#172033", 950: "#0e1422" };

// ===== Administración (Core) con el estilo de Vitae =====
// Sus vistas usan tonos fijos (gray, indigo, emerald…). Texto, fondo y borde leen una variable con el tono de siempre como
// respaldo; dentro de .v-admin (layout de administración, buscador, avisos) el acento es el azul de Vitae y con .dark los
// tonos se invierten. Fuera de .v-admin no cambia nada.
const canales = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
const mezcla = (hex, parte, base = [28, 28, 30]) => canales(hex).map((c, i) => Math.round(c * parte + base[i] * (1 - parte))).join(" ");
const paletas = { ...paletasFlowbite, slate: defaultColors.slate, gray: defaultColors.gray, amber: defaultColors.amber, emerald: defaultColors.emerald, cyan: defaultColors.cyan, sky: defaultColors.sky, violet: defaultColors.violet, fuchsia: defaultColors.fuchsia, rose: defaultColors.rose, grafito };
const ACENTOS = ["indigo", "mtiss", "kowi"];
const GRISES = ["gray", "slate", "grafito"];
const COLORES = Object.keys(paletas).filter((c) => !ACENTOS.includes(c) && !GRISES.includes(c));
const familia = (c) => (ACENTOS.includes(c) ? "acento" : GRISES.includes(c) ? "gris" : c);
// tipo: t (texto), b (fondo), l (borde y anillo)
const conVariable = (tipo, tonos) => Object.fromEntries([...ACENTOS, ...GRISES, ...COLORES].map((c) => {
    const paleta = ACENTOS.includes(c) ? acentoMtiss : paletas[c];
    return [c, Object.fromEntries(Object.entries(paleta).filter(([n]) => ACENTOS.includes(c) || tonos.includes(Number(n))).map(([n, hex]) => {
        const fijo = canales(hex).join(" ");
        const respaldo = ACENTOS.includes(c) ? "var(--a-" + n + ", " + fijo + ")" : fijo;
        return [n, "rgb(" + (tonos.includes(Number(n)) ? "var(--" + tipo + "-" + familia(c) + "-" + n + ", " + respaldo + ")" : respaldo) + " / <alpha-value>)"];
    }))];
}));
const TONOS_TEXTO = [300, 400, 500, 600, 700, 800, 900], TONOS_FONDO = [50, 100, 200, 300], TONOS_BORDE = [50, 100, 200, 300, 400];
const AZUL = { 50: "#eef3fc", 100: "#dce7fa", 200: "#bed1f5", 300: "#96b3ec", 400: "#608bdd", 500: "#3e71d3", 600: "#2b62c9", 700: "#2352ac", 800: "#1d438e", 900: "#183672" };
const adminClaro = Object.fromEntries(Object.entries(AZUL).map(([n, hex]) => ["--a-" + n, canales(hex).join(" ")]));
const adminOscuro = { "--b-blanco": "28 28 30", "--a-600": "47 107 219", "--a-700": "40 92 190" };
Object.entries({ 300: "90 90 96", 400: "142 142 150", 500: "174 174 182", 600: "196 196 203", 700: "218 218 223", 800: "232 232 237", 900: "244 244 246" }).forEach(([n, v]) => (adminOscuro["--t-gris-" + n] = v));
Object.entries({ 50: "36 36 39", 100: "46 46 50", 200: "58 58 63", 300: "72 72 78" }).forEach(([n, v]) => (adminOscuro["--b-gris-" + n] = v));
Object.entries({ 50: "44 44 48", 100: "50 50 54", 200: "64 64 69", 300: "76 76 82", 400: "110 110 118" }).forEach(([n, v]) => (adminOscuro["--l-gris-" + n] = v));
["acento", ...COLORES].forEach((c) => {
    const [claro, medio] = c === "acento" ? ["#82abff", "#608bdd"] : [paletas[c][300] || defaultColors[c][300], paletas[c][500]];
    [500, 600, 700, 800, 900].forEach((n) => (adminOscuro["--t-" + c + "-" + n] = canales(claro).join(" ")));
    Object.entries({ 50: 0.14, 100: 0.22, 200: 0.32 }).forEach(([n, parte]) => (adminOscuro["--b-" + c + "-" + n] = mezcla(medio, parte)));
    Object.entries({ 50: 0.2, 100: 0.28, 200: 0.38, 300: 0.5 }).forEach(([n, parte]) => (adminOscuro["--l-" + c + "-" + n] = mezcla(medio, parte)));
});
const bordes = conVariable("l", TONOS_BORDE);
const blanco = "rgb(var(--b-blanco, 255 255 255) / <alpha-value>)";

module.exports = {
    // Modo oscuro por clase: el layout pone "dark" en <html> según Ajustes (Automático / Claro / Oscuro)
    darkMode: "class",
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.vue",
        "./Modules/**/*.blade.php",
        "./Modules/**/*.php",
        "./public/app/**/*.js",
        "./node_modules/flowbite/**/*.js",
    ],
    safelist: [
        // ===== GRADIENTES from-* =====
        "from-slate-400",
        "from-gray-400",
        "from-zinc-400",
        "from-neutral-400",
        "from-stone-400",
        "from-red-400",
        "from-orange-400",
        "from-amber-400",
        "from-yellow-400",
        "from-lime-400",
        "from-green-400",
        "from-emerald-400",
        "from-teal-400",
        "from-cyan-400",
        "from-sky-400",
        "from-blue-400",
        "from-indigo-400",
        "from-violet-400",
        "from-purple-400",
        "from-fuchsia-400",
        "from-pink-400",
        "from-rose-400",

        // ===== GRADIENTES to-* =====
        "to-slate-400",
        "to-gray-400",
        "to-zinc-400",
        "to-neutral-400",
        "to-stone-400",
        "to-red-400",
        "to-orange-400",
        "to-amber-400",
        "to-yellow-400",
        "to-lime-400",
        "to-green-400",
        "to-emerald-400",
        "to-teal-400",
        "to-cyan-400",
        "to-sky-400",
        "to-blue-400",
        "to-indigo-400",
        "to-violet-400",
        "to-purple-400",
        "to-fuchsia-400",
        "to-pink-400",
        "to-rose-400",

        // ===== FONDOS bg-* =====
        "bg-slate-400",
        "bg-gray-400",
        "bg-zinc-400",
        "bg-neutral-400",
        "bg-stone-400",
        "bg-red-400",
        "bg-orange-400",
        "bg-amber-400",
        "bg-yellow-400",
        "bg-lime-400",
        "bg-green-400",
        "bg-emerald-400",
        "bg-teal-400",
        "bg-cyan-400",
        "bg-sky-400",
        "bg-blue-400",
        "bg-indigo-400",
        "bg-violet-400",
        "bg-purple-400",
        "bg-fuchsia-400",
        "bg-pink-400",
        "bg-rose-400",

        "bg-slate-500",
        "bg-gray-500",
        "bg-zinc-500",
        "bg-neutral-500",
        "bg-stone-500",
        "bg-red-500",
        "bg-orange-500",
        "bg-amber-500",
        "bg-yellow-500",
        "bg-lime-500",
        "bg-green-500",
        "bg-emerald-500",
        "bg-teal-500",
        "bg-cyan-500",
        "bg-sky-500",
        "bg-blue-500",
        "bg-indigo-500",
        "bg-violet-500",
        "bg-purple-500",
        "bg-fuchsia-500",
        "bg-pink-500",
        "bg-rose-500",

        // ===== TEXTOS text-* =====
        "text-slate-400",
        "text-gray-400",
        "text-zinc-400",
        "text-neutral-400",
        "text-stone-400",
        "text-red-400",
        "text-orange-400",
        "text-amber-400",
        "text-yellow-400",
        "text-lime-400",
        "text-green-400",
        "text-emerald-400",
        "text-teal-400",
        "text-cyan-400",
        "text-sky-400",
        "text-blue-400",
        "text-indigo-400",
        "text-violet-400",
        "text-purple-400",
        "text-fuchsia-400",
        "text-pink-400",
        "text-rose-400",

        // ===== BORDES border-* =====
        "border-slate-200",
        "border-gray-200",
        "border-zinc-200",
        "border-neutral-200",
        "border-stone-200",
        "border-red-200",
        "border-orange-200",
        "border-amber-200",
        "border-yellow-200",
        "border-lime-200",
        "border-green-200",
        "border-emerald-200",
        "border-teal-200",
        "border-cyan-200",
        "border-sky-200",
        "border-blue-200",
        "border-indigo-200",
        "border-violet-200",
        "border-purple-200",
        "border-fuchsia-200",
        "border-pink-200",
        "border-rose-200",

        // ===== HOVER hover:bg-* =====
        "hover:bg-slate-50",
        "hover:bg-gray-50",
        "hover:bg-zinc-50",
        "hover:bg-neutral-50",
        "hover:bg-stone-50",
        "hover:bg-red-50",
        "hover:bg-orange-50",
        "hover:bg-amber-50",
        "hover:bg-yellow-50",
        "hover:bg-lime-50",
        "hover:bg-green-50",
        "hover:bg-emerald-50",
        "hover:bg-teal-50",
        "hover:bg-cyan-50",
        "hover:bg-sky-50",
        "hover:bg-blue-50",
        "hover:bg-indigo-50",
        "hover:bg-violet-50",
        "hover:bg-purple-50",
        "hover:bg-fuchsia-50",
        "hover:bg-pink-50",
        "hover:bg-rose-50",

        // ===== bg-*-50 (base) =====
        "bg-red-50",
        "bg-emerald-50",
        "bg-indigo-50",

        // ===== HOVER hover:border-* =====
        "hover:border-slate-200",
        "hover:border-gray-200",
        "hover:border-zinc-200",
        "hover:border-neutral-200",
        "hover:border-stone-200",
        "hover:border-red-200",
        "hover:border-orange-200",
        "hover:border-amber-200",
        "hover:border-yellow-200",
        "hover:border-lime-200",
        "hover:border-green-200",
        "hover:border-emerald-200",
        "hover:border-teal-200",
        "hover:border-cyan-200",
        "hover:border-sky-200",
        "hover:border-blue-200",
        "hover:border-indigo-200",
        "hover:border-violet-200",
        "hover:border-purple-200",
        "hover:border-fuchsia-200",
        "hover:border-pink-200",
        "hover:border-rose-200",

        // ===== SOMBRAS shadow-* =====
        "shadow-slate-100/50",
        "shadow-gray-100/50",
        "shadow-zinc-100/50",
        "shadow-neutral-100/50",
        "shadow-stone-100/50",
        "shadow-red-100/50",
        "shadow-orange-100/50",
        "shadow-amber-100/50",
        "shadow-yellow-100/50",
        "shadow-lime-100/50",
        "shadow-green-100/50",
        "shadow-emerald-100/50",
        "shadow-teal-100/50",
        "shadow-cyan-100/50",
        "shadow-sky-100/50",
        "shadow-blue-100/50",
        "shadow-indigo-100/50",
        "shadow-violet-100/50",
        "shadow-purple-100/50",
        "shadow-fuchsia-100/50",
        "shadow-pink-100/50",
        "shadow-rose-100/50",

        // ===== CLASES DE GRADIENTE =====
        "bg-gradient-to-r",
        "bg-gradient-to-l",
        "bg-gradient-to-b",
        "bg-gradient-to-t",
        "bg-gradient-to-br",
        "bg-gradient-to-bl",
        "bg-gradient-to-tr",
        "bg-gradient-to-tl",

        // ===== UTILIDADES RESPONSIVE / FOCUS =====
        "sm:grid-cols-2",
        "sm:col-span-2",
        "md:grid-cols-2",
        "md:grid-cols-3",
        "lg:grid-cols-2",
        "lg:grid-cols-3",
        "lg:grid-cols-4",
        "lg:col-span-1",
        "lg:col-span-3",
        "lg:col-span-4",
        "lg:sticky",
        "lg:top-4",
        "xl:grid-cols-2",
        "xl:grid-cols-3",
        "xl:grid-cols-4",
        "xl:grid-cols-6",
        "focus:ring-indigo-200",
        "focus:border-indigo-400",
        "hover:bg-indigo-50",
        "hover:bg-rose-50",
        "from-slate-800",
        "via-slate-900",
        "to-gray-900",
        "text-indigo-300",
        "border-white/15",
        "bg-white/5",
        "hover:bg-white/10",

        // ===== GRADIENTES DEL HOME (from/to por modulo) =====
        "from-slate-900", "to-indigo-950",
        "from-slate-500", "to-slate-700",
        "from-gray-500", "to-gray-700",
        "from-red-500", "to-rose-700",
        "from-orange-500", "to-amber-600",
        "from-amber-400", "to-orange-500",
        "from-yellow-400", "to-amber-500",
        "from-lime-500", "to-green-600",
        "from-green-500", "to-emerald-600",
        "from-emerald-500", "to-teal-600",
        "from-teal-500", "to-cyan-600",
        "from-cyan-500", "to-sky-600",
        "from-sky-500", "to-blue-600",
        "from-blue-500", "to-indigo-600",
        "from-indigo-500", "to-violet-600",
        "from-violet-500", "to-purple-600",
        "from-purple-500", "to-fuchsia-600",
        "from-fuchsia-500", "to-pink-600",
        "from-pink-500", "to-rose-600",
        "from-rose-500", "to-red-600",
        "from-amber-700", "to-amber-900",

        // Colores guardados en BD (modulos.color, categorías, pantallas) que las vistas arman como
        // bg-{color}-500 / bg-{color}-100 / text-{color}-600 (Roles y permisos, Módulos)
        {
            pattern: /^(bg|text)-(slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose)-(100|500|600)$/,
        },
    ],
    theme: {
        extend: {
            colors: {
                ...paletasFlowbite,
                ...tokensVitae,
                // Familia MTISS: acento (= indigo) y grafito de la barra lateral y encabezados
                mtiss: acentoMtiss,
                // "kowi" era el naranja de GSK; en MTISS es el mismo acento (las clases kowi-* siguen funcionando)
                kowi: acentoMtiss,
                grafito,
            },
            textColor: conVariable("t", TONOS_TEXTO),
            backgroundColor: { ...conVariable("b", TONOS_FONDO), white: blanco },
            borderColor: bordes,
            divideColor: bordes,
            ringColor: bordes,
            // Tipografías MTISS (desde npm, sin CDN; se importan en resources/css/app.css):
            // Public Sans = texto, Archivo = títulos y marca, JetBrains Mono = folios, cuentas y RFC
            // Tipografías de Vitae desde npm (sin CDN; se importan en resources/css/app.css):
            // Nunito Sans = texto y cifras, Barlow Condensed = títulos y etiquetas, Caveat = toque a mano (solo saludo y frase)
            fontFamily: {
                // Con variables: en el celular las dos son Inter (Diseño móvil, resources/css/app.css)
                sans: ['var(--fuente-texto)', ...defaultTheme.fontFamily.sans],
                titulo: ['var(--fuente-titulo)', ...defaultTheme.fontFamily.sans],
                mano: ['Caveat', "cursive"],
                mono: ['"JetBrains Mono Variable"', ...defaultTheme.fontFamily.mono],
            },
        },
    },
    plugins: [
        require("flowbite/plugin"),
        ({ addBase }) => addBase({
            ".v-admin": adminClaro,
            ".dark .v-admin": adminOscuro,
            // Los estilos base de Flowbite pintan los campos de blanco con borde gris, y los bordes sin color son gris claro
            ":where(.dark .v-admin *)": { borderColor: "rgb(64 64 69)" },
            ":where(.dark .v-admin) :is([type='text'], [type='email'], [type='number'], [type='password'], [type='search'], [type='tel'], [type='date'], select, textarea)": { backgroundColor: "rgb(44 44 48)", borderColor: "rgb(72 72 78)", color: "rgb(244 244 246)" },
            ":where(.dark .v-admin) :is([type='checkbox'], [type='radio']):where(:not(:checked))": { backgroundColor: "rgb(44 44 48)", borderColor: "rgb(110 110 118)" },
        }),
    ],
};
