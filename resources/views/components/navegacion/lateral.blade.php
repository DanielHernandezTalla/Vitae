{{--
    Menú lateral (escritorio, lg+): riel con los módulos del usuario + panel con las pantallas del módulo.
    - Los datos salen de $modulos (CoreServiceProvider: ya filtrados por los roles del usuario).
    - Todo se pinta desde el servidor (riel, panel, pantalla actual, estrellas, panel abierto o no) para que la
      página llegue como se ve y no parpadee al cargar; Alpine solo maneja hover, pin, filtro, "más" y estrellas.
    - Clic en un módulo del riel: el panel muestra sus pantallas sin salir de la pantalla actual.
    - Si los módulos no caben en el alto de la ventana, los que sobran van al botón ⋯.
    - Favoritos: estrella en cada pantalla, en la base (Alpine.store("favoritos"), resources/js/favoritos.js).
    - Recientes: últimas pantallas abiertas, en el navegador (localStorage gsk:recientes:{usuario}).
    - Panel automático: en el inicio (home y páginas de inicio de módulo) va soltado y se asoma con el mouse;
      en cualquier otra pantalla entra fijo. El pin lo cambia solo en la pantalla actual.
--}}
@php
    $rutaExiste = fn ($r) => !empty($r) && \Illuminate\Support\Facades\Route::has($r);
    $icono = fn ($i, $def) => ($i = trim((string) $i)) === '' ? $def : (str_starts_with($i, 'bi ') ? $i : 'bi ' . $i);
    $rutaActual = request()->route()?->getName();
    $prefijo = fn ($r) => \Illuminate\Support\Str::beforeLast((string) $r, '.');

    $menuLateral = collect($modulos ?? [])->map(fn ($m) => [
        'slug' => mb_strtolower($m->name),
        'nombre' => $m->name,
        'icono' => $icono($m->icono, 'bi bi-box'),
        'color' => $m->color_hex,
        'url' => $rutaExiste($m->route_name) ? route($m->route_name) : null,
        'categorias' => collect($m->categorias ?? [])->sortBy('orden')->map(fn ($c) => [
            'nombre' => $c->name,
            'icono' => $icono($c->icono, 'bi bi-folder'),
            'pantallas' => collect($c->typePermissions ?? [])->sortBy('orden')
                ->filter(fn ($p) => $rutaExiste($p->route_name))
                ->map(fn ($p) => [
                    'id' => (int) $p->id,
                    'nombre' => $p->name,
                    'icono' => $icono($p->icon, 'bi bi-file-earmark'),
                    'ruta' => $p->route_name,
                    'url' => route($p->route_name),
                    'target' => ($p->target ?? '_self') === '_blank' ? '_blank' : '_self',
                ])->values(),
        ])->filter(fn ($c) => $c['pantallas']->isNotEmpty())->values(),
    ])->filter(fn ($m) => $m['categorias']->isNotEmpty())->values();

    $moduloActualSlug = $modulo ? mb_strtolower($modulo->name) : null;

    // Inicio: el home, o la página de inicio de un módulo que abre esa misma vista (HomeController::MODULOS_EN_INICIO)
    $esInicio = request()->routeIs('home.home') || ($modulo
        && in_array(mb_strtolower($modulo->name), \Modules\Core\Http\Controllers\HomeController::MODULOS_EN_INICIO, true)
        && !empty($modulo->route_name) && request()->routeIs($modulo->route_name));
    if (!$menuLateral->contains('slug', $moduloActualSlug)) {
        $moduloActualSlug = null;
    }

    // Pantalla actual: la de la ruta exacta; si no (detalle, edición…), el index del mismo grupo de rutas
    // (datos.roles.show → datos.roles.index). Se busca primero en el módulo de la URL.
    $pantallaActual = null;
    if ($rutaActual) {
        $ordenados = $menuLateral->sortBy(fn ($m) => $m['slug'] === $moduloActualSlug ? 0 : 1);
        $todas = $ordenados->flatMap(fn ($m) => collect($m['categorias'])->flatMap(fn ($c) => collect($c['pantallas'])->map(fn ($p) => $p + [
            'modulo' => $m['nombre'],
            'slug' => $m['slug'],
            'color' => $m['color'],
        ])));
        $pantallaActual = $todas->firstWhere('ruta', $rutaActual)
            ?? $todas->first(fn ($p) => str_ends_with($p['ruta'], '.index') && str_contains($rutaActual, '.') && $prefijo($p['ruta']) === $prefijo($rutaActual));
    }

    // Estrellas pintadas desde el servidor (la misma lista que recibe Alpine.store('favoritos') al arrancar)
    $favoritos = \Modules\Core\Entities\PantallaFavorita::idsDelUsuarioActual();
    $panelFijo = !$esInicio;
    $minus = fn ($t) => mb_strtolower($t);
