<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Iniciar sesión') - {{ config('app.name', 'ERP MTISS') }}</title>

    @include('partials.favicon')

    @vite(['resources/css/app.css'])

    <style>
        /* Fuente del sistema (sin descargas externas): Segoe UI en Windows, San Francisco en Mac/iOS, Roboto en Android */
        body { font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-gray-800 antialiased">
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
