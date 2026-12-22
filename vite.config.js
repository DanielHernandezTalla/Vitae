import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "vendor/twbs/bootstrap-icons/font/bootstrap-icons.css",
                "resources/css/app.css",
                "resources/css/cielo.css",
                "resources/sass/app.scss",
                "resources/css/layout.css",
                "resources/css/tables.css",
                "resources/css/dashboard.css",
                "resources/css/calendar.css",
                "resources/js/app.js",
                "resources/js/login.js",
                "resources/js/apexcharts.js",
                "resources/css/flatpickr.css",
                "resources/js/flatpickr.js",
            ],
            refresh: true,
        }),
    ],
    // Bootstrap 5 y la API "legacy" de Sass que usa Vite 4 generan cientos de avisos de deprecación (no son errores)
    css: {
        preprocessorOptions: {
            scss: {
                quietDeps: true,
                silenceDeprecations: ["legacy-js-api", "import", "global-builtin", "color-functions", "if-function"],
            },
        },
    },
    // apexcharts pesa ~540 kB y solo se carga en las pantallas con gráficas
    build: {
        chunkSizeWarningLimit: 600,
    },
    // build: {
    //     rollupOptions: {
    //         input: {
    //             flowbite: "node_modules/flowbite/dist/flowbite.min.js",
    //         },
    //     },
    // },
});
