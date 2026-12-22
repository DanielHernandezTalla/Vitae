<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-tema="auto">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', 'Iniciar sesión') · {{ config('app.name', 'Vitae') }}</title>

    @include('partials.favicon')

    {{-- Modo oscuro antes de pintar: el tema de la cuenta recordada en este celular (Ajustes → Apariencia) o el del sistema.
         window.vitaeTema(null) vuelve al del sistema ("Usar otra cuenta"). --}}
    <script>
        (function() {
            var sistema = window.matchMedia('(prefers-color-scheme: dark)');
            var tema = 'auto';
            try { tema = (JSON.parse(localStorage.getItem('vitae:cuenta') || 'null') || {}).tema || 'auto'; } catch (e) {}
            var aplicar = function() {
                document.documentElement.classList.toggle('dark', tema === 'dark' || (tema === 'auto' && sistema.matches));
            };
            window.vitaeTema = function(nuevo) { tema = nuevo || 'auto'; aplicar(); };
            aplicar();
            sistema.addEventListener('change', aplicar);
        })();
    </script>

    {{-- Cielo del login (x-auth.cielo) según la hora de este aparato, también antes de pintar. El sol recorre el anillo de
         5:00 a 19:00 y la luna de 19:00 a 5:00, las mismas horas que el saludo. Se detiene antes de tocar los cerros. --}}
    <script>
        (window.vitaeCielo = function() {
            var raiz = document.documentElement, hoy = new Date(), h = hoy.getHours() + hoy.getMinutes() / 60;
            var noche = h < 5 || h >= 19;
            var avance = noche ? ((h + 5) % 24) / 10 : (h - 5) / 14;
            raiz.dataset.cielo = noche ? 'noche' : h < 9 ? 'amanecer' : h < 17 ? 'dia' : 'atardecer';
            raiz.style.setProperty('--grados', Math.min(154, Math.max(26, avance * 180)).toFixed(1));
        })();
    </script>

    {{-- Letras de Vitae desde app.css, sin descargas externas --}}
    @vite(['resources/css/app.css', 'resources/css/cielo.css'])
</head>
<body class="vitae min-h-screen bg-canvas text-ink antialiased">
    <main id="app" class="min-h-screen">
        @yield('content')
    </main>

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
