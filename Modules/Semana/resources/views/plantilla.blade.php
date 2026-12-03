{{--
    Semana tipo: tu plan base, que se repite cada semana. Lo que cambies aquí llega a los días que vienen; las semanas
    pasadas no se tocan. Escritorio: cuadrícula editable (tocar una celda vacía agrega, arrastrar mueve entre celdas).
    Celular: selector de día y la lista del día por fila, con "+". Abajo: etiquetas de color, filas y notas.
    Lógica: resources/js/vitae/semana.js (plantillaApp).
--}}
<x-vitae-layout titulo="Semana tipo" seccion="semana" subtitulo="Tu plan base: se repite cada semana a partir de mañana.">

    <div x-data="plantillaApp(@js($datos))" class="space-y-6">

        <nav class="flex items-center gap-2">
            <a href="{{ route('semana.index') }}" class="v-btn-suave !min-h-[44px] !px-4 no-underline">
                <x-lucide-chevron-left class="h-5 w-5" /> Mi semana
            </a>
        </nav>

        {{-- ===== Celular: un día a la vez ===== --}}
        <div class="lg:hidden">
            <div class="grid grid-cols-7 gap-1" role="tablist" aria-label="Día">
                <template x-for="d in dias" :key="d.iso">
                    <button type="button" role="tab" @click="diaMovil = d.iso" :aria-selected="diaMovil === d.iso" :aria-label="d.nombre"
                        class="flex min-h-[48px] items-center justify-center rounded-2xl border text-sm font-extrabold transition-colors"
                        :class="diaMovil === d.iso ? 'border-ink bg-ink text-surface' : 'border-soft bg-surface text-ink'" x-text="d.inicial"></button>
                </template>
            </div>
            <section class="v-tarjeta mt-4 !p-0">
                <header class="px-[18px] pb-1 pt-[18px]">
                    <span class="v-etiqueta" x-text="dias[diaMovil - 1].nombre"></span>
                </header>
                <template x-for="f in filas" :key="f.id">
                    <div class="border-t border-soft px-[18px] py-3 first-of-type:border-t-0">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-muted" x-text="f.name"></span>
                            <button type="button" @click="nuevoItem(f.id, diaMovil)" class="flex h-10 w-10 items-center justify-center rounded-xl text-muted hover:bg-soft/60 hover:text-ink">
                                <x-lucide-plus class="h-5 w-5" /><span class="sr-only" x-text="'Agregar en ' + f.name"></span>
                            </button>
                        </div>
                        <template x-for="i in itemsDe(f.id, diaMovil)" :key="i.id">
                            <button type="button" @click="editarItem(i)" class="mt-1 flex min-h-[48px] w-full items-center gap-3 rounded-xl px-3 py-2 text-left"
                                :style="`background: ${fondoDe(i.tag_id)}`">
                                <span class="h-8 w-1 shrink-0 rounded-full" :style="`background: ${colorDe(i.tag_id)}`"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[15px] font-semibold leading-snug text-ink" x-text="i.title"></span>
                                    <span class="block text-[13px] text-muted" x-show="i.start_time || i.end_time" x-text="horario(i.start_time, i.end_time)"></span>
                                </span>
                                <x-lucide-pencil class="h-4 w-4 shrink-0 text-muted" />
                            </button>
                        </template>
                    </div>
                </template>
            </section>
        </div>

        {{-- ===== Escritorio: cuadrícula editable ===== --}}
        <section class="v-tarjeta hidden overflow-x-auto !p-0 lg:block">
            <table class="w-full min-w-[900px] table-fixed border-collapse">
                <thead>
                    <tr>
                        <th class="w-[130px] px-4 py-3"><span class="sr-only">Fila</span></th>
                        <template x-for="d in dias" :key="d.iso">
                            <th class="border-l border-soft px-2 py-3 text-center text-xs font-extrabold uppercase tracking-wider text-muted" x-text="d.nombre"></th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="f in filas" :key="f.id">
                        <tr class="border-t border-soft">
                            <th scope="row" class="px-4 py-2 text-left align-top"><span class="v-etiqueta !text-[13px]" x-text="f.name"></span></th>
                            <template x-for="d in dias" :key="d.iso">
                                <td class="group border-l border-soft p-1.5 align-top transition-colors" @dragover.prevent @drop.prevent="soltarEn(f.id, d.iso)"
                                    :class="arrastrando && 'hover:bg-gold/10'">
                                    <div class="space-y-1">
                                        <template x-for="i in itemsDe(f.id, d.iso)" :key="i.id">
                                            <button type="button" draggable="true" @dragstart="empezarArrastre($event, i)" @click="editarItem(i)"
                                                class="block w-full cursor-grab rounded-lg px-2 py-1.5 text-left" :class="arrastrando === i.id && 'opacity-40'"
                                                :style="`background: ${fondoDe(i.tag_id)}; box-shadow: inset 3px 0 0 ${colorDe(i.tag_id)}`">
                                                <span class="block text-[13px] font-bold leading-tight text-ink" x-text="i.title"></span>
                                                <span class="block text-xs text-muted" x-show="i.start_time || i.end_time" x-text="horario(i.start_time, i.end_time)"></span>
                                            </button>
                                        </template>
                                        <button type="button" @click="nuevoItem(f.id, d.iso)"
                                            class="flex h-7 w-full items-center justify-center rounded-lg text-muted opacity-0 transition-opacity hover:bg-soft/60 focus:opacity-100 group-hover:opacity-100">
                                            <x-lucide-plus class="h-4 w-4" /><span class="sr-only">Agregar actividad</span>
                                        </button>
                                    </div>
                                </td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>
        </section>
        <p class="m-0 hidden text-[13px] text-muted lg:block">Arrastra una actividad para moverla a otra fila o día. Toca una celda para agregar.</p>

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            {{-- Etiquetas de color --}}
            <section class="v-tarjeta">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <span class="v-etiqueta"><x-lucide-tags class="h-4 w-4" /> Etiquetas</span>
                    <button type="button" class="v-btn-suave !min-h-[40px] !px-3" @click="agregarEtiqueta()"><x-lucide-plus class="h-4 w-4" /> Agregar</button>
                </div>
                <ul class="m-0 list-none space-y-2 p-0">
                    <template x-for="t in etiquetas" :key="t.id">
                        <li class="flex items-center gap-2">
                            <label class="relative flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-soft" :title="'Color de ' + t.name">
                                <span class="h-6 w-6 rounded-full" :style="`background: ${t.color}`"></span>
                                <input type="color" x-model="t.color" @change="guardarEtiqueta(t)" class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                                <span class="sr-only" x-text="'Color de ' + t.name"></span>
                            </label>
                            <label :for="`etiqueta-${t.id}`" class="sr-only">Nombre de la etiqueta</label>
                            <input :id="`etiqueta-${t.id}`" x-model="t.name" maxlength="50" class="v-campo" @change="guardarEtiqueta(t)" @keydown.enter.prevent="$event.target.blur()">
                            <button type="button" @click="borrarEtiqueta(t)" class="flex h-11 shrink-0 items-center justify-center rounded-xl px-3 text-muted hover:text-loss"
                                :class="confirmando === `etiqueta-${t.id}` && '!text-loss font-bold'">
                                <x-lucide-trash-2 class="h-4 w-4" x-show="confirmando !== `etiqueta-${t.id}`" />
                                <span x-show="confirmando === `etiqueta-${t.id}`" class="text-sm">¿Borrar?</span>
                                <span class="sr-only">Borrar etiqueta</span>
                            </button>
                        </li>
                    </template>
                </ul>
            </section>

            {{-- Filas --}}
            <section class="v-tarjeta">
                <div class="mb-4"><span class="v-etiqueta"><x-lucide-rows-3 class="h-4 w-4" /> Filas</span></div>
                <ul class="m-0 list-none space-y-2 p-0">
                    <template x-for="(f, k) in filas" :key="f.id">
                        <li class="flex items-center gap-1">
                            <label :for="`fila-${f.id}`" class="sr-only">Nombre de la fila</label>
                            <input :id="`fila-${f.id}`" :value="f.name" maxlength="50" class="v-campo" @change="renombrarFila(f, $event.target.value)" @keydown.enter.prevent="$event.target.blur()">
                            <button type="button" @click="moverFila(f, -1)" :disabled="k === 0" class="flex h-11 w-10 shrink-0 items-center justify-center rounded-xl text-muted hover:text-ink disabled:opacity-30">
                                <x-lucide-arrow-up class="h-4 w-4" /><span class="sr-only">Subir</span>
                            </button>
                            <button type="button" @click="moverFila(f, 1)" :disabled="k === filas.length - 1" class="flex h-11 w-10 shrink-0 items-center justify-center rounded-xl text-muted hover:text-ink disabled:opacity-30">
                                <x-lucide-arrow-down class="h-4 w-4" /><span class="sr-only">Bajar</span>
                            </button>
                            <button type="button" @click="borrarFila(f)" class="flex h-11 shrink-0 items-center justify-center rounded-xl px-2 text-muted hover:text-loss"
                                :class="confirmando === `fila-${f.id}` && '!text-loss font-bold'">
                                <x-lucide-trash-2 class="h-4 w-4" x-show="confirmando !== `fila-${f.id}`" />
                                <span x-show="confirmando === `fila-${f.id}`" class="text-sm">¿Borrar?</span>
                                <span class="sr-only">Borrar fila</span>
                            </button>
                        </li>
                    </template>
                </ul>
                <p class="m-0 mt-2 text-[13px] text-muted" x-show="confirmando?.startsWith('fila-')">Se borran también sus actividades, de la plantilla y de todas las semanas.</p>
                <form class="mt-3 flex gap-2" @submit.prevent="agregarFila()">
                    <label for="fila-nueva" class="sr-only">Nueva fila</label>
                    <input id="fila-nueva" x-model="nuevaFila" maxlength="50" class="v-campo" placeholder="Nueva fila, ej. Estudio">
                    <button type="submit" class="v-btn-secundario !min-h-[44px] shrink-0 !px-4" :disabled="!nuevaFila.trim()">Agregar</button>
                </form>
            </section>
        </div>

        {{-- Notas de la semana --}}
        <section>
            <div class="mb-3 flex items-center justify-between gap-3">
                <span class="v-etiqueta"><x-lucide-sticky-note class="h-4 w-4" /> Notas de la semana</span>
                <button type="button" class="v-btn-suave !min-h-[40px] !px-3" @click="agregarNota()"><x-lucide-plus class="h-4 w-4" /> Agregar nota</button>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <template x-for="(n, k) in notas" :key="n.id ?? 'nueva-' + k">
                    <article class="v-tarjeta">
                        <template x-if="!n.editando">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="v-etiqueta" x-text="n.title"></span>
                                    <button type="button" @click="n.editando = true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-muted hover:bg-soft/60 hover:text-ink">
                                        <x-lucide-pencil class="h-4 w-4" /><span class="sr-only">Editar nota</span>
                                    </button>
                                </div>
                                <ul class="m-0 mt-3 space-y-1.5 pl-5 text-[15px] leading-relaxed text-ink">
                                    <template x-for="(l, j) in lineas(n.body)" :key="j"><li x-text="l"></li></template>
                                </ul>
                            </div>
                        </template>
                        <template x-if="n.editando">
                            <form class="space-y-3" @submit.prevent="guardarNota(n)">
                                <input x-model="n.title" maxlength="50" class="v-campo" placeholder="Título, ej. Cocina" aria-label="Título de la nota">
                                <textarea x-model="n.body" rows="5" class="v-campo" placeholder="Un punto por línea" aria-label="Puntos de la nota"></textarea>
                                <div class="flex gap-2">
                                    <button type="submit" class="v-btn-secundario flex-1 !min-h-[44px]">Guardar nota</button>
                                    <button type="button" class="v-btn-suave !min-h-[44px]" :class="confirmando === `nota-${n.id}` && '!border-loss !text-loss'" @click="borrarNota(n)">
                                        <x-lucide-trash-2 class="h-4 w-4" /><span x-text="confirmando === `nota-${n.id}` ? '¿Borrar?' : 'Borrar'"></span>
                                    </button>
                                </div>
                            </form>
                        </template>
                    </article>
                </template>
            </div>
            <p class="m-0 text-[15px] text-muted" x-show="!notas.length">Sin notas. Úsalas para recordatorios como "Noches de visita" o "Cocina".</p>
        </section>

        {{-- Hoja: una actividad de la semana tipo --}}
        <x-bottom-sheet nombre="actividad-tipo" titulo="Actividad de tu semana tipo">
            <template x-if="form">
                <form @submit.prevent="guardarItem()">
                    @include('semana::partials.campos', ['id' => 'item', 'dia' => 'day_of_week'])
                    <p class="m-0 mt-4 text-[13px] text-muted">Se aplica desde mañana a todas las semanas; lo que ya pasó no cambia.</p>
                    <div class="mt-5 flex gap-2">
                        <button type="submit" class="v-btn-secundario flex-1" :disabled="guardando || !form.title.trim()" x-text="form.id ? 'Guardar' : 'Agregar'"></button>
                        <button type="button" x-show="form.id" class="v-btn-suave" :class="confirmando === 'item' && '!border-loss !text-loss'" @click="borrarItem()">
                            <x-lucide-trash-2 class="h-5 w-5" /><span x-text="confirmando === 'item' ? '¿Quitar?' : 'Quitar'"></span>
                        </button>
                    </div>
                </form>
            </template>
        </x-bottom-sheet>
    </div>
</x-vitae-layout>
