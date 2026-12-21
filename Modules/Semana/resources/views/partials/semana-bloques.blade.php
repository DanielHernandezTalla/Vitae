{{--
    Mi semana, una sola vista para celular y computadora: flechas de semana, mapa de los 7 días con un bloque por
    actividad a su hora, horas por etiqueta, la agenda del día elegido para marcar lo hecho y sus pendientes.
    Computadora: el mapa en grande a la izquierda (22 px por hora, con el nombre en cada bloque) y la agenda a la derecha.
    Va dentro del x-data de semanaApp. Recibe $anterior, $siguiente y $esActual.
--}}
<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start lg:gap-7">
<div>
    {{-- Semana anterior / siguiente --}}
    <nav class="flex items-center justify-between" aria-label="Cambiar de semana">
        <a href="{{ route('semana.index', $anterior) }}" class="v-redondo"><x-lucide-chevron-left class="h-[21px] w-[21px]" /><span class="sr-only">Semana anterior</span></a>
        <span class="text-center">
            <span class="block text-[17px] font-semibold" x-text="rango"></span>
            @if ($esActual)
                <span class="v-secundario">Esta semana</span>
            @else
                <a href="{{ route('semana.index') }}" class="v-liga !my-[-14px] !text-sm">Ir a esta semana</a>
            @endif
        </span>
        <a href="{{ route('semana.index', $siguiente) }}" class="v-redondo"><x-lucide-chevron-right class="h-[21px] w-[21px]" /><span class="sr-only">Semana siguiente</span></a>
    </nav>

    {{-- Mapa de la semana --}}
    <section class="mt-3 rounded-[24px] bg-surface pb-3.5 pl-1.5 pr-2.5 pt-3 lg:rounded-[20px] lg:pr-4" aria-label="Mapa de la semana">
        <div class="flex">
            <div class="relative w-6 shrink-0 lg:w-8" :style="`margin-top: 62px; height: ${mapa.alto}px`" aria-hidden="true">
                <template x-for="h in mapa.eje" :key="h.hora">
                    <span class="cifra absolute right-1.5 -translate-y-1/2 text-[11px] text-muted" :style="`top: ${h.y}px`" x-text="h.hora"></span>
                </template>
            </div>
            <div class="relative min-w-0 flex-1">
                <div class="absolute inset-x-0" :style="`top: 62px; height: ${mapa.alto}px`" aria-hidden="true">
                    <template x-for="h in mapa.eje" :key="h.hora">
                        <span class="absolute inset-x-0 h-px bg-linea" :style="`top: ${h.y}px`"></span>
                    </template>
                </div>
                <div class="relative grid grid-cols-7">
                    <template x-for="d in dias" :key="d.fecha">
                        <button type="button" @click="dia = d.fecha" :aria-pressed="dia === d.fecha" :aria-label="d.largo"
                            class="flex flex-col items-center rounded-2xl pb-1.5 pt-1 transition-colors" :class="dia === d.fecha ? 'bg-soft' : ''">
                            <span class="text-xs leading-4 text-muted" x-text="d.inicial"></span>
                            <span class="cifra mb-2 mt-0.5 grid h-8 w-8 place-items-center rounded-full text-[17px] font-medium"
                                :class="d.fecha === hoy ? 'bg-boton text-white' : 'text-ink'" x-text="d.numero"></span>
                            <span class="relative block w-[30px] lg:w-[calc(100%-12px)]" :style="`height: ${mapa.alto}px`">
                                <template x-for="b in bloquesDe(d.fecha)" :key="b.id">
                                    <span class="absolute inset-x-0 overflow-hidden rounded-[5px] lg:rounded-md" :style="`top: ${b.y}px; height: ${b.alto}px; background: ${b.color}; opacity: ${b.luz}`">
                                        <span class="hidden truncate px-1.5 pt-[3px] text-left text-[11px] font-medium leading-tight text-white lg:block" x-show="escritorio && b.alto >= 18" x-text="b.titulo"></span>
                                    </span>
                                </template>
                                <span x-show="d.fecha === hoy && mapa.ahora !== null" class="absolute -inset-x-[5px] h-0.5 rounded-full bg-loss" :style="`top: ${mapa.ahora}px`"></span>
                            </span>
                        </button>
                    </template>
                </div>
            </div>
        </div>
        <div class="ml-2.5 mr-2 mt-3 flex flex-wrap gap-x-4 gap-y-1.5" x-show="horasPorEtiqueta.length">
            <template x-for="t in horasPorEtiqueta" :key="t.id">
                <span class="flex items-center gap-1.5 text-[13px]">
                    <span class="h-[9px] w-[9px] rounded-[3px]" :style="`background: ${t.color}`"></span>
                    <span x-text="t.name"></span><span class="cifra text-muted" x-text="t.horas"></span>
                </span>
            </template>
        </div>
    </section>

