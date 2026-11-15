@php
    // Color de ícono (-600) para los colores guardados en BD
    $colores = [
        'slate' => '#475569', 'gray' => '#4b5563', 'zinc' => '#52525b', 'neutral' => '#525252', 'stone' => '#57534e',
        'red' => '#dc2626', 'orange' => '#ea580c', 'amber' => '#d97706', 'yellow' => '#ca8a04', 'lime' => '#65a30d',
        'green' => '#16a34a', 'emerald' => '#059669', 'teal' => '#0d9488', 'cyan' => '#0891b2', 'sky' => '#0284c7',
        'blue' => '#2563eb', 'indigo' => '#4f46e5', 'violet' => '#7c3aed', 'purple' => '#9333ea', 'fuchsia' => '#c026d3',
        'pink' => '#db2777', 'rose' => '#e11d48', 'brown' => '#8d5524',
    ];
    $nombre = explode(' ', trim(Auth::user()->name))[0];

    // Pantallas de cada módulo para mostrarlas al instante (sin recargar) al elegir un módulo.
    // $modulos ya viene filtrado por los roles del usuario (CoreServiceProvider); se aplican las
    // mismas reglas que x-module-home: orden y solo pantallas con ruta registrada.
    $rutaExiste = fn ($r) => !empty($r) && \Illuminate\Support\Facades\Route::has($r);
    // Módulos cuya URL (/core, /rutas, …) renderiza este home con el módulo seleccionado
    $modulosEnInicio = $modulosEnInicio ?? \Modules\Core\Http\Controllers\HomeController::MODULOS_EN_INICIO;
    $moduloInicial = $moduloInicial ?? null;
    $menu = $modulos->map(fn ($m) => [
        'id' => (int) $m->id,
        // Clave del módulo en la URL (?modulo=core): su nombre en minúsculas, como el segmento de su ruta
        'slug' => mb_strtolower($m->name),
        // Módulos cuya ruta propia ya abre esta misma vista (no tiene caso "Abrir el módulo")
        'enInicio' => in_array(mb_strtolower($m->name), $modulosEnInicio, true),
        'nombre' => $m->name,
        'icono' => $m->icono ?? 'bi-box',
        'color' => $m->color_hex,
        'url' => $rutaExiste($m->route_name) ? route($m->route_name) : null,
        'categorias' => collect($m->categorias ?? [])->sortBy('orden')->map(fn ($c) => [
            'nombre' => $c->name,
            'icono' => $c->icono ?? 'bi-folder',
            // Las categorías "Configuraciones" no salen con las demás: se abren con el botón Configuraciones
            'configuracion' => in_array(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii(trim($c->name))), ['configuracion', 'configuraciones'], true),
            'pantallas' => collect($c->typePermissions ?? [])->sortBy('orden')
                ->filter(fn ($p) => $rutaExiste($p->route_name))
                ->map(fn ($p) => [
                    'id' => (int) $p->id,
                    'name' => $p->name,
                    'description' => $p->description,
                    'icon' => $p->icon,
                    'color' => $p->color,
                    'url' => route($p->route_name),
                    'target' => ($p->target ?? '_self') === '_blank' ? '_blank' : '_self',
                    'modulo' => $m->name,
                ])->values(),
        ])->filter(fn ($c) => $c['pantallas']->isNotEmpty())->values(),
    ])->values();

    // Módulo con el que abre la página (?modulo=core o el que manda el servidor al entrar por /core).
    // Se resuelve aquí para que la primera pintura ya sea la del módulo y no parpadee el inicio.
    $moduloPedido = mb_strtolower((string) (request('modulo') ?: $moduloInicial));
    $moduloAbierto = $menu->contains('slug', $moduloPedido) ? $moduloPedido : null;
@endphp


