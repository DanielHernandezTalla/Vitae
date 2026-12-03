{{--
    Estado vacío: una línea que explica y, si aplica, un botón para empezar. Nunca una pantalla en blanco.
    Por defecto lleva un destello chico (tarjetas). Con :ilustracion="true" (pantallas completas) lleva el círculo con el
    patrón Puntos de la semana y el isotipo al centro.

    <x-estado-vacio texto="Aún no tienes pendientes." boton="Agregar pendiente" :href="route('tareas.index')" />
    <x-estado-vacio ilustracion titulo="Aún no tienes pendientes" texto="…" />
--}}
@props(['texto', 'titulo' => null, 'boton' => null, 'href' => null, 'ilustracion' => false])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-3 px-4 py-8 text-center']) }}>
    @if ($ilustracion)
        <div class="relative mb-1 flex h-36 w-36 items-center justify-center overflow-hidden rounded-full border border-soft bg-canvas"
            style="background-image: url('{{ asset('images/brand/vitae-puntos.svg') }}'); background-size: 196px 196px; background-position: center">
            <span class="flex h-[76px] w-[76px] items-center justify-center rounded-full bg-surface ring-8 ring-surface/70">
                <img src="{{ asset('images/brand/vitae-isotipo.svg') }}" alt="" class="h-14 w-14 dark:hidden">
                <img src="{{ asset('images/brand/vitae-isotipo-claro.svg') }}" alt="" class="hidden h-14 w-14 dark:block">
            </span>
        </div>
    @else
        <x-destello class="h-8 w-8" />
    @endif
    @if ($titulo)
        <h2 class="m-0 font-titulo text-[28px] leading-none text-ink">{{ $titulo }}</h2>
    @endif
    <p class="m-0 max-w-xs text-[15px] text-muted">{{ $texto }}</p>
    {{ $slot }}
    @if ($boton && $href)
        <a href="{{ $href }}" class="v-btn-secundario no-underline">{{ $boton }}</a>
    @endif
</div>
