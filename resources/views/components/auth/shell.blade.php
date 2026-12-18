{{--
    Pantallas de autenticación de Vitae (login, recuperar contraseña, verificar correo).
    Escritorio: a la izquierda la escena del amanecer (el sol sale dentro del anillo del día) con el logo, el mensaje de
    resources/brand/apps.json → login y la frase; a la derecha, la tarjeta con el formulario.
    Celular: la escena arriba y la tarjeta encima, como hoja que sube.

    pwa = clave de apps.json (por defecto la app principal). Slot "vitrina": contenido extra bajo el mensaje (escritorio).
    Slot "encabezado": reemplaza el título y el subtítulo (el login pone ahí el saludo y la cuenta recordada).
    Celular (Diseño móvil): sin tarjeta, el formulario va directo sobre la hoja gris, con letra más fina.
--}}
@props([
    'title',
    'subtitle' => null,
    'pwa' => 'gsk',
])

@php
    $datosApp = config('apps.' . ($pwa ?: 'gsk'));
    $login = $datosApp['login'] ?? null;
@endphp

<div class="relative flex min-h-screen flex-col bg-canvas lg:flex-row">
    {{-- Escena --}}
    <section class="relative h-[300px] shrink-0 overflow-hidden bg-[#1E2A44] text-white lg:h-auto lg:w-[54%]">
        <img src="{{ asset('images/brand/vitae-amanecer.svg') }}" alt=""
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-bottom">
        {{ $fondo ?? '' }}
        <div class="relative flex flex-col gap-4 px-6 pt-8 sm:px-10 lg:px-16 lg:pt-14">
            <x-vitae-logo :tam="44" />
            @if ($login)
                <h2 class="m-0 mt-3 max-w-lg font-titulo text-[34px] font-medium leading-none text-white lg:mt-10 lg:text-[60px]">
                    {{ $login['titulo'][0] }} {{ $login['titulo'][1] }}
                </h2>
                <p class="m-0 hidden max-w-md text-lg leading-relaxed text-[#C5CFDF] lg:block">{{ $login['texto'] }}</p>
            @endif
            <p class="m-0 hidden font-mano text-[30px] font-bold leading-tight text-[#F0BC55] lg:block">Importa la constancia, no la perfección.</p>
            {{ $vitrina ?? '' }}
        </div>
    </section>

    {{-- Tarjeta --}}
    <section class="relative -mt-7 flex flex-1 items-start justify-center rounded-t-[28px] bg-canvas px-5 pb-10 pt-7 lg:mt-0 lg:items-center lg:rounded-none lg:px-10"
        style="padding-bottom: max(2.5rem, env(safe-area-inset-bottom))">
        <div class="w-full max-w-[420px] lg:rounded-[24px] lg:border lg:border-soft lg:bg-surface lg:px-9 lg:py-10">
            @isset($encabezado)
                {{ $encabezado }}
            @else
                <h1 class="m-0 text-[28px] font-semibold leading-tight tracking-[-0.02em] text-ink">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="m-0 mt-1.5 text-[15px] leading-relaxed text-muted">{{ $subtitle }}</p>
                @else
                    <p class="m-0 mt-1.5 text-[15px] text-muted">Entra con tu cuenta para ver tu día.</p>
                @endif
            @endisset

            <div class="mt-6">
                @if (session('status'))
                    <x-auth.alert type="success">{{ session('status') }}</x-auth.alert>
                @endif

                {{ $slot }}
            </div>

            <p class="m-0 mt-8 text-center text-xs text-muted lg:mt-6 lg:border-t lg:border-soft lg:pt-4">&copy; {{ date('Y') }} Vitae</p>
        </div>
    </section>
</div>