@endphp

{{-- Celular / tablet: oculto; el ☰ del header lo abre como cajón encima del contenido --}}
<div
    class="z-50 flex shrink-0 max-lg:hidden lg:relative lg:z-30"
    :class="movil && 'max-lg:!flex fixed inset-y-0 left-0'"
    x-data="navLateral({
        menu: @js($menuLateral),
        actual: @js($moduloActualSlug),
        pantalla: @js($pantallaActual ? collect($pantallaActual)->only(['id', 'nombre', 'icono', 'url', 'modulo', 'color']) : null),
        usuario: @js(Auth::id()),
        inicio: @js($esInicio),
    })"
    @keydown.escape.window="mas = false; usuarioMenu = false; movil = false; asomado = false"
    @menu-lateral:abrir.window="movil = true; abierto = true"
    @mouseenter="entrar()"
    @mouseleave="salir()"
>
    {{-- Fondo del cajón en celular: clic fuera lo cierra --}}
    <div
        x-show="movil"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 -z-10 bg-gray-900/60 lg:hidden"
        @click="movil = false"
        aria-hidden="true"
    ></div>

    {{-- ===== Riel de módulos ===== --}}
    <nav class="nl-riel flex w-16 flex-col items-center gap-1 border-r border-white/10 bg-gradient-to-b from-slate-800 via-slate-900 to-gray-900 py-3" aria-label="Módulos" :class="asomado && !abierto && 'nl-con-panel'">
        <a href="{{ route('home.home') }}" class="mb-2 flex h-10 w-10 items-center justify-center" title="Inicio">
            <img src="{{ asset('images/brand/gsk-mark-white.svg') }}" alt="ERP MTISS" width="36" height="36" class="h-9 w-9">
        </a>

        <a
            href="{{ route('home.home') }}"
            @class(['nl-mod group', 'nl-on' => !$moduloActualSlug])
            :class="{ 'nl-on': !actual && !seleccion }"
            style="--c: #5850ec"
            aria-label="Inicio"
        >
            <span class="nl-dot">{{ \App\Support\IconoSvg::html('bi bi-house-door') }}</span>
            <span class="nl-tip">Inicio</span>
        </a>
        <button
            type="button"
            class="nl-mod group"
            style="--c: #64748b"
            @click="movil = false; $dispatch('buscador:abrir')"
            aria-label="Buscar pantalla"
        >
            <span class="nl-dot !bg-transparent">{{ \App\Support\IconoSvg::html('bi bi-search') }}</span>
            <span class="nl-tip">Buscar pantalla <span class="ml-1 rounded border border-white/20 px-1 text-[10px] text-slate-300">Ctrl K</span></span>
        </button>
        <span class="my-1 h-px w-7 bg-white/10"></span>

        {{-- Módulos: los que caben; el resto en ⋯ (overflow-hidden: antes de medir, los que no caben no se salen) --}}
        <div class="flex min-h-0 w-full flex-1 flex-col items-center gap-1 overflow-hidden" x-ref="lista">
            @foreach ($menuLateral as $m)
                <button
                    type="button"
                    @class([
                        'nl-mod group',
                        'nl-aqui' => $m['slug'] === $moduloActualSlug,
                        'nl-on' => $panelFijo && $m['slug'] === $moduloActualSlug,
                    ])
                    :class="{ 'nl-on': (seleccion || actual) === @js($m['slug']) && visible }"
                    style="--c: {{ $m['color'] }}"
                    data-nl-modulo="{{ $m['slug'] }}"
                    x-show="esVisible(@js($m['slug']))"
                    @click="elegir(@js($m['slug']))"
                    @mouseenter="previsualizar(@js($m['slug']))"
                    @mouseleave="clearTimeout(tPrevia)"
                    aria-label="{{ $m['nombre'] }}"
                >
                    <span class="nl-dot">{{ \App\Support\IconoSvg::html($m['icono']) }}</span>
                    <span class="nl-tip">{{ $m['nombre'] }}</span>
                </button>
            @endforeach

            {{-- La lista tiene overflow-hidden (para medir cuántos caben), así que la lista de ⋯ va con position: fixed junto al botón --}}
            <div class="relative" x-show="ocultos.length" x-cloak data-nl-mas x-data="{ pos: '' }" @click.outside="mas = false">
                <button
                    type="button"
                    class="nl-mod group"
                    :class="{ 'nl-on': mas || ocultos.some(m => m.slug === (seleccion || actual)) }"
                    style="--c: #64748b"
                    @click="const r = $el.getBoundingClientRect(); pos = `left: ${r.right + 12}px; bottom: ${Math.max(8, innerHeight - r.bottom)}px`; mas = !mas"
                    aria-label="Más módulos"
                >
                    {{-- Tres puntos + cuántos módulos hay dentro --}}
                    <span class="nl-dot relative !h-7 !w-7 !bg-transparent">{{ \App\Support\IconoSvg::html('bi bi-three-dots', 'text-lg') }}</span>
                    <span
                        class="pointer-events-none absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-slate-600 px-1 text-[9px] font-bold leading-none text-white ring-2 ring-slate-900"
                        x-text="ocultos.length"
                        data-nl-mas-total
                    ></span>
                    <span class="nl-tip" x-show="!mas" x-text="ocultos.length === 1 ? '1 módulo más' : ocultos.length + ' módulos más'"></span>
                </button>

                <div
                    x-show="mas"
                    x-cloak
                    x-transition.origin.left
                    :style="pos"
                    class="fixed z-50 max-h-[80vh] w-60 overflow-y-auto rounded-xl border border-gray-200 bg-white py-1.5 shadow-xl"
                >
                    <p class="m-0 px-3 pb-1 pt-1 text-[11px] font-semibold uppercase tracking-wide text-gray-400">Más módulos</p>
                    <template x-for="m in ocultos" :key="m.slug">
                        <button
                            type="button"
                            class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-sm text-gray-700 transition hover:bg-gray-50"
                            @click="elegir(m.slug, true); mas = false"
                        >
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-white" :style="`background: ${m.color}`"><i :class="m.icono" class="text-sm"></i></span>
                            <span class="min-w-0 flex-1 truncate font-medium" x-text="m.nombre"></span>
                            <i class="bi bi-dot text-lg" x-show="m.slug === actual" :style="`color: ${m.color}`"></i>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <button
            type="button"
            class="nl-mod group mt-2"
            style="--c: #64748b"
            @click="movil ? (movil = false) : fijar()"
            aria-label="{{ $panelFijo ? 'Soltar panel' : 'Fijar panel' }}"
            :aria-label="movil ? 'Cerrar menú' : (abierto ? 'Soltar panel' : 'Fijar panel')"
        >
            <span @class(['nl-dot !bg-transparent', '!text-white' => $panelFijo]) :class="{ '!text-white': abierto && !movil }">
                {{-- Tres íconos en SVG (sin parpadeo); se muestra el que toca --}}
                <span class="contents" x-show="!movil && abierto" @if (!$panelFijo) style="display: none" @endif>{{ \App\Support\IconoSvg::html('bi bi-pin-angle-fill') }}</span>
                <span class="contents" x-show="!movil && !abierto" @if ($panelFijo) style="display: none" @endif>{{ \App\Support\IconoSvg::html('bi bi-pin-angle') }}</span>
                <span class="contents" x-show="movil" style="display: none">{{ \App\Support\IconoSvg::html('bi bi-x-lg') }}</span>
            </span>
            <span class="nl-tip" x-show="!movil" x-text="abierto ? 'Soltar panel (se abre al pasar el mouse)' : 'Fijar panel'">{{ $panelFijo ? 'Soltar panel (se abre al pasar el mouse)' : 'Fijar panel' }}</span>
        </button>

        {{-- Usuario: perfil, instalar la app y cerrar sesión (antes en el header) --}}
        @php $usuarioActual = Auth::user(); @endphp
        <div
            class="relative mt-1"
            @click.outside="usuarioMenu = false"
            x-data="{
                instalable: !!window.instalarPwa,
                async instalar() {
                    const aviso = window.instalarPwa;
                    this.usuarioMenu = false;
                    if (!aviso) return;
                    aviso.prompt();
                    const { outcome } = await aviso.userChoice;
                    if (outcome === 'accepted') this.instalable = false;
                    window.instalarPwa = null;
                },
            }"
            @pwa:instalable.window="instalable = true"
            @pwa:instalada.window="instalable = false"
        >
            <button
                type="button"
                class="group relative flex h-11 w-11 items-center justify-center rounded-xl transition-colors hover:bg-white/10"
                @click="usuarioMenu = !usuarioMenu"
                aria-label="Opciones de usuario"
            >
                @if ($fotoUsuario = $usuarioActual->fotoUrl())
                    <img src="{{ $fotoUsuario }}" alt="" width="36" height="36" class="h-9 w-9 rounded-full object-cover ring-2 ring-white/20">
                @else
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-blue-500 text-sm font-bold text-white ring-2 ring-white/20">
                        {{ strtoupper(mb_substr($usuarioActual->name ?? 'U', 0, 1)) }}
                    </span>
                @endif
            </button>

            <div
                x-show="usuarioMenu"
                x-cloak
                x-transition.origin.bottom.left
                class="absolute bottom-0 left-full z-50 ml-3 w-64 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 shadow-xl"
            >
                <div class="border-b border-gray-100 px-4 py-2.5">
                    <p class="m-0 truncate text-sm font-semibold text-gray-800">{{ $usuarioActual->name }}</p>
                    <p class="m-0 truncate text-xs text-gray-500">{{ $usuarioActual->puesto() ?? 'Sin puesto registrado' }}</p>
                    <p class="m-0 truncate text-xs text-gray-400">{{ $usuarioActual->email }}</p>
                </div>
                <a href="{{ route('home.home') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-600 no-underline transition-colors hover:bg-indigo-50 hover:text-indigo-600">
                    <i class="bi bi-house-door text-base"></i> Inicio
                </a>
                <a href="{{ route('perfil.index') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-600 no-underline transition-colors hover:bg-indigo-50 hover:text-indigo-600">
                    <i class="bi bi-person-circle text-base"></i> Mi perfil
                </a>
                <button
                    type="button"
                    x-show="instalable"
                    @click="instalar()"
                    class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm text-gray-600 transition-colors hover:bg-indigo-50 hover:text-indigo-600"
                >
                    <i class="bi bi-download text-base"></i> Instalar ERP MTISS en este equipo
                </button>
                <form action="{{ route('logout') }}" method="POST" class="m-0 border-t border-gray-100">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm text-rose-500 transition-colors hover:bg-rose-50">
                        <i class="bi bi-box-arrow-right text-base"></i> Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </nav>

    {{-- Antes del primer pintado: si no caben todos los módulos, esconde los que sobran y muestra el ⋯ (mismo
         cálculo que navLateral.medir(); así Alpine arranca con el riel ya acomodado y nada brinca) --}}
    <script>
        (function () {
            try {
                var riel = document.currentScript.previousElementSibling;
                var lista = riel.querySelector('[x-ref="lista"]');
                var botones = lista.querySelectorAll('[data-nl-modulo]');
                var caben = Math.max(1, Math.floor(lista.clientHeight / 48));
                if (caben >= botones.length) return;
                var cupo = Math.max(1, caben - 1);
                var actual = @js($moduloActualSlug);
                var visibles = [];
                for (var i = 0; i < cupo; i++) visibles.push(botones[i].getAttribute('data-nl-modulo'));
                if (actual && visibles.indexOf(actual) === -1) visibles[visibles.length - 1] = actual;
                botones.forEach(function (b) { if (visibles.indexOf(b.getAttribute('data-nl-modulo')) === -1) b.style.display = 'none'; });
                var mas = lista.querySelector('[data-nl-mas]');
                mas.removeAttribute('x-cloak');
                mas.querySelector('[data-nl-mas-total]').textContent = botones.length - visibles.length;
                riel.parentNode.setAttribute('data-nl-cupo', cupo);
            } catch (e) {}
        })();
    </script>

    {{-- ===== Panel: pantallas del módulo elegido (o favoritos y recientes en el inicio) ===== --}}
    {{-- Fijo (abierto): ocupa su lugar. Asomado (hover sin fijar): se desliza encima del contenido. --}}
    <aside
        x-show="visible"
        @if (!$panelFijo) style="display: none" @endif
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-x-3"
        x-transition:enter-end="opacity-100 translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-x-0"
        x-transition:leave-end="opacity-0 -translate-x-3"
        @class(['nl-panel flex w-64 flex-col border-r border-gray-200 bg-white', 'absolute inset-y-0 left-16 z-40 shadow-2xl' => !$panelFijo])
        :class="{ 'absolute inset-y-0 left-16 z-40 shadow-2xl': !abierto && !movil }"
        aria-label="Pantallas"
    >
        {{-- Un bloque por módulo, pintado desde el servidor; se muestra el del módulo elegido --}}
        @foreach ($menuLateral as $m)
            @php $totalPantallas = collect($m['categorias'])->sum(fn ($c) => count($c['pantallas'])); @endphp
            <div
                class="flex min-h-0 flex-1 flex-col"
                x-show="moduloSel?.slug === @js($m['slug'])"
                @if ($m['slug'] !== $moduloActualSlug) style="display: none" @endif
            >
                <div class="border-b border-gray-100 px-3.5 pb-3 pt-3.5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-white shadow-sm" style="background: {{ $m['color'] }}">
                            {{ \App\Support\IconoSvg::html($m['icono']) }}
                        </span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <p class="m-0 truncate text-[15px] font-bold text-gray-900">{{ $m['nombre'] }}</p>
                            <p class="m-0 text-xs text-gray-500">{{ $totalPantallas }} {{ $totalPantallas === 1 ? 'pantalla' : 'pantallas' }}</p>
                        </div>
                        @if ($m['url'])
                            <a
                                href="{{ $m['url'] }}"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition hover:border-gray-300 hover:bg-gray-50 hover:text-gray-700"
                                title="Inicio del módulo"
                            >
                                <i class="bi bi-grid"></i>
                            </a>
                        @endif
                    </div>
                    <label class="mt-3 flex h-9 items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-gray-400 focus-within:border-indigo-300 focus-within:bg-white focus-within:ring-2 focus-within:ring-indigo-100">
                        <i class="bi bi-search text-xs"></i>
                        <input
                            type="search"
                            x-model="filtro"
                            @blur="$root.matches(':hover') || salir()"
                            placeholder="Buscar en {{ $m['nombre'] }}"
                            class="h-full w-full border-0 bg-transparent p-0 text-[13px] text-gray-700 placeholder:text-gray-400 focus:outline-none focus:ring-0"
                        >
                    </label>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto px-2.5 pb-3">
                    @foreach ($m['categorias'] as $c)
                        @php $nombresCat = collect($c['pantallas'])->map(fn ($p) => $minus($p['nombre']))->values(); @endphp
                        <div data-nl-cat="{{ $c['nombre'] }}" x-show="!filtro.trim() || @js($nombresCat).some(n => coincide(n))">
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 px-2 pb-1.5 pt-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-400 hover:text-gray-600"
                                @click="plegar(@js($c['nombre']))"
                            >
                                <i class="{{ $c['icono'] }}"></i>
                                <span class="min-w-0 flex-1 truncate">{{ $c['nombre'] }}</span>
                                <i data-nl-flecha class="bi bi-chevron-down text-[10px]" :class="{ 'bi-chevron-right': plegada(@js($c['nombre'])), 'bi-chevron-down': !plegada(@js($c['nombre'])) }"></i>
                            </button>
                            <div data-nl-pantallas x-show="!plegada(@js($c['nombre'])) || filtro.trim()">
                                @foreach ($c['pantallas'] as $p)
                                    @php
                                        $esActual = $pantallaActual && $pantallaActual['id'] === $p['id'];
                                        $esFavorito = in_array($p['id'], $favoritos, true);
                                    @endphp
                                    <a
                                        href="{{ $p['url'] }}"
                                        target="{{ $p['target'] }}"
                                        @class(['nl-item', 'nl-item-on' => $esActual])
                                        style="--c: {{ $m['color'] }}"
                                        title="{{ $p['nombre'] }}"
                                        x-show="coincide(@js($minus($p['nombre'])))"
                                    >
                                        <i class="{{ $p['icono'] }}"></i>
                                        <span class="min-w-0 flex-1 truncate">{{ $p['nombre'] }}</span>
                                        @if ($p['target'] === '_blank')
                                            <i class="bi bi-box-arrow-up-right text-[10px]"></i>
                                        @endif
                                        <button
                                            type="button"
                                            @class(['nl-estrella', 'nl-estrella-on' => $esFavorito])
                                            :class="{ 'nl-estrella-on': $store.favoritos.tiene({{ $p['id'] }}) }"
                                            @click.prevent.stop="estrella(@js(['id' => $p['id'], 'name' => $p['nombre'], 'icon' => $p['icono'], 'url' => $p['url'], 'target' => $p['target'], 'modulo' => $m['nombre'], 'color' => $m['color']]))"
                                            title="Agregar o quitar de favoritos"
                                            aria-label="Agregar o quitar de favoritos"
                                        >
                                            <i
                                                @class(['bi', 'bi-star-fill' => $esFavorito, 'bi-star' => !$esFavorito])
                                                :class="{ 'bi-star-fill': $store.favoritos.tiene({{ $p['id'] }}), 'bi-star': !$store.favoritos.tiene({{ $p['id'] }}) }"
                                            ></i>
                                        </button>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    <p class="m-0 px-2 py-6 text-center text-xs text-gray-400" x-show="filtro.trim() && !hayCoincidencias(@js($m['slug']))" x-cloak>
                        Sin pantallas con “<span x-text="filtro.trim()"></span>”
                    </p>
                </div>
            </div>
        @endforeach

        {{-- Inicio: favoritos (base de datos) y pantallas recientes (navegador) --}}
        <div
            class="flex min-h-0 flex-1 flex-col"
            x-show="!moduloSel"
            {{-- La lista de favoritos se pide hasta que este bloque se ve (no en cada pantalla) --}}
            x-effect="visible && !moduloSel && $store.favoritos.cargar()"
            @if ($moduloActualSlug) style="display: none" @endif
        >
            <div class="border-b border-gray-100 px-3.5 py-3.5">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm"><i class="bi bi-house-door"></i></span>
                    <div class="leading-tight">
                        <p class="m-0 text-[15px] font-bold text-gray-900">Inicio</p>
                        <p class="m-0 text-xs text-gray-500">Elige un módulo a la izquierda</p>
                    </div>
                </div>
            </div>
            <div class="min-h-0 flex-1 overflow-y-auto px-2.5 pb-3">
                <p class="m-0 flex items-center gap-2 px-2 pb-1.5 pt-3 text-[11px] font-bold uppercase tracking-wider text-gray-400"><i class="bi bi-star-fill text-amber-400"></i>Favoritos</p>
                <template x-for="f in $store.favoritos.lista" :key="f.id">
                    <a :href="f.url" :target="f.target" class="nl-item" :style="`--c: ${colorDe(f.modulo)}`" :title="f.name + ' · ' + f.modulo">
                        <i :class="ico(f.icon)" :style="`color: ${colorDe(f.modulo)}`"></i>
                        <span class="min-w-0 flex-1 truncate" x-text="f.name"></span>
                        <button
                            type="button"
                            class="nl-estrella nl-estrella-on"
                            @click.prevent.stop="$store.favoritos.alternar(f)"
                            title="Quitar de favoritos"
                            aria-label="Quitar de favoritos"
                        ><i class="bi bi-star-fill"></i></button>
                    </a>
                </template>
                <p class="m-0 px-2 py-2 text-xs leading-relaxed text-gray-400" x-show="$store.favoritos.cargado && !$store.favoritos.lista.length" x-cloak>
                    Marca con <i class="bi bi-star text-amber-500"></i> una pantalla del panel para tenerla aquí.
                </p>

                <p class="m-0 flex items-center gap-2 px-2 pb-1.5 pt-4 text-[11px] font-bold uppercase tracking-wider text-gray-400"><i class="bi bi-clock-history"></i>Recientes</p>
                <template x-for="r in recientes" :key="r.id">
                    <a :href="r.url" class="nl-item" :style="`--c: ${r.color}`" :title="r.nombre + ' · ' + r.modulo">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-xs text-white" :style="`background: ${r.color}`"><i :class="r.icono"></i></span>
                        <span class="min-w-0 flex-1 truncate" x-text="r.nombre"></span>
                        <span class="shrink-0 text-[11px] text-gray-400" x-text="hace(r.t)"></span>
                    </a>
                </template>
                <p class="m-0 px-2 py-4 text-xs text-gray-400" x-show="!recientes.length" x-cloak>Aquí aparecerán las últimas pantallas que abras.</p>
            </div>
        </div>

        {{-- Última pantalla de otro módulo: regresar de un clic --}}
        <template x-if="moduloSel && otroReciente">
            <a :href="otroReciente.url" class="flex items-center gap-2 border-t border-gray-100 px-3.5 py-2.5 text-xs text-gray-500 no-underline transition hover:bg-gray-50">
                <i class="bi bi-clock-history"></i>
                <span class="shrink-0">Reciente:</span>
                <span class="min-w-0 truncate font-semibold text-gray-700" x-text="otroReciente.nombre + ' · ' + otroReciente.modulo"></span>
            </a>
        </template>
    </aside>

    {{-- Categorías plegadas (se guardan en el navegador): se aplican antes de pintar para que no brinquen --}}
    <script>
        (function () {
            try {
                var plegadas = JSON.parse(localStorage.getItem('gsk:panel-plegadas') || '[]');
                if (!plegadas.length) return;
                document.currentScript.parentNode.querySelectorAll('[data-nl-cat]').forEach(function (cat) {
                    if (plegadas.indexOf(cat.getAttribute('data-nl-cat')) === -1) return;
                    cat.querySelector('[data-nl-pantallas]').style.display = 'none';
                    var flecha = cat.querySelector('[data-nl-flecha]');
                    if (flecha) flecha.classList.replace('bi-chevron-down', 'bi-chevron-right');
                });
            } catch (e) {}
        })();
    </script>
