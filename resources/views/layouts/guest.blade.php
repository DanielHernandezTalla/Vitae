<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-tema="auto">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', 'Iniciar sesión') · {{ config('app.name', 'Vitae') }}</title>

    @include('partials.favicon')

    {{-- Modo oscuro según el sistema, antes de pintar --}}
    <script>
        (function() {
            var sistema = window.matchMedia('(prefers-color-scheme: dark)');
            var aplicar = function() { document.documentElement.classList.toggle('dark', sistema.matches); };
            aplicar();
            sistema.addEventListener('change', aplicar);
        })();
    </script>

    {{-- Letras de Vitae (Nunito Sans, Barlow Condensed y Caveat) desde app.css, sin descargas externas --}}
    @vite(['resources/css/app.css'])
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