</div>

<div class="lg:-mt-[26px]">
    {{-- Agenda del día elegido --}}
    <div class="v-seccion">
        <h2 class="first-letter:uppercase" x-text="(dia === hoy ? 'Hoy, ' : '') + diaSel.largo"></h2>
        <span class="v-secundario cifra" x-show="agenda(dia).length" x-text="`${agenda(dia).filter(e => e.status === 'done').length} de ${agenda(dia).length} hechas`"></span>
    </div>
    <div class="flex flex-col gap-1.5">
        <template x-for="e in agenda(dia)" :key="e.id">
            <div class="grid grid-cols-[46px_minmax(0,1fr)] gap-2">
                <span class="cifra pl-1.5 pt-[11px] text-[13px] leading-[18px]">
                    <span class="block font-medium" x-text="hora12(e.start_time) || '—'"></span>
                    <span class="block text-muted" x-text="hora12(e.end_time)"></span>
                </span>
                <div class="flex overflow-hidden rounded-[18px] bg-surface" :style="`min-height: ${altoAgenda(e)}px`">
                    <span class="w-[5px] shrink-0" :style="`background: ${colorDe(e.tag_id)}`"></span>
                    <button type="button" @click="editar(e)" class="min-w-0 flex-1 px-3 py-2.5 text-left" :style="`background: ${veloDe(e.tag_id)}`">
                        <span class="flex items-center gap-2">
                            <span class="min-w-0 truncate text-[17px]" :class="e.status === 'skipped' ? 'text-muted line-through' : (e.status === 'done' ? 'opacity-65' : '')" x-text="e.title"></span>
                            <span x-show="e.id === sigue" class="shrink-0 rounded-[10px] bg-boton px-2 py-px text-xs font-medium text-white">Sigue</span>
                        </span>
                        <span class="v-secundario block truncate" x-text="subAgenda(e)"></span>
                    </button>
                    <button type="button" x-show="!esFuturo(e.date)" @click="marcar(e, 'done')" :aria-pressed="e.status === 'done'"
                        :aria-label="(e.status === 'done' ? 'Desmarcar: ' : 'Marcar hecha: ') + e.title"
                        class="grid w-12 shrink-0 place-items-center" :style="`background: ${veloDe(e.tag_id)}`">
                        <x-casilla hecho="e.status === 'done'" class="lg:!h-6 lg:!w-6" />
                    </button>
                </div>
            </div>
        </template>
    </div>
    <p class="v-lista m-0 px-4 py-3.5 text-muted" x-show="!agenda(dia).length">Nada planeado este día.</p>
    <button type="button" class="v-liga ml-4 mt-3.5 !my-0 gap-2" @click="nueva(dia)">
        <x-lucide-plus class="h-5 w-5" /> Agregar a este día
    </button>

    {{-- Pendientes con fecha de ese día --}}
    <template x-if="tareas && tareasDe(dia).length">
        <div>
            <div class="v-seccion"><h2>Pendientes de este día</h2></div>
            <ul class="v-lista">
                <template x-for="t in tareasDe(dia)" :key="t.id">
                    <li>
                        <a href="{{ Route::has('tareas.index') ? route('tareas.index') : '#' }}" class="v-fila">
                            <x-casilla hecho="t.completed" />
                            <span class="min-w-0 flex-1" :class="t.completed && 'text-muted'" x-text="t.title"></span>
                        </a>
                    </li>
                </template>
            </ul>
        </div>
    </template>
</div>
</div>
