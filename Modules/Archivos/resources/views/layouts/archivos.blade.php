{{--
    Layout exclusivo de MTISS Archivos (subdominio ARCHIVOS_DOMAIN): sin topbar ni menú de GSK.
    Es la PWA "MTISS Archivos": partials.app-head con pwa=archivos pone sus íconos y manifest (resources/brand/apps.json).
    No incluye partials.favicon porque ese registra la PWA de GSK.
--}}
<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MTISS Archivos')</title>

    @include('partials.app-head', ['pwa' => 'archivos'])

    @vite(['vendor/twbs/bootstrap-icons/font/bootstrap-icons.css', 'resources/css/app.css', 'resources/js/app.js'])
    @stack('vite')

    <style>
        /* Fuente del sistema (sin descargas externas) */
        body { font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; }
        [x-cloak] { display: none !important; }

        /* Barras de desplazamiento discretas */
        .scroll-fino { scrollbar-width: thin; scrollbar-color: rgb(0 0 0 / .18) transparent; }
        .scroll-fino::-webkit-scrollbar { width: 6px; height: 6px; }
        .scroll-fino::-webkit-scrollbar-thumb { background: rgb(0 0 0 / .18); border-radius: 9999px; }

        /* Moneda que cae en la alcancía mientras se sube algo */
        @keyframes alcancia-moneda { 0% { transform: translateY(-8px); opacity: 0 } 35% { opacity: 1 } 80% { transform: translateY(7px); opacity: 1 } 100% { transform: translateY(9px); opacity: 0 } }
        .alcancia-moneda { animation: alcancia-moneda 1.1s ease-in infinite; }
        /* Barra de subida en tono moneda */
        .barra-moneda { background: repeating-linear-gradient(90deg, #FAC775 0 8px, #EF9F27 8px 10px); }
        @media (prefers-reduced-motion: reduce) { .alcancia-moneda { animation: none; } }
    </style>
    @stack('styles')
</head>
<body class="h-full bg-stone-100 text-gray-800 antialiased">
    @yield('content')

    <script>
        // Mostrar / ocultar contraseña: <button data-toggle-password="idDelInput">
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-toggle-password]');
            if (!btn) return;
            const input = document.getElementById(btn.dataset.togglePassword);
            if (!input) return;
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            btn.querySelector('[data-eye]')?.classList.toggle('hidden', !visible);
            btn.querySelector('[data-eye-off]')?.classList.toggle('hidden', visible);
            btn.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
        });
    </script>
    @stack('scripts')
</body>
</html>
