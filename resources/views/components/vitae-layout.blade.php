{{--
    Layout de Vitae (diseño híbrido: el esqueleto de la base con la identidad de Vitae). Maqueta: canvas "Vitae híbrido".

    Computadora (lg+): menú lateral de la base (x-navegacion.lateral: riel de secciones + panel con sus pantallas,
    favoritos y recientes), buscador Ctrl K (x-navegacion.buscador), encabezado oscuro y área con cuadrícula clara.
    Celular (docs/diseno-visual.md, "Diseño móvil"): encabezado claro con buscador y cuenta (x-encabezado-movil), selector
    con las pantallas de la sección, barra de pestañas flotante y botón "+" de captura rápida.

    <x-vitae-layout titulo="Movimientos" seccion="finanzas"> ... </x-vitae-layout>
    - seccion: clave de App\Support\NavegacionVitae (marca la pestaña activa en el celular).
    - Encabezado: por defecto <x-page-header variante="oscuro"> con el título; el slot "encabezado" lo reemplaza
      (Hoy usa el suyo con el saludo), solo en computadora. :botones = los "buttons" de x-page-header (el primero, dorado).
    - antetitulo: renglón chico arriba del título en el celular (la fecha en Hoy).
--}}
@props(['titulo' => null, 'seccion' => 'hoy', 'subtitulo' => null, 'botones' => [], 'antetitulo' => null])

@php
    $usuario = auth()->user();
    $tema = $usuario?->theme ?? 'auto';

    // Pantallas del módulo actual que el usuario puede abrir (las mismas del panel de computadora)
    $pantallas = collect($modulo?->categorias ?? [])->sortBy('orden')
        ->flatMap(fn ($c) => collect($c->typePermissions ?? [])->sortBy('orden'))
        ->filter(fn ($p) => $p->route_name && Route::has($p->route_name))
        ->map(fn ($p) => ['texto' => $p->name, 'url' => route($p->route_name), 'activa' => request()->routeIs($p->route_name)])
        ->values();

    // Celular: Plan junta Rutina, Tareas, Semana y Metas en un selector; las pantallas de cada una van en un segundo renglón
    $plan = isset(\App\Support\NavegacionVitae::PLAN[$seccion]) ? \App\Support\NavegacionVitae::plan($usuario) : [];
    $selector = $plan
        ? collect($plan)->map(fn ($p, $clave) => ['texto' => $p['texto'], 'url' => $p['url'], 'activa' => $clave === $seccion])->values()
        : $pantallas;
    $subselector = $plan ? $pantallas : collect();

    // Celular: un detalle (una cuenta, una inversión) o Ajustes lleva Regresar a la pantalla de la que cuelga
    $regresar = null;
    if ($seccion === 'ajustes' || $seccion === 'avisos') {
        $regresar = route('home.home');
    } elseif ($seccion === 'finanzas' && $pantallas->isNotEmpty() && ! $pantallas->contains('activa', true)) {
        $padre = $pantallas->filter(fn ($p) => str_starts_with(url()->current(), $p['url'] . '/'))->sortByDesc(fn ($p) => strlen($p['url']))->first();
        $regresar = ($padre ?? $pantallas->first())['url'];
    } elseif (request()->routeIs('metas.show')) {
        $regresar = route('metas.index');
    }
    $tituloMovil = $regresar ? $titulo : match (true) {
        (bool) $plan => 'Plan',
        $seccion === 'finanzas' => 'Finanzas',
        default => $titulo,
    };
    // En las pantallas principales solo se muestra el subtítulo que dice de qué fecha es
    $subtituloMovil = $regresar || in_array($seccion, ['rutina', 'diario'], true) ? $subtitulo : null;
@endphp

<!DOCTYPE html>
<html lang="es-MX" data-tema="{{ $tema }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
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

    {{-- El login de este celular recuerda la cuenta ("Hola, Daniel" y solo la contraseña) y su tema; "Usar otra cuenta" la olvida --}}
    @auth
        <script>
            try { localStorage.setItem('vitae:cuenta', JSON.stringify(@js(['correo' => Auth::user()->email, 'nombre' => Auth::user()->name, 'tema' => $tema]))); } catch (e) {}
        </script>
    @endauth

    {{-- Modo oscuro antes de pintar (sin parpadeo): Automático sigue al sistema --}}
    <script>
        (function() {
            var raiz = document.documentElement;
            var sistema = window.matchMedia('(prefers-color-scheme: dark)');
            var aplicar = function() {
                var tema = raiz.dataset.tema;
                var oscuro = tema === 'dark' || (tema === 'auto' && sistema.matches);
                raiz.classList.toggle('dark', oscuro);
                // Celular: la barra de estado toma el color del fondo
                if (window.matchMedia('(max-width: 1023.98px)').matches) {
                    document.querySelectorAll('meta[name="theme-color"]').forEach(function(m) {
                        m.content = oscuro ? '#000000' : '#F2F2F7';
                    });
                }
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
            <x-encabezado-movil :titulo="$tituloMovil" :antetitulo="$antetitulo" :subtitulo="$subtituloMovil" :botones="$botones" :regresar="$regresar" />

            <div class="hidden shrink-0 lg:block">
                @isset($encabezado)
                    {{ $encabezado }}
                @else
                    <x-page-header variante="oscuro" :title="$titulo" :subtitle="$subtitulo" :buttons="$botones" />
                @endisset
            </div>

            {{-- Celular: selector de pantallas de la sección (en un detalle no, ahí va Regresar) --}}
            @if (! $regresar && $selector->count() > 1)
                <nav x-data x-init="$el.scrollLeft = ($el.querySelector('[aria-current]')?.offsetLeft ?? 0) - 60" class="v-selector relative mx-4 mt-3 lg:hidden" aria-label="Pantallas de {{ $tituloMovil }}">
                    @foreach ($selector as $p)
                        <a href="{{ $p['url'] }}" @if ($p['activa']) aria-current="page" @endif>{{ $p['texto'] }}</a>
                    @endforeach
                </nav>
            @endif
            @if ($subselector->count() > 1)
                <nav class="mt-2 flex gap-5 overflow-x-auto px-5 lg:hidden" aria-label="Más de {{ $titulo }}">
                    @foreach ($subselector as $p)
                        <a href="{{ $p['url'] }}" @if ($p['activa']) aria-current="page" @endif
                            class="flex min-h-[44px] shrink-0 items-center text-[15px] no-underline {{ $p['activa'] ? 'font-medium text-ink' : 'text-azul' }}">{{ $p['texto'] }}</a>
                    @endforeach
                </nav>
            @endif

            <main class="mtiss-cuadricula-clara flex-1">
                <div class="mx-auto w-full max-w-[1200px] px-4 pb-32 pt-4 lg:px-8 lg:pb-12 lg:pt-7">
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