{{-- La barra de módulos va integrada en la franja (variante oscura), no la pinta el layout --}}
<x-app-module-layout title="Inicio - ERP MTISS" :modulos="$modulos" :carousel="false">
    <div
        class="relative flex min-h-full flex-col bg-[#e7ecf2]"
        x-data="inicioGsk({ colores: @js($colores), storageKey: 'gsk:accesos:{{ Auth::id() }}', searchUrl: @js(route('home.searchScreens')), shortcutsUrl: @js(route('home.shortcuts')) })"
        @keydown.window="atajo($event)"
    >
        {{-- ===== Franja de encabezado: foto de Kowi + capa gris/índigo (como el login) ===== --}}
        <section class="relative z-20 shrink-0">
            {{-- Fondo recortado aparte para no cortar los resultados del buscador --}}
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <img src="{{ asset('images/kowi.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover object-[60%_35%]">
                <div class="absolute inset-0 bg-gradient-to-r from-gray-900/90 via-gray-900/75 to-indigo-950/70"></div>
                <span class="absolute inset-x-0 bottom-0 h-1 bg-gradient-to-r from-indigo-600 via-indigo-500 to-kowi-500"></span>
            </div>

            {{-- En computadora, con el menú lateral, los módulos ya están en el riel: el carrusel solo en celular/tablet --}}
            <div @class(['lg:hidden' => config('app.menu_lateral', true)])>
                <x-module-carousel :modulos="$modulos" :actual="null" variante="oscuro" :dinamico="true" :inicial="$moduloAbierto" />
            </div>

            <div class="relative mx-auto flex max-w-7xl flex-col gap-6 px-4 pb-8 pt-6 sm:px-6 lg:flex-row lg:items-end lg:justify-between lg:pb-10 lg:pt-7">
                <div class="min-w-0 text-white">
                    <p class="m-0 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-kowi-300">
                        <span class="h-px w-6 bg-kowi-400"></span>
                        {{ now()->locale('es')->isoFormat('dddd, D [de] MMMM') }}
                    </p>
                    <h1 class="m-0 mt-2 text-3xl font-bold tracking-tight text-white">Hola, {{ $nombre }}</h1>
                    <p class="m-0 mt-1 text-sm text-slate-300">Busca una pantalla o entra a un módulo.</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-xs font-medium text-white backdrop-blur">
                            <i class="bi bi-grid text-indigo-200"></i> {{ $modulos->count() }} {{ $modulos->count() == 1 ? 'módulo' : 'módulos' }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-xs font-medium text-white backdrop-blur">
                            <i class="bi bi-star-fill text-kowi-300"></i> <span x-text="accesos.length + (accesos.length === 1 ? ' acceso directo' : ' accesos directos')">0 accesos directos</span>
                        </span>
                    </div>
                </div>

                {{-- Buscador --}}
                <div class="relative w-full lg:max-w-xl" @click.outside="cerrar()">
                    <div class="relative">
                        <i class="bi bi-search pointer-events-none absolute left-4 top-1/2 z-10 -translate-y-1/2 text-gray-400"></i>
                        <input
                            x-ref="buscador"
                            data-buscador-inicio
                            type="text"
                            x-model="query"
                            @input.debounce.250ms="buscar()"
                            @focus="abrir()"
                            @keydown.arrow-down.prevent="mover(1)"
                            @keydown.arrow-up.prevent="mover(-1)"
                            @keydown.enter.prevent="entrar()"
                            @keydown.escape="cerrar(); $el.blur()"
                            placeholder="Buscar pantalla… (usuarios, vacaciones, reportes)"
                            autocomplete="off"
                            aria-label="Buscar pantalla"
                            class="block h-12 w-full rounded-xl border border-transparent bg-white pl-11 pr-20 text-sm text-gray-900 shadow-lg shadow-black/20 transition placeholder:text-gray-400 focus:border-indigo-300 focus:outline-none focus:ring-0"
                        >
                        <span class="pointer-events-none absolute right-3 top-1/2 flex -translate-y-1/2 items-center gap-2">
                            <span x-show="loading" x-cloak class="block h-4 w-4 animate-spin rounded-full border-2 border-kowi-500 border-t-transparent"></span>
                            <kbd x-show="!loading" class="rounded-md border border-gray-200 bg-gray-50 px-1.5 py-0.5 font-sans text-[11px] font-medium text-gray-500 max-sm:hidden">Ctrl K</kbd>
                        </span>
                    </div>

                    {{-- Resultados --}}
                    <div
                        x-show="open && resultados.length > 0"
                        x-cloak
                        x-transition.opacity
                        class="absolute z-40 mt-2 max-h-[26rem] w-full overflow-y-auto rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl"
                    >
                        <template x-for="(p, i) in resultados" :key="p.id">
                            <div
                                class="group flex items-center gap-1 rounded-lg transition-colors"
                                :class="i === activo ? 'bg-slate-50' : 'hover:bg-slate-50'"
                                @mouseenter="activo = i"
                            >
                                <a
                                    :href="p.url"
                                    :target="p.target || '_self'"
                                    :rel="p.target === '_blank' ? 'noopener noreferrer' : null"
                                    class="flex min-w-0 flex-1 items-center gap-3 px-2.5 py-2 no-underline"
                                >
                                    <span class="pantalla-icono flex h-9 w-9 shrink-0 items-center justify-center rounded-lg" :style="tono(p.color)">
                                        <i :class="p.icon || 'bi bi-window-stack'"></i>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center gap-2">
                                            <span class="truncate text-sm font-semibold text-gray-800" x-text="p.name"></span>
                                            <span class="shrink-0 rounded-md bg-gray-100 px-1.5 py-px text-[10px] font-medium text-gray-500" x-text="p.modulo"></span>
                                        </span>
                                        <span class="block truncate text-xs text-gray-500" x-text="p.description || p.categoria"></span>
                                    </span>
                                </a>
                                <button
                                    type="button"
                                    @click="alternar(p)"
                                    class="mr-1.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition"
                                    :class="fijado(p.id) ? 'text-kowi-500 hover:bg-kowi-50' : 'text-gray-300 hover:bg-gray-100 hover:text-kowi-500'"
                                    :title="fijado(p.id) ? 'Quitar de accesos directos' : 'Agregar a accesos directos'"
                                    :aria-label="fijado(p.id) ? 'Quitar de accesos directos' : 'Agregar a accesos directos'"
                                >
                                    <i class="bi" :class="fijado(p.id) ? 'bi-star-fill' : 'bi-star'"></i>
                                </button>
                            </div>
                        </template>
                    </div>

                    {{-- Sin resultados --}}
                    <div
                        x-show="open && !loading && query.trim().length >= 2 && resultados.length === 0"
                        x-cloak
                        x-transition.opacity
                        class="absolute z-40 mt-2 w-full rounded-xl border border-gray-200 bg-white px-4 py-5 text-center shadow-xl"
                    >
                        <p class="m-0 text-sm text-gray-500">Sin resultados para “<span class="font-medium text-gray-700" x-text="query"></span>”</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== Contenido: fondo gris claro con cuadrícula tenue ===== --}}
        {{-- flex-1: ocupa el resto del alto para que la cuadrícula llegue hasta abajo --}}
        <div class="relative flex-1" style="background-image: linear-gradient(to right, rgba(15,23,42,.06) 1px, transparent 1px), linear-gradient(to bottom, rgba(15,23,42,.06) 1px, transparent 1px); background-size: 40px 40px;">
        <div class="mx-auto max-w-7xl px-4 pb-6 pt-8 sm:px-6">
            {{-- ===== Módulo elegido en el carrusel (se muestra sin recargar) ===== --}}
            <div x-show="moduloActual" x-cloak>
                <template x-if="moduloActual">
                    <div>
                        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                {{-- Sello del módulo con su ícono (mismo dibujo que x-modulo-sello :icono="true") --}}
                                <span class="relative inline-flex h-12 w-12 shrink-0 items-center justify-center" aria-hidden="true">
                                    <svg viewBox="0 0 100 100" class="absolute inset-0 h-full w-full">
                                        <path d="M50 3 90.7 26.5V73.5L50 97 9.3 73.5V26.5Z" :fill="moduloActual.color" />
                                        <path d="M50 12 83 31V69L50 88 17 69V31Z" fill="none" stroke="#fff" stroke-opacity=".32" stroke-width="2.5" />
                                    </svg>
                                    <i class="bi relative text-xl leading-none text-white" :class="moduloActual.icono"></i>
                                </span>
                                <div class="min-w-0">
                                    <h2 class="m-0 truncate text-xl font-bold tracking-tight text-gray-900" x-text="moduloActual.nombre"></h2>
                                    <p class="m-0 text-sm text-gray-600" x-text="totalPantallas(moduloActual) + (totalPantallas(moduloActual) === 1 ? ' pantalla disponible' : ' pantallas disponibles')"></p>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <button type="button" @click="seleccionarModulo(null)" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                                    <i class="bi bi-arrow-left"></i> Volver al inicio
                                </button>
                                {{-- Configuraciones: combo con las pantallas de las categorías de configuración --}}
                                <div x-show="tieneConfiguracion(moduloActual)" x-data="{ abierto: false }" @click.outside="abierto = false" @keydown.escape.window="abierto = false" class="relative">
                                    <button
                                        type="button"
                                        @click="abierto = !abierto"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-medium shadow-sm transition"
                                        :class="abierto ? 'border-indigo-600 bg-indigo-600 text-white hover:bg-indigo-700' : 'border-slate-300 bg-white text-gray-700 hover:bg-gray-50'"
                                        :aria-expanded="abierto"
                                        aria-haspopup="true"
                                    >
                                        <i class="bi bi-gear"></i> Configuraciones
                                        <i class="bi text-[10px]" :class="abierto ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
                                    </button>
                                    <div x-show="abierto" x-cloak x-transition.origin.top.right class="absolute right-0 z-30 mt-2 max-h-96 w-72 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-lg">
                                        <template x-for="cat in configuraciones(moduloActual)" :key="cat.nombre">
                                            <div class="py-1">
                                                <p class="m-0 px-3 pb-1 pt-1.5 text-[11px] font-semibold uppercase tracking-wide text-gray-500" x-show="configuraciones(moduloActual).length > 1" x-text="cat.nombre"></p>
                                                <template x-for="p in cat.pantallas" :key="p.id">
                                                    <a :href="p.url" :target="p.target" :rel="p.target === '_blank' ? 'noopener noreferrer' : null" @click="abierto = false" class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 no-underline transition hover:bg-indigo-50 hover:text-indigo-700">
                                                        <i class="w-4 text-center" :class="p.icon || 'bi bi-window-stack'" :style="'color:' + color(p.color)"></i>
                                                        <span class="min-w-0 flex-1 truncate" x-text="p.name"></span>
                                                        <i x-show="p.target === '_blank'" class="bi bi-box-arrow-up-right text-[11px] text-gray-400" title="Se abre en otra pestaña"></i>
                                                    </a>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                                <a x-show="moduloActual.url && !moduloActual.enInicio" :href="moduloActual.url" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-100 px-3 text-xs font-semibold text-indigo-700 no-underline shadow-sm transition hover:bg-indigo-200">
                                    Abrir el módulo <i class="bi bi-box-arrow-up-right"></i>
                                </a>
                            </div>
                        </div>

                        <template x-for="cat in categoriasVisibles(moduloActual)" :key="cat.nombre">
                            <section class="mb-8 last:mb-0">
                                <div class="mb-3 flex items-center gap-3">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-200 text-indigo-700"><i class="bi text-xs" :class="cat.icono"></i></span>
                                    <h3 class="m-0 text-base font-semibold text-gray-900" x-text="cat.nombre"></h3>
                                    <span class="h-px flex-1 bg-gradient-to-r from-indigo-200 to-transparent"></span>
                                </div>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                                    <template x-for="p in cat.pantallas" :key="p.id">
                                        <div class="pantalla-card group relative flex overflow-hidden rounded-xl border border-slate-300/80 bg-white shadow-[0_1px_3px_rgba(15,23,42,0.12)] transition hover:-translate-y-0.5 hover:shadow-md" :style="tono(p.color)">
                                            <span class="pantalla-barra absolute inset-y-0 left-0 w-1"></span>
                                            <a :href="p.url" :target="p.target" :rel="p.target === '_blank' ? 'noopener noreferrer' : null" class="flex min-w-0 flex-1 gap-3 p-3.5 no-underline">
                                                <span class="pantalla-icono flex h-10 w-10 shrink-0 items-center justify-center rounded-lg">
                                                    <i class="text-base" :class="p.icon || 'bi bi-window-stack'"></i>
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block truncate text-sm font-semibold text-gray-900" x-text="p.name"></span>
                                                    <span class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-gray-600" x-text="p.description || 'Sin descripción'"></span>
                                                    <i x-show="p.target === '_blank'" class="bi bi-box-arrow-up-right mt-2 inline-block text-[11px] text-gray-500" title="Se abre en otra pestaña"></i>
                                                </span>
                                            </a>
                                            <button type="button" @click="alternar(p)"
                                                class="mr-2 mt-2 flex h-7 w-7 shrink-0 items-center justify-center rounded-md transition"
                                                :class="fijado(p.id) ? 'text-kowi-500 hover:bg-kowi-50' : 'text-gray-400 hover:bg-gray-100 hover:text-kowi-500'"
                                                :title="fijado(p.id) ? 'Quitar de accesos directos' : 'Agregar a accesos directos'"
                                                :aria-label="fijado(p.id) ? 'Quitar de accesos directos' : 'Agregar a accesos directos'">
                                                <i class="bi text-sm" :class="fijado(p.id) ? 'bi-star-fill' : 'bi-star'"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </section>
                        </template>

                        <div x-show="!categoriasVisibles(moduloActual).length" class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-400/70 bg-white px-4 py-10 text-center">
                            <i class="bi bi-grid text-2xl text-gray-300"></i>
                            <p class="m-0 text-sm font-medium text-gray-700" x-text="tieneConfiguracion(moduloActual) ? 'Las pantallas de este módulo están en Configuraciones.' : 'Este módulo no tiene pantallas disponibles para tu usuario.'"></p>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Con un módulo abierto desde el servidor, el inicio arranca oculto (x-cloak) para que no se vea antes que el módulo --}}
            <div x-show="!moduloActual" @if ($moduloAbierto) x-cloak @endif>
            {{-- ===== Accesos directos ===== --}}
            <section>
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-kowi-200 text-kowi-700"><i class="bi bi-star-fill text-xs"></i></span>
                    <h2 class="m-0 text-base font-semibold text-gray-900">Accesos directos</h2>
                    <span class="h-px flex-1 bg-gradient-to-r from-kowi-200 to-transparent"></span>
                </div>

                {{-- Aviso: accesos retirados por falta de permiso --}}
                <div x-show="retirados > 0" x-cloak x-transition.opacity class="mb-3 flex items-start gap-2.5 rounded-xl border border-kowi-200 bg-kowi-50 px-4 py-3 text-xs leading-relaxed text-kowi-900">
                    <i class="bi bi-shield-exclamation mt-px text-sm text-kowi-600"></i>
                    <p class="m-0 flex-1">
                        <span x-text="retirados === 1 ? 'Quitamos 1 acceso directo' : 'Quitamos ' + retirados + ' accesos directos'"></span>
                        porque ya no tienes permiso a esa pantalla o dejó de estar disponible.
                    </p>
                    <button type="button" @click="retirados = 0" class="text-kowi-600 transition hover:text-kowi-800" aria-label="Cerrar aviso"><i class="bi bi-x-lg"></i></button>
                </div>

                {{-- Validando permisos --}}
                <div x-show="validando" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4" aria-busy="true">
                    <template x-for="n in Math.min(accesos.length || 1, 4)" :key="n">
                        <div class="h-[5.5rem] animate-pulse rounded-xl border border-slate-300/70 bg-white/80"></div>
                    </template>
                </div>

                <div x-show="!validando && accesos.length" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                    <template x-for="p in accesos" :key="p.id">
                        <div class="pantalla-card group relative flex overflow-hidden rounded-xl border border-slate-300/80 bg-white shadow-[0_1px_3px_rgba(15,23,42,0.12)] transition hover:-translate-y-0.5 hover:shadow-md" :style="tono(p.color)">
                            <span class="pantalla-barra absolute inset-y-0 left-0 w-1"></span>
                            <a
                                :href="p.url"
                                :target="p.target || '_self'"
                                :rel="p.target === '_blank' ? 'noopener noreferrer' : null"
                                class="flex min-w-0 flex-1 gap-3 p-3.5 no-underline"
                            >
                                <span class="pantalla-icono flex h-10 w-10 shrink-0 items-center justify-center rounded-lg">
                                    <i class="text-base" :class="p.icon || 'bi bi-window-stack'"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-gray-900" x-text="p.name"></span>
                                    <span class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-gray-600" x-text="p.description || 'Sin descripción'"></span>
                                    <span class="mt-2 inline-flex items-center gap-1 text-[11px] font-medium text-gray-500">
                                        <i class="bi bi-grid-3x3-gap"></i><span x-text="p.modulo"></span>
                                        <i x-show="p.target === '_blank'" class="bi bi-box-arrow-up-right ml-1" title="Se abre en otra pestaña"></i>
                                    </span>
                                </span>
                            </a>
                            <button
                                type="button"
                                @click="alternar(p)"
                                class="mr-2 mt-2 flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100"
                                title="Quitar de accesos directos"
                                aria-label="Quitar de accesos directos"
                            >
                                <i class="bi bi-x-lg text-xs"></i>
                            </button>
                        </div>
                    </template>
                </div>

                <div x-show="errorValidar" x-cloak class="flex items-center gap-3 rounded-xl border border-slate-300 bg-white px-4 py-4 text-sm text-gray-700">
                    <i class="bi bi-wifi-off text-gray-500"></i>
                    <p class="m-0 flex-1">No pudimos cargar tus accesos directos. Recarga la página para intentarlo de nuevo.</p>
                </div>

                <div x-show="!validando && !errorValidar && !accesos.length" class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-kowi-300 bg-white px-4 py-6 max-sm:text-center sm:flex-row">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-kowi-50 text-kowi-500 ring-1 ring-kowi-100">
                        <i class="bi bi-star"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="m-0 text-sm font-medium text-gray-800">Aún no tienes accesos directos</p>
                        <p class="m-0 mt-0.5 text-xs text-gray-600">Busca una pantalla y toca la estrella para fijarla aquí.</p>
                    </div>
                    <button type="button" @click="$refs.buscador.focus()" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 shadow-sm transition hover:border-kowi-200 hover:text-kowi-700">
                        <i class="bi bi-search"></i> Buscar pantalla
                    </button>
                </div>
            </section>

            {{-- ===== Módulos ===== --}}
            <section class="mt-10">
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-200 text-indigo-700"><i class="bi bi-grid-fill text-xs"></i></span>
                    <h2 class="m-0 text-base font-semibold text-gray-900">Módulos</h2>
                    <span class="h-px flex-1 bg-gradient-to-r from-indigo-200 to-transparent"></span>
                </div>

                @if ($modulos->count() > 0)
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                        @foreach ($modulos as $modulo_item)
                            @php
                                $tieneRuta = !empty($modulo_item->route_name) && \Illuminate\Support\Facades\Route::has($modulo_item->route_name);
                                // Mismo conteo que el panel del módulo (pantallas permitidas y con ruta)
                                $categoriasMod = collect($menu->firstWhere('id', (int) $modulo_item->id)['categorias'] ?? []);
                                $total = $categoriasMod->sum(fn ($c) => count($c['pantallas']));
                                // Qué hay adentro, de un vistazo (sin las de configuración, igual que el panel del módulo)
                                $resumenCategorias = $categoriasMod->reject(fn ($c) => $c['configuracion'])->pluck('nombre')->implode(' · ');
                            @endphp
                            <a
                                href="{{ $tieneRuta ? route($modulo_item->route_name) : 'javascript:void(0)' }}"
                                @click="if (!($event.ctrlKey || $event.metaKey || $event.shiftKey)) { $event.preventDefault(); seleccionarModulo(@js(mb_strtolower($modulo_item->name))) }"
                                class="group relative flex min-w-0 items-center gap-3 overflow-hidden rounded-xl border border-slate-300/80 bg-white px-4 py-5 no-underline shadow-[0_1px_3px_rgba(15,23,42,0.12)] transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md"
                            >
                                <span class="absolute inset-x-0 top-0 h-0.5 opacity-0 transition group-hover:opacity-100" style="background: {{ $modulo_item->color_hex }}"></span>
                                <x-modulo-sello :de="$modulo_item" :icono="true" class="h-12 w-12" tamano-icono="text-xl" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-gray-900">{{ $modulo_item->name }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-gray-600">
                                        @if ($total > 0)
                                            {{ $total }} {{ $total == 1 ? 'pantalla' : 'pantallas' }}
                                        @else
                                            Sin pantallas
                                        @endif
                                    </span>
                                    @if ($resumenCategorias)
                                        <span class="mt-1 block truncate text-[11px] text-gray-400" title="{{ $resumenCategorias }}">{{ $resumenCategorias }}</span>
                                    @endif
                                </span>
                                <i class="bi bi-chevron-right shrink-0 text-sm text-gray-300 transition group-hover:translate-x-0.5 group-hover:text-indigo-500"></i>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-400/70 bg-white px-4 py-10 text-center">
                        <i class="bi bi-grid text-2xl text-gray-300"></i>
                        <p class="m-0 text-sm font-medium text-gray-700">Sin módulos disponibles</p>
                        <p class="m-0 text-xs text-gray-600">No tienes módulos asignados. Solicita acceso al administrador del sistema.</p>
                    </div>
                @endif
            </section>

            </div>

            {{-- Cerrar sesión --}}
            {{-- <div class="mt-10 flex justify-end">
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-xl border border-rose-300 bg-rose-100 px-4 text-sm font-semibold text-rose-700 shadow-sm transition hover:border-rose-400 hover:bg-rose-200 hover:text-rose-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/30">
                        <i class="bi bi-box-arrow-right"></i>
                        Cerrar sesión
                    </button>
                </form>
            </div> --}}
        </div>
        </div>
    </div>

    {{-- Tarjetas de pantalla: se tiñen con el color de la pantalla (variables de tono()) --}}
    <style>
        .pantalla-card { background-image: linear-gradient(135deg, var(--c-suave) 0%, #fff 60%); }
        .pantalla-card:hover { border-color: var(--c-borde); }
        .pantalla-barra { background: var(--c); opacity: .55; transition: opacity .15s; }
        .pantalla-card:hover .pantalla-barra { opacity: 1; }
        .pantalla-icono { background: var(--c-fondo); color: var(--c); box-shadow: inset 0 0 0 1px var(--c-borde); }
    </style>

    <script>
        function inicioGsk({ colores, storageKey, searchUrl, shortcutsUrl }) {
            return {
                query: '',
                loading: false,
                open: false,
                activo: -1,
                resultados: [],
                retirados: 0,

                // Accesos directos = favoritos del usuario, guardados en la base (resources/js/favoritos.js)
                get accesos() { return Alpine.store('favoritos').lista; },
                get validando() { return !Alpine.store('favoritos').cargado; },
                get errorValidar() { return Alpine.store('favoritos').error; },

                // Módulo elegido en el carrusel o en las tarjetas: su nombre en minúsculas (null = inicio)
                menu: @js($menu),
                moduloSel: @js($moduloAbierto),
                homeUrl: @js(route('home.home')),

                get moduloActual() {
                    return this.moduloSel === null ? null : (this.menu.find(m => m.slug === this.moduloSel) || null);
                },

                existe(slug) {
                    return !!slug && this.menu.some(m => m.slug === slug);
                },

                init() {
                    // Accesos directos: la lista completa de favoritos solo se pide en el home
                    Alpine.store('favoritos').cargar();

                    // El módulo inicial (?modulo=core o el de /core) ya viene en moduloSel desde el servidor
                    history.replaceState({ ...(history.state || {}), modulo: this.moduloSel }, '');

                    // Atrás / Adelante del navegador
                    window.addEventListener('popstate', (e) => {
                        const slug = e.state && 'modulo' in e.state ? e.state.modulo : null;
                        this.moduloSel = this.existe(slug) ? slug : null;                    });
                },

                seleccionarModulo(slug) {
                    if (slug === this.moduloSel) return;
                    this.moduloSel = slug;
                    // Siempre sobre la URL del inicio: /?modulo=core (o / para el inicio)
                    const url = new URL(this.homeUrl, location.origin);
                    if (slug !== null) url.searchParams.set('modulo', slug);
                    history.pushState({ modulo: slug }, '', url);
                    this.$nextTick(() => {
                        const contenedor = this.$el.closest('.overflow-y-auto');
                        if (contenedor) contenedor.scrollTo({ top: 0, behavior: 'smooth' });
                    });
                },

                // Pantallas de la cuadrícula (las de configuración van en el combo Configuraciones)
                totalPantallas(m) {
                    return this.categoriasVisibles(m).reduce((n, c) => n + c.pantallas.length, 0);
                },

                categoriasVisibles(m) {
                    return m.categorias.filter(c => !c.configuracion);
                },

                configuraciones(m) {
                    return m ? m.categorias.filter(c => c.configuracion && c.pantallas.length) : [];
                },

                tieneConfiguracion(m) {
                    return this.configuraciones(m).length > 0;
                },

                color(c) {
                    c = (c || '').trim();
                    // En BD hay colores con nombre de Tailwind ("green", "blue-600") y también en hex ("#57534E")
                    if (/^#[0-9a-f]{6}$/i.test(c)) return c;
                    return colores[(c || 'indigo').split('-')[0]] || colores.indigo;
                },

                // Variables de color de una pantalla para .pantalla-card / .pantalla-icono (tinte suave, no relleno sólido como los módulos)
                tono(c) {
                    const h = this.color(c);
                    return { '--c': h, '--c-suave': h + '12', '--c-fondo': h + '1f', '--c-borde': h + '4d' };
                },

                // "/" o Ctrl/Cmd + K enfocan el buscador
                atajo(e) {
                    const escribiendo = ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) || e.target.isContentEditable;
                    if ((e.key === 'k' && (e.ctrlKey || e.metaKey)) || (e.key === '/' && !escribiendo)) {
                        e.preventDefault();
                        this.$refs.buscador.focus();
                    }
                },

                buscar() {
                    const q = this.query.trim();
                    this.activo = -1;
                    if (q.length < 2) {
                        this.resultados = [];
                        this.open = false;
                        return;
                    }
                    this.loading = true;
                    this.open = true;
                    fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                        })
                        .then(r => r.ok ? r.json() : [])
                        .then(data => { this.resultados = data || []; this.activo = this.resultados.length ? 0 : -1; })
                        .catch(() => { this.resultados = []; })
                        .finally(() => { this.loading = false; });
                },

                mover(paso) {
                    if (!this.resultados.length) return;
                    this.open = true;
                    this.activo = (this.activo + paso + this.resultados.length) % this.resultados.length;
                },

                entrar() {
                    const p = this.resultados[this.activo];
                    if (!p) return;
                    if (p.target === '_blank') window.open(p.url, '_blank', 'noopener');
                    else window.location.href = p.url;
                },

                abrir() { if (this.resultados.length > 0) this.open = true; },
                cerrar() { this.open = false; },

                fijado(id) { return Alpine.store('favoritos').tiene(id); },

                alternar(p) {
                    const { id, name, description, url, target, icon, color, modulo } = p;
                    Alpine.store('favoritos').alternar({ id, name, description, url, target, icon, color, modulo });
                },
            };
        }
    </script>
</x-app-module-layout>