</div>

@once
    {{-- Estilos del menú: en resources/css/dashboard.css (sección "Menú lateral"), cargados en el <head> para
         que los botones se pinten ya con su estilo y no parpadeen --}}
    <script>
        function navLateral({ menu, actual, pantalla, usuario, inicio }) {
            const leer = (k, def) => { try { const v = localStorage.getItem(k); return v === null ? def : JSON.parse(v); } catch (e) { return def; } };
            const guardar = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} };
            const claveRecientes = 'gsk:recientes:' + usuario;

            return {
                menu, actual, pantalla,
                seleccion: null,
                // Fijo en las pantallas, soltado en el inicio
                abierto: !inicio,
                // Panel sin fijar que se asoma al pasar el mouse por el menú
                asomado: false,
                tEntrada: null, tSalida: null, tPrevia: null,
                filtro: '',
                mas: false,
                movil: false,
                usuarioMenu: false,
                // Cupo inicial: el que calculó el script de antes del pintado (si no, todos)
                cupo: Number(document.querySelector('[data-nl-cupo]')?.getAttribute('data-nl-cupo')) || menu.length,
                plegadas: leer('gsk:panel-plegadas', []),
                recientes: [],

                init() {
                    this.registrarReciente();
                    this.$watch('seleccion', () => (this.filtro = ''));
                    const medir = () => {
                        const alto = this.$refs.lista?.clientHeight || 0;
                        const porItem = 48; // 2.75rem + gap
                        const caben = Math.max(1, Math.floor(alto / porItem));
                        this.cupo = caben >= this.menu.length ? this.menu.length : Math.max(1, caben - 1);
                    };
                    this.$nextTick(medir);
                    new ResizeObserver(medir).observe(this.$refs.lista);
                },

                // Los que caben en el riel; el módulo de la pantalla actual siempre se queda (toma el último lugar)
                get visibles() {
                    const lista = this.menu.slice(0, this.cupo);
                    if (this.cupo < this.menu.length && this.actual && !lista.some(m => m.slug === this.actual)) {
                        lista[lista.length - 1] = this.menu.find(m => m.slug === this.actual);
                    }
                    return lista;
                },
                get ocultos() {
                    const visibles = new Set(this.visibles.map(m => m.slug));
                    return this.menu.filter(m => !visibles.has(m.slug));
                },
                esVisible(slug) { return this.visibles.some(m => m.slug === slug); },
                get moduloSel() { const s = this.seleccion || this.actual; return this.menu.find(m => m.slug === s) || null; },

                // Filtro del panel ("Buscar en …"): nombres ya vienen en minúsculas desde el servidor
                coincide(nombre) { const q = this.filtro.trim().toLowerCase(); return !q || nombre.includes(q); },
                hayCoincidencias(slug) {
                    const m = this.menu.find(x => x.slug === slug);
                    return !!m && m.categorias.some(c => c.pantallas.some(p => this.coincide(p.nombre.toLowerCase())));
                },
                get otroReciente() {
                    const s = this.moduloSel?.nombre;
                    return this.recientes.find(r => r.modulo !== s && (!this.pantalla || r.id !== this.pantalla.id)) || null;
                },

                get visible() { return this.abierto || this.asomado || this.movil; },

                // Clic en un módulo: muestra sus pantallas. Con el panel fijo, otro clic en el mismo lo oculta;
                // sin fijar, solo lo asoma (fijarlo es únicamente con el botón del pin).
                elegir(slug, forzar = false) {
                    const mostrado = this.seleccion || this.actual;
                    if (this.abierto && !forzar && mostrado === slug) { this.abierto = false; this.asomado = false; return; }
                    this.seleccion = slug === this.actual ? null : slug;
                    if (!this.abierto && !this.movil) this.asomado = true;
                },

                // Hover en el menú (escritorio, panel sin fijar): asoma el panel con una pequeña espera para no
                // abrirlo al cruzar el mouse de paso; al salir se esconde y vuelve al módulo de la pantalla.
                entrar() {
                    if (this.abierto || this.movil) return;
                    clearTimeout(this.tSalida);
                    this.tEntrada = setTimeout(() => (this.asomado = true), 120);
                },
                salir() {
                    clearTimeout(this.tEntrada);
                    clearTimeout(this.tPrevia);
                    if (!this.asomado) return;
                    this.tSalida = setTimeout(() => {
                        // Escribiendo en el buscador del panel: no se esconde hasta terminar
                        if (this.$el.contains(document.activeElement) && document.activeElement.tagName === 'INPUT') return;
                        this.asomado = false;
                        this.mas = false;
                        this.usuarioMenu = false;
                        this.seleccion = null;
                    }, 300);
                },
                // Con el panel asomado, pasar por un módulo del riel muestra sus pantallas
                previsualizar(slug) {
                    if (this.abierto || this.movil) return;
                    clearTimeout(this.tPrevia);
                    this.tPrevia = setTimeout(() => {
                        this.seleccion = slug === this.actual ? null : slug;
                        this.asomado = true;
                    }, 150);
                },
                // Pin: fija o suelta el panel. Al soltarlo sigue asomado mientras el mouse esté encima.
                fijar() {
                    this.abierto = !this.abierto;
                    this.asomado = !this.abierto;
                },

                // Estrella en una pantalla del panel (con la forma de home.favoritos para verla al instante)
                estrella(p) { this.$store.favoritos.alternar(p); },
                colorDe(modulo) { return this.menu.find(m => m.nombre === modulo)?.color || '#5850ec'; },
                ico(i) { i = (i || '').trim(); return !i ? 'bi bi-file-earmark' : (i.startsWith('bi ') ? i : 'bi ' + i); },

                plegada(nombre) { return this.plegadas.includes(nombre); },
                plegar(nombre) {
                    this.plegadas = this.plegada(nombre) ? this.plegadas.filter(n => n !== nombre) : [...this.plegadas, nombre];
                    guardar('gsk:panel-plegadas', this.plegadas);
                },

                registrarReciente() {
                    let lista = leer(claveRecientes, []);
                    if (!Array.isArray(lista)) lista = [];
                    if (this.pantalla) {
                        lista = [{ ...this.pantalla, t: Date.now() }, ...lista.filter(r => r.id !== this.pantalla.id)].slice(0, 8);
                        guardar(claveRecientes, lista);
                    }
                    this.recientes = lista;
                },

                hace(t) {
                    const min = Math.round((Date.now() - t) / 60000);
                    if (min < 1) return 'ahora';
                    if (min < 60) return min + ' min';
                    const h = Math.round(min / 60);
                    if (h < 24) return h + ' h';
                    const d = Math.round(h / 24);
                    return d === 1 ? 'ayer' : d + ' días';
                },
            };
        }
    </script>
@endonce
