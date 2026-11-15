@props([
    'title' => 'ERP MTISS',
    'modulo' => null,
    'modulos' => [],
    'dashboard' => true,
    'carousel' => false,
    'lateral' => true,
])

@php
    // Menú lateral: apagado por pantalla (:lateral="false") o en todo GSK (GSK_MENU_LATERAL=false)
    $lateral = $lateral && config('app.menu_lateral', true);

    // Botón de notas (Modules/Notas): en pantallas con nombre de ruta, para quien tiene MTISS Notas
    $rutaNotas = request()->route()?->getName();
    $conNotas = $rutaNotas && auth()->check() && View::exists('notas::panel.boton') && auth()->user()->can('notas.index');
@endphp

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    {{-- Favoritos del usuario (resources/js/favoritos.js) --}}
    @auth
        <meta name="gsk-favoritos" content="{{ route('home.favoritos') }}">
        <meta name="gsk-usuario" content="{{ Auth::id() }}">
        <meta name="gsk-favoritos-ids" content="{{ json_encode(\Modules\Core\Entities\PantallaFavorita::idsDelUsuarioActual()) }}">
    @endauth

    <title>{{ $title }}</title>

    @include('partials.favicon')

    <!-- Icons -->
    {{-- La fuente de íconos se pide desde el inicio: si llega tarde, los íconos aparecen después y lo que los rodea
         (breadcrumb, botones) cambia de ancho al cargar --}}
    <link rel="preload" href="{{ Vite::asset('vendor/twbs/bootstrap-icons/font/fonts/bootstrap-icons.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['vendor/twbs/bootstrap-icons/font/bootstrap-icons.css'])

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Styles Locales -->
    @vite(['resources/css/dashboard.css'])

    {{-- Flowbite y Alpine van en resources/js/app.js (sin CDN: algunas redes/VPN los bloquean) --}}

    {{ $styles ?? '' }}

</head>

<body class="bg-fondo font-sans text-grafito-900">

    {{-- <x-das --}}

    <!-- Líneas decorativas -->
    <div
        class="absolute inset-0 opacity-[0.06]"
        style="background-image: url('data:image/svg+xml,%3Csvg width=\'80\' height=\'80\' viewBox=\'0 0 80 80\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' stroke=\'%23000000\' stroke-width=\'0.5\'%3E%3Cpath d=\'M0 0h80v80H0z\'/%3E%3Cpath d=\'M40 0v80M0 40h80\'/%3E%3C/g%3E%3C/svg%3E');"
    >
    </div>

    <div class="relative flex h-screen overflow-hidden">
        <!-- Alerts -->
        <x-alerts />

        {{-- Menú lateral: módulos y pantallas del usuario, sin regresar al home (solo escritorio) --}}
        @if ($lateral)
            <x-navegacion.lateral />
        @endif

        {{-- Buscador global de pantallas (Ctrl K) --}}
        @auth
            <x-navegacion.buscador />
        @endauth

        <!-- Contenido -->
        <main class="relative flex flex-1 flex-col overflow-hidden">

            {{-- Con menú lateral, el header solo se ve en celular/tablet (lleva el botón ☰ que abre el menú) --}}
            <x-topbar :modulo="$modulo" :lateral="$lateral" />
            <div
                class="relative flex-1 overflow-y-auto p-0"
                x-data="{ showTop: false }"
                @scroll="showTop = $event.target.scrollTop > 400"
            >
                {{ $slot }}

                <button
                    type="button"
                    x-show="showTop"
                    x-cloak
                    x-transition.opacity
                    @click="$el.closest('.overflow-y-auto').scrollTo({ top: 0, behavior: 'smooth' })"
                    {{-- Con el botón de notas en la esquina, este va a su izquierda --}}
                    @class([
                        'fixed bottom-6 z-40 flex h-11 w-11 items-center justify-center rounded-full bg-indigo-600 text-white shadow-lg transition-colors hover:bg-indigo-700',
                        'right-6' => ! $conNotas,
                        'right-[4.75rem]' => $conNotas,
                    ])
                    title="Volver arriba"
                >
                    <i class="bi bi-arrow-up text-lg"></i>
                </button>
            </div>
        </main>
    </div>

    @stack('modals')

    {{-- Notas de esta pantalla (botón flotante abajo a la derecha) --}}
    @if ($conNotas)
        @include('notas::panel.boton', ['ruta' => $rutaNotas, 'titulo' => $title])
    @endif

    {{-- Scripts de la app (toggle edición, cancelar formularios, etc.) --}}
    <script src="{{ asset('app/index.js') }}"></script>

    {{ $scripts ?? '' }}

    @stack('scripts')
</body>

</html>
