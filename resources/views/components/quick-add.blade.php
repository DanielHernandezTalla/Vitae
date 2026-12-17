{{--
    Captura rápida (celular): botón "+" a la derecha de la barra de pestañas, que abre una hoja con
    Pendiente, Gasto y Entrada de diario (solo lo que el usuario tiene permitido).
    Pendiente abre la hoja de nuevo pendiente de Tareas (?nueva=1); Gasto y Diario llegan con sus fases.
--}}
@php
    $usuario = auth()->user();
    $opciones = collect([
        ['Pendiente', 'tareas', 'tareas.index', 'square-check-big', ['nueva' => 1]],
        ['Gasto', 'finanzas', 'finanzas.index', 'banknote'],
        ['Entrada de diario', 'diario', 'diario.index', 'notebook-pen'],
    ])->filter(fn ($o) => $usuario?->can($o[1]) && Route::has($o[2]));
@endphp

@if ($opciones->isNotEmpty())
    <button type="button" x-data @click="$dispatch('hoja:abrir', 'captura-rapida')"
        class="v-vidrio fixed right-4 z-30 flex h-[62px] w-[62px] items-center justify-center rounded-full text-azul transition-transform active:scale-95 lg:hidden"
        style="bottom: calc(14px + env(safe-area-inset-bottom))">
        <x-lucide-plus class="h-[26px] w-[26px]" />
        <span class="sr-only">Captura rápida</span>
    </button>

    <x-bottom-sheet nombre="captura-rapida" titulo="¿Qué quieres anotar?">
        <div class="v-lista v-lista-teja !bg-soft/60">
            @foreach ($opciones as $o)
                @php [$texto, $permiso, $ruta, $icono] = $o;
                    $tono = ['tareas' => '#2B62C9', 'finanzas' => '#2F7A58', 'diario' => '#7A5BB5'][$permiso]; @endphp
                {{-- En Tareas no recarga: abre la hoja de nuevo pendiente ahí mismo --}}
                <a href="{{ route($ruta, $o[4] ?? []) }}"
                    @if ($ruta === 'tareas.index') @click="if (window.location.pathname.startsWith('/tareas')) { $event.preventDefault(); window.cerrarHoja('captura-rapida'); window.dispatchEvent(new CustomEvent('tareas:nueva')); }" @endif
                    {{-- Gasto: abre la hoja de captura de dinero ahí mismo, desde cualquier pantalla --}}
                    @if ($ruta === 'finanzas.index') @click.prevent="window.dispatchEvent(new CustomEvent('finanzas:capturar', { detail: { tipo: 'expense' } }))" @endif
                    class="v-fila !min-h-[58px]">
                    <span class="v-teja" style="background: {{ $tono }}">
                        <x-dynamic-component :component="'lucide-' . $icono" class="h-[19px] w-[19px]" />
                    </span>
                    {{ $texto }}
                    <x-lucide-chevron-right class="ml-auto h-5 w-5 text-muted" />
                </a>
            @endforeach
        </div>
    </x-bottom-sheet>
@endif

{{-- Hoja de Gasto / Ingreso / Transferencia (también la abren los botones de Finanzas en escritorio) --}}
<x-captura-dinero />
