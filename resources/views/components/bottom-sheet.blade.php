{{--
    Hoja inferior: en celular sube desde abajo (250 ms) con asa y se cierra deslizando hacia abajo, tocando el
    fondo o con Escape. En escritorio (lg+) se muestra como modal centrado.

    <x-bottom-sheet nombre="nueva-tarea" titulo="Nuevo pendiente"> ...formulario... </x-bottom-sheet>
    Abrir:  <button x-data @click="$dispatch('hoja:abrir', 'nueva-tarea')">   (o window.abrirHoja('nueva-tarea'))
    Cerrar: $dispatch('hoja:cerrar', 'nueva-tarea'), o cualquier [data-cerrar-hoja] dentro de la hoja.
--}}
@props(['nombre', 'titulo' => null])

<div x-data="vitaeHoja(@js($nombre))" x-cloak x-show="abierta"
    @hoja:abrir.window="$event.detail === nombre && abrir()"
    @hoja:cerrar.window="$event.detail === nombre && cerrar()"
    @keydown.escape.window="abierta && cerrar()"
    class="fixed inset-0 z-50 flex items-end justify-center lg:items-center lg:p-6"
    role="dialog" aria-modal="true" @if ($titulo) aria-label="{{ $titulo }}" @endif>

    <div x-show="abierta" x-transition.opacity.duration.200ms class="absolute inset-0 bg-black/45" @click="cerrar()"></div>

    <div x-show="abierta" x-ref="panel"
        x-transition:enter="transition ease-out duration-[250ms]"
        x-transition:enter-start="translate-y-full lg:translate-y-4 lg:opacity-0"
        x-transition:enter-end="translate-y-0 lg:opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-y-0 lg:opacity-100"
        x-transition:leave-end="translate-y-full lg:translate-y-4 lg:opacity-0"
        :style="arrastre > 0 ? { transform: `translateY(${arrastre}px)`, transition: 'none' } : {}"
        @click="$event.target.closest('[data-cerrar-hoja]') && cerrar()"
        style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom))"
        {{ $attributes->merge(['class' => 'relative max-h-[92vh] w-full overflow-y-auto rounded-t-[24px] bg-surface px-5 shadow-xl lg:max-w-[480px] lg:rounded-[22px] lg:px-6 lg:shadow-[0_24px_60px_rgba(0,0,0,0.22)]']) }}>

        {{-- Asa: arrastrarla hacia abajo cierra la hoja --}}
        <div class="sticky top-0 z-10 -mx-5 flex justify-center bg-surface pb-2 pt-3 lg:hidden"
            @touchstart.passive="empezarArrastre($event)" @touchmove.passive="moverArrastre($event)" @touchend="soltarArrastre()">
            <span class="h-[5px] w-9 rounded-full bg-borde/70"></span>
        </div>

        @if ($titulo)
            <div class="flex items-center justify-between gap-3 pb-4 lg:pt-6">
                <h2 class="text-xl font-semibold leading-tight tracking-[-0.02em] text-ink">{{ $titulo }}</h2>
                <button type="button" @click="cerrar()" class="flex h-9 w-9 items-center justify-center rounded-full bg-soft text-muted hover:text-ink">
                    <x-lucide-x class="h-[18px] w-[18px]" />
                    <span class="sr-only">Cerrar</span>
                </button>
            </div>
        @endif

        {{ $slot }}
    </div>
</div>
