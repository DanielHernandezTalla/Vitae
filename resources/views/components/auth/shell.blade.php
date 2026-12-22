{{--
    Pantallas de autenticación de Vitae (login, recuperar contraseña, verificar correo).
    El cielo (<x-auth.cielo>) cambia con la hora y se difumina hacia el formulario, que va sobre el fondo liso.
    Computadora: cielo a la izquierda con el logo, el título de resources/brand/apps.json → login y la frase.
    Celular: cielo arriba solo con el logo; el único título es el del formulario.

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

<div class="relative flex min-h-screen flex-col bg-canvas lg:flex-row">
    {{-- Cielo según la hora --}}
    <section class="relative h-[330px] shrink-0 overflow-hidden lg:absolute lg:inset-y-0 lg:left-0 lg:h-auto lg:w-[62.5%]">
        <x-auth.cielo />
        <div class="relative flex flex-col items-center px-6 pt-10 text-[color:var(--cielo-texto)] lg:items-start lg:px-16 lg:pt-14">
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

    {{-- Formulario --}}
    <section class="relative flex flex-1 items-start justify-center px-5 pb-10 pt-3 lg:ml-auto lg:w-[42%] lg:flex-none lg:items-center lg:px-10 lg:pt-10"
        style="padding-bottom: max(2.5rem, env(safe-area-inset-bottom))">
        <div class="w-full max-w-[420px]">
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

            <p class="m-0 mt-8 text-center text-xs text-muted">&copy; {{ date('Y') }} Vitae</p>
        </div>
    </section>
</div>
