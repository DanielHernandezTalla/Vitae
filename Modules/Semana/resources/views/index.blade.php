{{--
    Mi semana: tu hoja "Mi semana organizada" con lo que vas a hacer y lo que hiciste.
    Una sola vista para celular y computadora: partials/semana-bloques (mapa de la semana, horas por etiqueta, agenda
    del día y pendientes) y las notas de la semana abajo.
    Tocar una actividad abre su hoja: marcar hecha u omitida, o cambiarla solo esta semana. Lógica: semanaApp.
--}}
@php
    $rango = \App\Support\DiasSemana::rango($lunes);
@endphp

<x-vitae-layout titulo="Mi semana" seccion="semana" :subtitulo="'Semana del ' . $rango"
    :botones="[['name' => 'Agregar actividad', 'icon' => 'plus-lg', 'href' => '#', 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'semana:nueva\'))']]">

    <div x-data="semanaApp(@js($datos))" @semana:nueva.window="nueva()" class="space-y-4">

        @include('semana::partials.semana-bloques')

        {{-- Notas de la semana --}}
        @if ($notas->isNotEmpty())
            <div class="v-seccion"><h2>Notas de la semana</h2></div>
            <div class="!mt-0 grid gap-2 md:grid-cols-2 lg:gap-4">
                @foreach ($notas as $nota)
                    <section class="v-tarjeta">
                        <span class="v-etiqueta">{{ $nota->title }}</span>
                        <ul class="m-0 mt-1 space-y-1.5 pl-5 text-[15px] leading-relaxed text-muted">
                            @foreach ($nota->lines() as $linea)
                                <li>{{ $linea }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @endif

        <section class="v-tarjeta" x-show="!filas.length" x-cloak>
            <x-estado-vacio ilustracion titulo="Tu semana está vacía" texto="Arma tu semana tipo una vez y se repetirá cada semana.">
                <a href="{{ route('semana.plantilla') }}" class="v-btn-secundario no-underline">Armar mi semana tipo</a>
            </x-estado-vacio>
        </section>

        {{-- Hoja: una actividad de esta semana --}}
        <x-bottom-sheet nombre="actividad" titulo="Actividad de esta semana">
            <template x-if="form">
                <form @submit.prevent="guardar()">
                    <template x-if="form.id && !esFuturo(form.date)">
                        <div class="mb-5 grid grid-cols-2 gap-2">
                            <button type="button" @click="marcar(entradas.find(x => x.id === form.id), 'done')"
                                class="v-btn !min-h-[48px]" :class="form.status === 'done' ? 'bg-boton text-white' : 'bg-soft text-ink'">
                                <x-lucide-check class="h-5 w-5" /> Hecha
                            </button>
                            <button type="button" @click="marcar(entradas.find(x => x.id === form.id), 'skipped')"
                                class="v-btn !min-h-[48px]" :class="form.status === 'skipped' ? 'bg-ink text-surface' : 'bg-soft text-ink'">
                                <x-lucide-ban class="h-5 w-5" /> Omitida
                            </button>
                        </div>
                    </template>
                    @include('semana::partials.campos', ['id' => 'entrada', 'dia' => 'date'])
                    <p class="m-0 mt-4 text-[13px] text-muted">Los cambios aplican solo a esta semana; tu semana tipo no cambia.</p>
                    <div class="mt-5 flex gap-2">
                        <button type="submit" class="v-btn-principal flex-1" :disabled="guardando || !form.title.trim()" x-text="form.id ? 'Guardar' : 'Agregar'"></button>
                        <button type="button" x-show="form.id" class="v-btn-suave" :class="confirmando && '!border-loss !text-loss'" @click="quitar()">
                            <x-lucide-trash-2 class="h-5 w-5" /><span x-text="confirmando ? '¿Quitar?' : 'Quitar'"></span>
                        </button>
                    </div>
                </form>
            </template>
        </x-bottom-sheet>
    </div>
</x-vitae-layout>
