{{--
    Contenedor de las pantallas de autenticación: foto de fondo (images/kowi.jpg) con una capa
    gris/índigo y una sola tarjeta centrada con el formulario.

    pwa="chat" (clave de resources/brand/apps.json): la tarjeta lleva el ícono de esa app y la franja de su color.
    Slot "vitrina": en escritorio, a la izquierda van los textos de la app (apps.json → login) y esta vista de ejemplo.
    Slot "fondo": capas extra sobre la foto (p. ej. los cerditos del chat).
--}}
@props([
    'title',
    'subtitle' => null,
    'pwa' => null,
])

@php
    $datosApp = $pwa ? config("apps.$pwa") : null;
@endphp

<div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6 lg:px-10">
    {{-- Fondo --}}
    <img src="{{ asset('images/kowi.jpg') }}" alt="" aria-hidden="true" fetchpriority="high"
        class="pointer-events-none fixed inset-0 h-full w-full object-cover object-[60%_40%]">
    <div class="pointer-events-none fixed inset-0 bg-gradient-to-br from-gray-900/80 via-gray-900/60 to-indigo-950/70"></div>
    {{ $fondo ?? '' }}

    <div @class(['relative flex w-full items-center justify-center', 'max-w-6xl gap-16 lg:justify-between' => isset($vitrina)])>
        @if (isset($vitrina) && $datosApp)
            {{-- Presentación de la app (escritorio) --}}
            <section class="hidden max-w-md flex-1 text-white lg:block" aria-hidden="true">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/90 ring-1 ring-white/15">
                    <span class="h-1.5 w-1.5 rounded-full" style="background: {{ $datosApp['claro'] }}; box-shadow: 0 0 8px 2px {{ $datosApp['claro'] }}b3"></span>
                    {{ $datosApp['nombre'] }} · {{ $datosApp['login']['etiqueta'] }}
                </span>
                <h2 class="mt-5 text-4xl font-bold leading-[1.1] tracking-tight">
                    {{ $datosApp['login']['titulo'][0] }}<br><span class="bg-clip-text text-transparent" style="background-image: linear-gradient(90deg, #c7d2fe, {{ $datosApp['claro'] }})">{{ $datosApp['login']['titulo'][1] }}</span>
                </h2>
                <p class="mt-4 text-[15px] leading-relaxed text-white/70">{{ $datosApp['login']['texto'] }}</p>

                {{ $vitrina }}
            </section>
        @endif

        {{-- Tarjeta --}}
        <div class="relative w-full max-w-[420px]">
            <div class="relative overflow-hidden rounded-2xl bg-white px-7 py-9 shadow-[0_25px_60px_-15px_rgba(0,0,0,0.5)] sm:px-9 sm:py-11">
                @if ($datosApp && $datosApp['glifo'])
                    <span class="absolute inset-x-0 top-0 h-1" style="background-image: linear-gradient(90deg, #5850ec, {{ $datosApp['color'] }})"></span>
                @else
                    <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-600 via-indigo-500 to-kowi-500"></span>
                @endif

                <div class="text-center">
                    @if ($datosApp)
                        <div class="inline-flex items-center gap-3 rounded-2xl border border-kowi-200 bg-gradient-to-br from-kowi-50 to-white px-5 py-3 shadow-sm ring-4 ring-kowi-50/60">
                            <img src="{{ asset('images/brand/logo-kowi-96.png') }}" alt="Kowi" width="87" height="48" class="h-12 w-auto">
                            <span class="h-9 w-px bg-kowi-200"></span>
                            <img src="{{ asset("images/apps/$pwa/icon.svg") }}?v={{ $datosApp['version'] }}" alt="{{ $datosApp['nombre'] }}" width="40" height="40" class="h-10 w-10">
                        </div>
                    @else
                        <div class="inline-flex items-center justify-center rounded-2xl border border-kowi-200 bg-gradient-to-br from-kowi-50 to-white px-6 py-3 shadow-sm ring-4 ring-kowi-50/60">
                            <img src="{{ asset('images/brand/logo-kowi-96.png') }}" alt="Kowi" width="87" height="48" class="h-12 w-auto">
                        </div>
                    @endif

                    <h1 class="mt-6 text-2xl font-semibold tracking-tight text-gray-900">{{ $title }}</h1>
                    <p class="mt-2 flex items-center justify-center gap-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-kowi-600">
                        <span class="h-px w-6 bg-kowi-400"></span>
                        {{ now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}
                        <span class="h-px w-6 bg-kowi-400"></span>
                    </p>
                    @if ($subtitle)
                        <p class="mt-4 text-sm leading-relaxed text-gray-500">{{ $subtitle }}</p>
                    @endif
                </div>

                <div class="mt-8">
                    @if (session('status'))
                        <x-auth.alert type="success">{{ session('status') }}</x-auth.alert>
                    @endif

                    {{ $slot }}
                </div>

                <p class="mt-6 border-t border-gray-100 pt-4 text-center text-xs text-gray-400">&copy; {{ date('Y') }} Grupo Kowi</p>
            </div>
        </div>
    </div>
</div>
