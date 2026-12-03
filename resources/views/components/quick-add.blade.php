{{--
    Captura rápida (celular): botón "+" dorado flotando sobre la barra de pestañas, que abre una hoja con
    Pendiente, Gasto y Entrada de diario (solo lo que el usuario tiene permitido).
    Fase 0: cada opción lleva a su sección; las capturas en la hoja llegan con cada módulo.
--}}
@php
    $usuario = auth()->user();
    $opciones = collect([
        ['Pendiente', 'tareas', 'tareas.index', 'square-check-big'],
        ['Gasto', 'finanzas', 'finanzas.index', 'banknote'],
        ['Entrada de diario', 'diario', 'diario.index', 'notebook-pen'],
    ])->filter(fn ($o) => $usuario?->can($o[1]) && Route::has($o[2]));
@endphp

@if ($opciones->isNotEmpty())
    <button type="button" x-data @click="$dispatch('hoja:abrir', 'captura-rapida')"
        class="fixed right-4 z-30 flex h-14 w-14 items-center justify-center rounded-full bg-gold text-[#1E2A44] shadow-lg shadow-[#1E2A44]/20 transition-transform active:scale-95 lg:hidden"
        style="bottom: calc(76px + env(safe-area-inset-bottom))">
        <x-lucide-plus class="h-7 w-7" stroke-width="2.25" />
        <span class="sr-only">Captura rápida</span>
    </button>

    <x-bottom-sheet nombre="captura-rapida" titulo="¿Qué quieres anotar?">
        <div class="grid gap-2">
            @foreach ($opciones as [$texto, $permiso, $ruta, $icono])
                <a href="{{ route($ruta) }}"
                    class="flex min-h-[56px] items-center gap-3 rounded-2xl border border-soft px-4 text-base font-semibold text-ink transition-colors hover:bg-soft/50">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-soft">
                        <x-dynamic-component :component="'lucide-' . $icono" class="h-5 w-5" />
                    </span>
                    {{ $texto }}
                    <x-lucide-chevron-right class="ml-auto h-5 w-5 text-muted" />
                </a>
            @endforeach
        </div>
    </x-bottom-sheet>
@endif
