{{--
    Layout de Vitae (diseño híbrido: el esqueleto de la base con la identidad de Vitae). Maqueta: canvas "Vitae híbrido".

    Computadora (lg+): menú lateral de la base (x-navegacion.lateral: riel de secciones + panel con sus pantallas,
    favoritos y recientes), buscador Ctrl K (x-navegacion.buscador), encabezado oscuro y área con cuadrícula clara.
    Celular: barra marina con logo, buscador y cuenta; encabezado oscuro; carrusel con las pantallas de la sección;
    barra de pestañas abajo y botón "+" de captura rápida.

    <x-vitae-layout titulo="Movimientos" seccion="finanzas"> ... </x-vitae-layout>
    - seccion: clave de App\Support\NavegacionVitae (marca la pestaña activa en el celular).
    - Encabezado: por defecto <x-page-header variante="oscuro"> con el título; el slot "encabezado" lo reemplaza
      (Hoy usa el suyo con el saludo). :botones = los "buttons" de x-page-header (el primero, dorado).
--}}
@props(['titulo' => null, 'seccion' => 'hoy', 'subtitulo' => null, 'botones' => []])

@php
    $usuario = auth()->user();
    $tema = $usuario?->theme ?? 'auto';

    // Carrusel del celular: las pantallas de la sección actual que el usuario puede abrir (las mismas del panel).
    // Rutina y Mi semana comparten pestaña, así que juntan sus pantallas (Rutina de hoy | Rutina semanal | Mi semana | Semana tipo)
    $grupo = \App\Support\NavegacionVitae::grupoCarrusel($seccion);
    $fuentes = $grupo
        ? collect($modulos ?? [])->filter(fn ($m) => in_array(mb_strtolower($m->name), $grupo, true))
        : collect([$modulo])->filter();
    $pantallasSeccion = $fuentes->flatMap(fn ($m) => collect($m->categorias ?? []))->sortBy('orden')
        ->flatMap(fn ($c) => collect($c->typePermissions ?? [])->sortBy('orden'))
        ->filter(fn ($p) => $p->route_name && Route::has($p->route_name))
        ->values();
@endphp

<!DOCTYPE html>
<html lang="es-MX" data-tema="{{ $tema }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Favoritos del usuario (resources/js/favoritos.js), como en la base --}}
    @auth
        <meta name="gsk-favoritos" content="{{ route('home.favoritos') }}">
        <meta name="gsk-usuario" content="{{ Auth::id() }}">
        <meta name="gsk-favoritos-ids" content="{{ json_encode(\Modules\Core\Entities\PantallaFavorita::idsDelUsuarioActual()) }}">
    @endauth
    <title>{{ $titulo ? $titulo . ' · ' : '' }}Vitae</title>

    {{-- La barra de estado del celular combina con la app; íconos, manifest y service worker (resources/brand/apps.json) --}}
    <meta name="theme-color" content="#0E1422" media="(prefers-color-scheme: dark)">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    @include('partials.app-head', ['pwa' => 'gsk'])

    {{-- Modo oscuro antes de pintar (sin parpadeo): Automático sigue al sistema --}}
    <script>
        (function() {
            var raiz = document.documentElement;
            var sistema = window.matchMedia('(prefers-color-scheme: dark)');
            var aplicar = function() {
                var tema = raiz.dataset.tema;
                raiz.classList.toggle('dark', tema === 'dark' || (tema === 'auto' && sistema.matches));
            };
            aplicar();
            sistema.addEventListener('change', aplicar);
        })();
    </script>

    {{-- Íconos del menú y el buscador de la base (Bootstrap Icons) y estilos del menú lateral --}}
    <link rel="preload" href="{{ Vite::asset('vendor/twbs/bootstrap-icons/font/fonts/bootstrap-icons.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['vendor/twbs/bootstrap-icons/font/bootstrap-icons.css', 'resources/css/app.css', 'resources/css/dashboard.css', 'resources/js/app.js'])
    @stack('head')
</head>

<body class="vitae min-h-screen">
    <x-alerts />

    <div class="flex min-h-screen lg:h-screen lg:overflow-hidden">
        <x-navegacion.lateral />
        @auth
            <x-navegacion.buscador />
        @endauth

        <div class="relative flex min-w-0 flex-1 flex-col lg:overflow-y-auto">
            {{-- Celular: logo, buscador y cuenta (en computadora están en el menú lateral) --}}
            <div class="pt-seguro relative bg-grafito-800 text-white lg:hidden">
                <x-fondo-mtiss :anillo="false" />
                <div class="relative flex h-14 items-center gap-2 px-4">
                    <a href="{{ route('home.home') }}" class="flex items-center no-underline" aria-label="Vitae, ir a Hoy">
                        <x-vitae-logo :tam="30" />
                    </a>
                    <span class="flex-1"></span>
                    <button type="button" x-data @click="$dispatch('buscador:abrir')"
                        class="flex h-11 w-11 items-center justify-center rounded-xl border border-white/15 bg-white/5 text-white">
                        <x-lucide-search class="h-5 w-5" />
                        <span class="sr-only">Buscar pantalla</span>
                    </button>
                    <a href="{{ Route::has('ajustes.index') ? route('ajustes.index') : route('perfil.index') }}"
                        class="flex h-11 w-11 items-center justify-center rounded-full bg-[#E1E7F0] font-bold text-[#1E2A44] no-underline">
                        {{ mb_strtoupper(mb_substr($usuario?->name ?? '?', 0, 1)) }}
                        <span class="sr-only">Mi cuenta y ajustes</span>
                    </a>
                </div>
            </div>

            @isset($encabezado)
                {{ $encabezado }}
            @else
                <x-page-header variante="oscuro" :title="$titulo" :subtitle="$subtitulo" :buttons="$botones" />
            @endisset

            {{-- Celular: las pantallas de la sección como carrusel (el x-module-carousel de la base) --}}
            @if ($pantallasSeccion->count() > 1)
                <nav class="sticky top-0 z-20 flex gap-2 overflow-x-auto border-b border-soft bg-surface px-4 py-2.5 lg:hidden" aria-label="Pantallas de {{ $modulo->name }}">
                    @foreach ($pantallasSeccion as $p)
                        @php $activa = request()->routeIs($p->route_name); @endphp
                        <a href="{{ route($p->route_name) }}" @if ($activa) aria-current="page" @endif
                            @class([
                                'flex min-h-[36px] shrink-0 items-center rounded-full px-3.5 text-sm no-underline',
                                'bg-ink font-extrabold text-surface' => $activa,
                                'border border-soft font-bold text-muted' => !$activa,
                            ])>{{ $p->name }}</a>
                    @endforeach
                </nav>
            @endif

            <main class="mtiss-cuadricula-clara flex-1">
                <div class="mx-auto w-full max-w-[1200px] px-4 pb-32 pt-5 lg:px-8 lg:pb-12 lg:pt-7">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    <x-quick-add />
    <x-tab-bar :seccion="$seccion" />
    <x-aviso />

    @stack('scripts')
</body>

</html>
