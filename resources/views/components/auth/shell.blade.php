{{--
    Pantallas de autenticación de Vitae (login, recuperar contraseña, verificar correo).
    El cielo (<x-auth.cielo>) cambia con la hora y llena la pantalla; el formulario va encima, en una tarjeta de vidrio.
    Computadora: a la izquierda el logo, el título de resources/brand/apps.json → login y la frase; a la derecha la tarjeta.
    Celular: arriba solo el logo y debajo la tarjeta; el único título es el del formulario.

    pwa = clave de apps.json (por defecto la app principal). Slot "vitrina": contenido extra bajo el mensaje (escritorio).
    Slot "encabezado": reemplaza el título y el subtítulo (el login pone ahí el saludo y la cuenta recordada).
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

<div class="relative flex min-h-screen flex-col overflow-hidden lg:flex-row">
    <x-auth.cielo />

    <section class="relative shrink-0 text-[color:var(--cielo-texto)] lg:flex-1">
        <div class="flex flex-col items-center px-6 pt-10 lg:items-start lg:px-16 lg:pt-14">
            <span class="v-cielo-logo">
                <x-vitae-logo :tam="38" tono="oscuro" />
                <x-vitae-logo :tam="38" />
            </span>
            @if ($login)
                <p class="m-0 mt-[52px] hidden text-[42px] font-medium leading-[1.12] tracking-[-0.026em] lg:block">{{ $login['titulo'][0] }}<br>{{ $login['titulo'][1] }}</p>
            @endif
            <p class="m-0 mt-3.5 hidden text-[17px] lg:block">Importa la constancia, no la perfección.</p>
            {{ $vitrina ?? '' }}
        </div>
    </section>

    {{-- Formulario: tarjeta de vidrio. En celular empieza sobre los cerros (306 px, donde acaba el anillo) --}}
    <section class="relative flex flex-1 items-start justify-center px-3 pb-10 pt-[226px] lg:flex-none lg:items-center lg:py-10 lg:pl-0 lg:pr-[5.6vw]"
        style="padding-bottom: max(2.5rem, env(safe-area-inset-bottom))">
        <div class="v-cristal w-full max-w-[460px] px-[18px] py-[22px] lg:w-[460px] lg:px-[30px] lg:py-8">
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
        </div>
    </section>
</div>
