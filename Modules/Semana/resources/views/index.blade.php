{{--
    Mi semana: tu hoja "Mi semana organizada" con lo que vas a hacer y lo que hiciste.
    Escritorio: cuadrícula filas × 7 días (hoy con fondo dorado al 8 %), más el avance de la rutina y los pendientes
    con fecha de cada día; notas de la semana abajo. Celular: selector L M M J V S D y la agenda del día por hora.
    Tocar una actividad abre su hoja: marcar hecha u omitida, o cambiarla solo esta semana. Lógica: semanaApp.
--}}
@php
    $rango = \App\Support\DiasSemana::rango($lunes);
@endphp

<x-vitae-layout titulo="Mi semana" seccion="semana" :subtitulo="'Semana del ' . $rango"
    :botones="[['name' => 'Agregar actividad', 'icon' => 'plus-lg', 'href' => '#', 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'semana:nueva\'))']]">

    <div x-data="semanaApp(@js($datos))" @semana:nueva.window="nueva()" class="space-y-4">

        {{-- Navegación de semanas --}}
        <nav class="flex flex-wrap items-center gap-2" aria-label="Cambiar de semana">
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

        {{-- ===== Celular: selector de día + agenda ===== --}}
        <div class="lg:hidden">
            <div class="grid grid-cols-7 gap-1" role="tablist" aria-label="Día">
                <template x-for="d in dias" :key="d.fecha">
                    <button type="button" role="tab" @click="dia = d.fecha" :aria-selected="dia === d.fecha" :aria-label="d.largo"
                        class="flex min-h-[64px] flex-col items-center justify-center gap-0.5 rounded-2xl border transition-colors"
                        :class="dia === d.fecha ? 'border-ink bg-ink text-surface' : (d.fecha === hoy ? 'border-gold bg-gold/15 text-ink' : 'border-soft bg-surface text-ink')">
                        <span class="text-xs font-extrabold uppercase opacity-80" x-text="d.inicial"></span>
                        <span class="cifra text-lg font-extrabold leading-none" x-text="d.numero"></span>
                        <span class="h-1.5 w-1.5 rounded-full" :class="avanceDe(d.fecha) === 100 ? 'bg-gold' : (avanceDe(d.fecha) ? 'bg-muted/60' : 'bg-transparent')"></span>
                    </button>
                </template>
            </div>

            <section class="v-tarjeta mt-4 !p-0">
                <header class="flex items-center justify-between gap-3 px-[18px] pb-2 pt-[18px]">
                    <span class="flex items-center gap-2">
                        <span class="v-etiqueta" x-text="diaSel.largo"></span>
                        <span x-show="colorAnimo(dia)" class="h-2.5 w-2.5 rounded-full" :style="`background: ${colorAnimo(dia)}`" title="Ánimo del diario"></span>
                    </span>
                    <span x-show="avanceDe(dia) !== null && avanceDe(dia) !== undefined" class="flex items-center gap-1 text-sm font-bold text-muted">
                        <x-lucide-sun class="h-4 w-4" /> <span class="cifra" x-text="avanceDe(dia) + '%'"></span>
                    </span>
                </header>
                <ul class="m-0 list-none p-0">
                    <template x-for="e in agenda(dia)" :key="e.id">
                        <li class="flex items-center gap-2 border-t border-soft pr-2 first:border-t-0">
                            <button type="button" @click="editar(e)" class="flex min-h-[60px] min-w-0 flex-1 items-center gap-3 px-[18px] py-2 text-left">
                                <span class="w-[52px] shrink-0 text-right text-[13px] font-bold leading-tight text-muted" x-text="horario(e.start_time, e.end_time) || '—'"></span>
                                <span class="h-9 w-1 shrink-0 rounded-full" :style="`background: ${colorDe(e.tag_id)}`"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-base leading-snug" :class="e.status === 'skipped' ? 'text-muted line-through' : (e.status === 'done' ? 'text-muted' : 'text-ink')" x-text="e.title"></span>
                                    <span class="block text-[13px] text-muted">
                                        <span x-text="fila(e.row_id)"></span><span x-show="etiqueta(e.tag_id) && etiqueta(e.tag_id).name !== fila(e.row_id)" x-text="' · ' + etiqueta(e.tag_id)?.name"></span><span x-show="e.status === 'skipped'"> · Omitida</span>
                                    </span>
                                </span>
                            </button>
                            <button type="button" @click="marcar(e, 'done')" x-show="!esFuturo(e.date)" :aria-pressed="e.status === 'done'"
                                :aria-label="(e.status === 'done' ? 'Desmarcar: ' : 'Marcar hecha: ') + e.title" class="flex h-11 w-11 shrink-0 items-center justify-center">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full border-2 transition-all duration-150"
                                    :class="e.status === 'done' ? 'scale-105 border-gold bg-gold' : 'border-muted'">
                                    <x-lucide-check class="h-4 w-4 text-[#1E2A44]" stroke-width="3" x-show="e.status === 'done'" />
                                </span>
                            </button>
                        </li>
                    </template>
                </ul>
                <p class="m-0 px-[18px] pb-4 text-[15px] text-muted" x-show="!agenda(dia).length">Nada planeado este día.</p>

                <template x-if="tareas && tareasDe(dia).length">
                    <div class="border-t border-soft px-[18px] py-3">
                        <span class="mb-1 block text-xs font-extrabold uppercase tracking-wider text-muted">Pendientes</span>
                        <template x-for="t in tareasDe(dia)" :key="t.id">
                            <a href="{{ route('tareas.index') }}" class="flex min-h-[40px] items-center gap-2 text-[15px] no-underline" :class="t.completed ? 'text-muted line-through' : 'text-ink'">
                                <x-lucide-square-check-big class="h-4 w-4 shrink-0 text-muted" /><span x-text="t.title"></span>
                            </a>
                        </template>
                    </div>
                </template>

                <div class="border-t border-soft p-3">
                    <button type="button" class="v-btn-suave w-full !min-h-[44px]" @click="nueva(dia)">
                        <x-lucide-plus class="h-5 w-5" /> Agregar a este día
                    </button>
                </div>
            </section>
        </div>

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
        <div class="flex flex-wrap gap-2" x-show="etiquetas.length">
            <template x-for="t in etiquetas" :key="t.id">
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[13px] font-semibold text-ink" :style="`background: ${fondoDe(t.id)}`">
                    <span class="h-2.5 w-2.5 rounded-full" :style="`background: ${t.color}`"></span><span x-text="t.name"></span>
                </span>
            </template>
        </div>

        {{-- Notas de la semana --}}
        @if ($notas->isNotEmpty())
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($notas as $nota)
                    <section class="v-tarjeta">
                        <span class="v-etiqueta">{{ $nota->title }}</span>
                        <ul class="m-0 mt-3 space-y-1.5 pl-5 text-[15px] leading-relaxed text-ink">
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
