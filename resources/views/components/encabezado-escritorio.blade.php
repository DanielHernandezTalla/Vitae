{{--
    Encabezado de computadora (lg+), diseño v1.2: renglón chico arriba (sección o fecha), título grande a la izquierda y
    las acciones de la pantalla a la derecha. En celular no se ve (ahí va x-encabezado-movil).
    :botones = los mismos de x-encabezado-movil (name, icon bi-*, href, onclick, title, badge). El que lleva badge
    (la campana de Hoy) va como botón redondo; los demás como píldora con texto, el primero azul.
    modal = id del modal que abre el botón (administración). ancho = clase del ancho máximo.
    :regresar = URL de la pantalla de la que cuelga un detalle (sale "‹ Regresar" arriba del título).
--}}
@props(['titulo', 'antetitulo' => null, 'subtitulo' => null, 'botones' => [], 'regresar' => null, 'ancho' => 'max-w-[1080px]'])

@php
    $redondos = collect($botones)->filter(fn ($b) => array_key_exists('badge', $b));
    $pildoras = collect($botones)->reject(fn ($b) => array_key_exists('badge', $b))->values();
@endphp

<header class="hidden lg:block">
    <div class="{{ $ancho }} mx-auto flex w-full flex-wrap items-end gap-4 px-10 pb-6 pt-8">
        <div class="min-w-0 flex-1">
            @if ($regresar)
                <a href="{{ $regresar }}" class="mb-1 inline-flex items-center gap-0.5 text-sm text-azul no-underline hover:underline">
                    <x-lucide-chevron-left class="h-4 w-4" />Regresar
                </a>
            @elseif ($antetitulo)
                <p class="m-0 mb-0.5 text-sm text-muted">{{ $antetitulo }}</p>
            @endif
            <h1 class="m-0 truncate text-[34px] font-semibold leading-[1.15] tracking-[-0.02em] text-ink">{{ $titulo }}</h1>
            @if ($subtitulo)
                <p class="m-0 mt-1 text-[15px] text-muted">{{ $subtitulo }}</p>
            @endif
        </div>
        @if ($botones)
            <div class="flex items-center gap-2.5">
                @foreach ($redondos as $b)
                    @include('components.partials.encabezado-boton', ['b' => $b])
                @endforeach
                @foreach ($pildoras as $i => $b)
                    <a href="{{ $b['href'] ?? '#' }}" @if (! empty($b['onclick'])) onclick="{{ $b['onclick'] }}" @endif
                        @if (! empty($b['modal'])) data-modal-toggle="{{ $b['modal'] }}" @endif
                        @if (! empty($b['title'])) title="{{ $b['title'] }}" @endif
                        class="{{ $i === 0 ? 'v-btn-principal' : 'v-btn-secundario' }} no-underline">
                        <i class="bi bi-{{ $b['icon'] ?? 'plus-lg' }} text-base leading-none" aria-hidden="true"></i>{{ $b['name'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</header>
