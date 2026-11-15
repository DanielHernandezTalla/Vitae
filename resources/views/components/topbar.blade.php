@props([
    'modulo' => null,
    // Con menú lateral (x-navegacion.lateral): se oculta en escritorio y en celular lleva el botón ☰
    'lateral' => false,
])

@php
    $hrefInicio = $modulo && !empty($modulo->route_name) && \Illuminate\Support\Facades\Route::has($modulo->route_name)
        ? route($modulo->route_name)
        : route('home.home');

    // En el inicio general, o en un módulo cuya página principal abre el inicio (HomeController::MODULOS_EN_INICIO),
    // la barra lleva el logotipo GSK; dentro de una pantalla de módulo, el sello y el nombre del módulo
    $enInicio = !$modulo || (
        in_array(mb_strtolower($modulo->name), \Modules\Core\Http\Controllers\HomeController::MODULOS_EN_INICIO, true)
        && !empty($modulo->route_name) && request()->routeIs($modulo->route_name)
    );
    $colorLinea = $enInicio ? '#4338CA' : $modulo->color_hex;
@endphp

<header @class([
    'relative z-40 flex shrink-0 items-center justify-between gap-3 border-b border-white/10 bg-gradient-to-r from-slate-800 via-slate-900 to-gray-900 px-4 py-2.5 shadow-md',
    'lg:hidden' => $lateral,
])>
    @if ($lateral)
        <button
            type="button"
            class="-ml-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-white transition-colors hover:bg-white/10"
            x-data
            @click="$dispatch('menu-lateral:abrir')"
            aria-label="Abrir menú"
        >
            <i class="bi bi-list text-2xl"></i>
        </button>
    @endif

    {{-- Logo --}}
    <a
        href="{{ $hrefInicio }}"
        class="mr-auto flex min-w-0 items-center gap-3"
        title="{{ $modulo ? 'Ir al inicio de ' . $modulo->name : 'Ir al inicio' }}"
    >
        {{-- El logo corporativo está hecho para fondo claro (contorno naranja/blanco): va sobre un recuadro blanco --}}
        <span class="flex shrink-0 items-center rounded-lg bg-white px-2 py-1 shadow-sm ring-1 ring-white/20">
            <img
                src="{{ asset('images/brand/logo-kowi-96.png') }}"
                alt="Kowi"
                class="h-7 w-auto object-contain"
            >
        </span>
        <span class="h-8 w-px shrink-0 bg-white/15"></span>
        @if ($enInicio)
        {{-- Logotipo GSK en negativo (manual de identidad, sección 01) --}}
        <span class="flex shrink-0 items-center gap-2.5">
            <img src="{{ asset('images/brand/gsk-mark-white.svg') }}" alt="" class="h-8 w-8">
            <span class="flex flex-col justify-center gap-[5px]">
                <span class="block font-marca text-lg font-extrabold leading-none tracking-[0.02em] text-white [font-stretch:125%]">MTISS</span>
                <span class="block font-marca text-[8px] font-semibold leading-none uppercase tracking-[0.26em] text-indigo-200 [font-stretch:110%] max-sm:hidden">ERP MTISS</span>
            </span>
        </span>
        @else
        {{-- Módulo actual: sello con su ícono + nombre --}}
        <span class="flex min-w-0 items-center gap-2.5">
            <x-modulo-sello :de="$modulo" :icono="true" class="h-8 w-8" tamano-icono="text-sm" />
            <span class="truncate text-base font-semibold text-white">{{ $modulo->name }}</span>
        </span>
        @endif
    </a>

    {{-- Línea del color del módulo bajo la barra --}}
    <span class="pointer-events-none absolute inset-x-0 -bottom-px h-[3px]" style="background: {{ $colorLinea }}" aria-hidden="true"></span>

    @if ($lateral)
        {{-- Buscador global (x-navegacion.buscador) --}}
        <button
            type="button"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-white transition-colors hover:bg-white/10"
            x-data
            @click="$dispatch('buscador:abrir')"
            aria-label="Buscar pantalla"
        >
            <i class="bi bi-search text-lg"></i>
        </button>
    @endif

    {{-- Opciones generales + usuario --}}
    <div
        class="relative"
        x-data="{
            open: false,
            instalable: !!window.instalarPwa,
            async instalar() {
                const aviso = window.instalarPwa;
                this.open = false;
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
            @click="open = !open"
            class="flex items-center gap-2 rounded-full border border-white/15 bg-white/5 py-1 pl-1 pr-3 text-left transition-colors hover:bg-white/10"
        >
            @if ($fotoUsuario = Auth::user()->fotoUrl())
                <img src="{{ $fotoUsuario }}" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover">
            @else
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-blue-500 text-sm font-bold text-white">
                    {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                </span>
            @endif
            <span class="hidden min-w-0 leading-tight sm:block">
                <span class="block truncate text-xs font-bold text-white">{{ Auth::user()->name }}</span>
                <span class="block truncate text-[10px] text-slate-400">{{ Auth::user()->puesto() ?? 'Sin puesto registrado' }}</span>
            </span>
            <i class="bi bi-chevron-down text-[10px] text-slate-300"></i>
        </button>

        {{-- Dropdown de opciones generales --}}
        <div
            x-show="open"
            x-cloak
            @click.away="open = false"
            x-transition
            class="absolute right-0 top-full z-50 mt-2 w-60 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 shadow-xl"
        >
            <div class="border-b border-gray-100 px-4 py-2.5">
                <p class="m-0 truncate text-sm font-semibold text-gray-800">{{ Auth::user()->name }}</p>
                <p class="m-0 truncate text-xs text-gray-500">{{ Auth::user()->email }}</p>
            </div>

            <a
                href="{{ route('home.home') }}"
                class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-600 transition-colors hover:bg-indigo-50 hover:text-indigo-600"
            >
                <i class="bi bi-house-door text-base"></i>
                Inicio
            </a>

            <a
                href="{{ route('perfil.index') }}"
                class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-600 transition-colors hover:bg-indigo-50 hover:text-indigo-600"
            >
                <i class="bi bi-person-circle text-base"></i>
                Mi perfil
            </a>

            {{-- Solo aparece cuando el navegador permite instalar GSK como app (Chrome / Edge / Android) --}}
            <button
                type="button"
                x-show="instalable"
                @click="instalar()"
                class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm text-gray-600 transition-colors hover:bg-indigo-50 hover:text-indigo-600"
            >
                <i class="bi bi-download text-base"></i>
                Instalar ERP MTISS en este equipo
            </button>

            <form
                action="{{ route('logout') }}"
                method="POST"
                class="m-0 border-t border-gray-100"
            >
                @csrf
                <button
                    type="submit"
                    class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm text-rose-500 transition-colors hover:bg-rose-50"
                >
                    <i class="bi bi-box-arrow-right text-base"></i>
                    Cerrar sesión
                </button>
            </form>
        </div>
    </div>
</header>
