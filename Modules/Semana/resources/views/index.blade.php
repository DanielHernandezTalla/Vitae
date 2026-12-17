{{--
    Mi semana: tu hoja "Mi semana organizada" con lo que vas a hacer y lo que hiciste.
    Escritorio: cuadrícula filas × 7 días (hoy con fondo dorado al 8 %), más el avance de la rutina y los pendientes
    con fecha de cada día; notas de la semana abajo. Celular: partials/movil (mapa de la semana, horas por etiqueta,
    agenda del día, pendientes y notas).
    Tocar una actividad abre su hoja: marcar hecha u omitida, o cambiarla solo esta semana. Lógica: semanaApp.
--}}
@php
    $rango = \App\Support\DiasSemana::rango($lunes);
@endphp

<x-vitae-layout titulo="Mi semana" seccion="semana" :subtitulo="'Semana del ' . $rango"
    :botones="[['name' => 'Agregar actividad', 'icon' => 'plus-lg', 'href' => '#', 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'semana:nueva\'))']]">

    <div x-data="semanaApp(@js($datos))" @semana:nueva.window="nueva()" class="space-y-4">

        {{-- Navegación de semanas --}}
        <nav class="hidden flex-wrap items-center gap-2 lg:flex" aria-label="Cambiar de semana">
            <a href="{{ route('semana.index', $anterior) }}" class="v-btn-suave !min-h-[44px] !px-3 no-underline">
                <x-lucide-chevron-left class="h-5 w-5" /><span class="sr-only sm:not-sr-only">Anterior</span>
            </a>
            @unless ($esActual)
                <a href="{{ route('semana.index') }}" class="v-btn-suave !min-h-[44px] !px-4 no-underline">Esta semana</a>
            @endunless
            <a href="{{ route('semana.index', $siguiente) }}" class="v-btn-suave !min-h-[44px] !px-3 no-underline">
                <span class="sr-only sm:not-sr-only">Siguiente</span><x-lucide-chevron-right class="h-5 w-5" />
            </a>
            <span class="flex-1"></span>
            <a href="{{ route('semana.plantilla') }}" class="v-btn-suave !min-h-[44px] !px-4 no-underline">
                <x-lucide-pencil class="h-5 w-5" /> Semana tipo
            </a>
        </nav>

        @include('semana::partials.movil')

        {{-- ===== Escritorio: la cuadrícula de tu hoja ===== --}}
        <section class="v-tarjeta hidden overflow-x-auto !p-0 lg:block">
            <table class="w-full min-w-[900px] table-fixed border-collapse">
                <thead>
                    <tr>
                        <th class="w-[130px] px-4 py-3"><span class="sr-only">Fila</span></th>
                        <template x-for="d in dias" :key="d.fecha">
                            <th class="border-l border-soft px-2 py-3 text-center" :class="d.fecha === hoy && 'bg-gold/[0.08]'">
                                <span class="block text-xs font-extrabold uppercase tracking-wider text-muted" x-text="d.corto"></span>
                                <span class="mt-1 inline-flex h-7 min-w-[28px] items-center justify-center rounded-full px-1.5 text-base font-extrabold"
                                    :class="d.fecha === hoy ? 'bg-ink text-surface' : 'text-ink'" x-text="d.numero"></span>
                                <span x-show="colorAnimo(d.fecha)" class="mx-auto mt-1 block h-2 w-2 rounded-full" :style="`background: ${colorAnimo(d.fecha)}`" title="Ánimo del diario"></span>
                            </th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="f in filas" :key="f.id">
                        <tr class="border-t border-soft">
                            <th scope="row" class="px-4 py-2 text-left align-top">
                                <span class="v-etiqueta !text-[13px]" x-text="f.name"></span>
                            </th>
                            <template x-for="d in dias" :key="d.fecha">
                                <td class="group border-l border-soft p-1.5 align-top" :class="d.fecha === hoy && 'bg-gold/[0.08]'">
                                    <div class="space-y-1">
                                        <template x-for="e in entradasDe(f.id, d.fecha)" :key="e.id">
                                            <div class="relative rounded-lg" :style="`background: ${fondoDe(e.tag_id)}`">
                                                <button type="button" @click="editar(e)" class="block w-full rounded-lg px-2 py-1.5 pr-7 text-left"
                                                    :title="e.is_customized ? 'Cambiada solo esta semana' : ''">
                                                    <span class="block text-[13px] font-bold leading-tight" :class="e.status === 'skipped' ? 'text-muted line-through' : 'text-ink'" x-text="e.title"></span>
                                                    <span class="block text-xs text-muted" x-show="e.start_time || e.end_time" x-text="horario(e.start_time, e.end_time)"></span>
                                                </button>
                                                <button type="button" x-show="!esFuturo(e.date)" @click="marcar(e, 'done')" :aria-pressed="e.status === 'done'"
                                                    :aria-label="(e.status === 'done' ? 'Desmarcar: ' : 'Marcar hecha: ') + e.title"
                                                    class="absolute right-1 top-1 flex h-6 w-6 items-center justify-center">
                                                    <span class="flex h-4 w-4 items-center justify-center rounded-full border-[1.5px]"
                                                        :class="e.status === 'done' ? 'border-gold bg-gold' : (e.status === 'skipped' ? 'border-muted/40' : 'border-muted')">
                                                        <x-lucide-check class="h-3 w-3 text-[#1E2A44]" stroke-width="3" x-show="e.status === 'done'" />
                                                    </span>
                                                </button>
                                            </div>
                                        </template>
                                        <button type="button" @click="nueva(d.fecha, f.id)"
                                            class="flex h-7 w-full items-center justify-center rounded-lg text-muted opacity-0 transition-opacity hover:bg-soft/60 focus:opacity-100 group-hover:opacity-100">
                                            <x-lucide-plus class="h-4 w-4" /><span class="sr-only">Agregar actividad</span>
                                        </button>
                                    </div>
                                </td>
                            </template>
                        </tr>
                    </template>

                    {{-- Lo que junta el calendario: avance de la rutina y pendientes con fecha --}}
                    <template x-if="avance">
                        <tr class="border-t-2 border-soft">
                            <th scope="row" class="px-4 py-3 text-left">
                                <a href="{{ Route::has('rutina.semana') ? route('rutina.semana', $lunes->toDateString()) : '#' }}" class="v-etiqueta !bg-gold/20 !text-[13px] no-underline">Rutina</a>
                            </th>
                            <template x-for="d in dias" :key="d.fecha">
                                <td class="border-l border-soft px-2 py-3 text-center" :class="d.fecha === hoy && 'bg-gold/[0.08]'">
                                    <span x-show="avanceDe(d.fecha) !== null" class="cifra inline-flex items-center gap-1 text-sm font-extrabold"
                                        :class="avanceDe(d.fecha) === 100 ? 'text-gold' : 'text-ink'">
                                        <x-destello class="h-3.5 w-3.5" x-show="avanceDe(d.fecha) === 100" />
                                        <span x-text="avanceDe(d.fecha) + '%'"></span>
                                    </span>
                                    <span x-show="avanceDe(d.fecha) === null" class="text-muted">—</span>
                                </td>
                            </template>
                        </tr>
                    </template>
                    <template x-if="tareas">
                        <tr class="border-t border-soft">
                            <th scope="row" class="px-4 py-3 text-left align-top">
                                <a href="{{ Route::has('tareas.index') ? route('tareas.index') : '#' }}" class="v-etiqueta !text-[13px] no-underline">Pendientes</a>
                            </th>
                            <template x-for="d in dias" :key="d.fecha">
                                <td class="border-l border-soft p-2 align-top" :class="d.fecha === hoy && 'bg-gold/[0.08]'">
                                    <template x-for="t in tareasDe(d.fecha)" :key="t.id">
                                        <span class="mb-1 flex items-start gap-1 text-xs leading-tight" :class="t.completed ? 'text-muted line-through' : 'text-ink'">
                                            <x-lucide-check class="mt-px h-3 w-3 shrink-0 text-gain" x-show="t.completed" />
                                            <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full" :class="t.priority ? 'bg-gold' : 'bg-muted/60'" x-show="!t.completed"></span>
                                            <span x-text="t.title"></span>
                                        </span>
                                    </template>
                                </td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>
        </section>

        {{-- Leyenda --}}
        <div class="hidden flex-wrap gap-2 lg:flex" x-show="etiquetas.length">
            <template x-for="t in etiquetas" :key="t.id">
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[13px] font-semibold text-ink" :style="`background: ${fondoDe(t.id)}`">
                    <span class="h-2.5 w-2.5 rounded-full" :style="`background: ${t.color}`"></span><span x-text="t.name"></span>
                </span>
            </template>
        </div>

        {{-- Notas de la semana --}}
        @if ($notas->isNotEmpty())
            <div class="v-seccion lg:hidden"><h2>Notas de la semana</h2></div>
            <div class="grid gap-4 max-lg:!mt-0 max-lg:gap-2 md:grid-cols-2">
                @foreach ($notas as $nota)
                    <section class="v-tarjeta">
                        <span class="v-etiqueta">{{ $nota->title }}</span>
                        <ul class="m-0 mt-3 space-y-1.5 pl-5 text-[15px] leading-relaxed text-ink max-lg:mt-1 max-lg:text-muted">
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
                                class="v-btn !min-h-[48px] border" :class="form.status === 'done' ? 'border-gold bg-gold text-[#1E2A44]' : 'border-soft text-ink'">
                                <x-lucide-check class="h-5 w-5" /> Hecha
                            </button>
                            <button type="button" @click="marcar(entradas.find(x => x.id === form.id), 'skipped')"
                                class="v-btn !min-h-[48px] border" :class="form.status === 'skipped' ? 'border-ink bg-ink text-surface' : 'border-soft text-ink'">
                                <x-lucide-ban class="h-5 w-5" /> Omitida
                            </button>
                        </div>
                    </template>
                    @include('semana::partials.campos', ['id' => 'entrada', 'dia' => 'date'])
                    <p class="m-0 mt-4 text-[13px] text-muted">Los cambios aplican solo a esta semana; tu semana tipo no cambia.</p>
                    <div class="mt-5 flex gap-2">
                        <button type="submit" class="v-btn-secundario flex-1" :disabled="guardando || !form.title.trim()" x-text="form.id ? 'Guardar' : 'Agregar'"></button>
                        <button type="button" x-show="form.id" class="v-btn-suave" :class="confirmando && '!border-loss !text-loss'" @click="quitar()">
                            <x-lucide-trash-2 class="h-5 w-5" /><span x-text="confirmando ? '¿Quitar?' : 'Quitar'"></span>
                        </button>
                    </div>
                </form>
            </template>
        </x-bottom-sheet>
    </div>
</x-vitae-layout>
