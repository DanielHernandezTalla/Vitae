{{--
    Tareas, el mismo estilo en celular y computadora (listas agrupadas). Celular: deslizar a la derecha completa y a la
    izquierda borra; tocar abre la hoja de edición (en computadora de menos de 1280 px, la misma hoja como ventana).
    Computadora ancha (xl): lista a la izquierda y panel de detalle a la derecha. Arrastrar reordena dentro del mismo
    día y prioridad; N = nuevo pendiente. La lógica vive en resources/js/vitae/tareas.js (Alpine.data('tareasApp')).
--}}
@php
    $datos = [
        'tareas' => $tareas,
        'hoy' => $hoy,
        'manana' => $manana,
        'base' => url('/tareas'),
        'abrirNueva' => request()->boolean('nueva'),
    ];
@endphp

<x-vitae-layout titulo="Tareas" seccion="tareas" subtitulo="Pendientes con fecha, prioridad y notas."
    :botones="[['name' => 'Nuevo pendiente', 'icon' => 'plus-lg', 'href' => route('tareas.index', ['nueva' => 1]), 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'tareas:nueva\'))', 'title' => 'Nuevo pendiente (N)']]">

    <div x-data="tareasApp(@js($datos))" @keydown.window="atajo($event)" @tareas:nueva.window="abrirNueva()"
        class="xl:grid xl:grid-cols-[minmax(0,1fr)_360px] xl:items-start xl:gap-7">

        {{-- ===== Lista ===== --}}
        <div class="space-y-2">
            {{-- Agregar rápido (sin fecha) --}}
            <form method="POST" action="{{ route('tareas.store') }}" @submit.prevent="agregarRapido()"
                class="v-lista mb-4 flex items-center gap-2 !rounded-[20px] p-2">
                @csrf
                <label for="tarea-rapida" class="sr-only">Agregar un pendiente</label>
                <input id="tarea-rapida" name="title" x-model="rapido" maxlength="200" autocomplete="off"
                    class="v-campo !border-transparent !bg-transparent" placeholder="Agregar un pendiente…">
                <button type="submit" class="v-btn-secundario !min-h-[44px] shrink-0 !px-4" :disabled="!rapido.trim()">
                    <x-lucide-plus class="h-5 w-5" />
                    <span class="hidden sm:inline">Agregar</span>
                </button>
            </form>

            <template x-for="g in grupos" :key="g.clave">
                <section x-show="g.tareas.length">
                    <header class="flex items-center justify-between gap-3 px-4 pb-2 pt-3">
                        <button type="button" class="flex items-center gap-2" @click="plegadas[g.clave] = !plegadas[g.clave]"
                            :aria-expanded="!plegadas[g.clave]">
                            <span class="v-etiqueta !text-xl" :class="g.clave === 'atrasadas' && '!text-loss'">
                                <span x-text="g.nombre"></span>
                                <span class="ml-1 text-sm font-normal text-muted" x-text="'· ' + g.tareas.length"></span>
                            </span>
                            <x-lucide-chevron-down class="h-4 w-4 text-muted transition-transform" ::class="plegadas[g.clave] && '-rotate-90'" />
                        </button>
                        <button type="button" x-show="g.clave === 'completadas' && !plegadas.completadas" @click="borrarCompletadas()"
                            class="min-h-[40px] rounded-lg px-2 text-sm font-semibold text-muted hover:text-loss">Borrar completadas</button>
                    </header>

                    <ul x-show="!plegadas[g.clave]" class="v-lista lg:!rounded-[20px]">
                        <template x-for="t in g.tareas" :key="t.id">
                            <li class="relative overflow-hidden border-t border-linea first:border-t-0"
                                :draggable="!t.completed" @dragstart="empezarArrastre($event, t)" @dragover.prevent
                                @drop.prevent="soltarSobre(t, g)" :class="arrastrando === t.id && 'opacity-40'">
                                {{-- Fondos al deslizar (celular) --}}
                                <div class="absolute inset-0 flex items-center justify-between px-5 text-sm font-bold lg:hidden" aria-hidden="true">
                                    <span class="flex items-center gap-2 text-gain" x-show="dx(t) > 0"><x-lucide-check class="h-5 w-5" /><span x-text="t.completed ? 'Reabrir' : 'Completar'"></span></span>
                                    <span class="ml-auto flex items-center gap-2 text-loss" x-show="dx(t) < 0">Borrar<x-lucide-trash-2 class="h-5 w-5" /></span>
                                </div>

                                <div class="relative flex min-h-[56px] items-center gap-3 bg-surface px-4 transition-colors"
                                    :class="sel?.id === t.id ? 'xl:!bg-soft' : 'lg:hover:bg-soft/50'"
                                    :style="dx(t) ? `transform: translateX(${dx(t)}px)` : 'transition: transform .2s'"
                                    @touchstart.passive="tocar($event, t)" @touchmove.passive="mover($event, t)" @touchend="soltar(t)">
                                    <button type="button" @click.stop="alternar(t)" :aria-pressed="t.completed"
                                        :aria-label="(t.completed ? 'Reabrir: ' : 'Completar: ') + t.title"
                                        class="flex h-11 w-11 shrink-0 items-center justify-center -ml-2">
                                        <x-casilla hecho="t.completed" alerta="g.clave === 'atrasadas'" />
                                    </button>

                                    <button type="button" class="min-w-0 flex-1 py-2.5 text-left" @click="seleccionar(t)">
                                        <span class="block break-words text-[17px] leading-snug lg:text-base" :class="t.completed ? 'text-muted line-through' : 'text-ink'" x-text="t.title"></span>
                                        <span class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px]" x-show="t.due_date || t.priority || t.notes || t.repeat">
                                            <span x-show="t.due_date" x-text="fecha(t)"
                                                :class="!t.completed && t.due_date < hoy ? 'text-loss' : 'text-muted'"></span>
                                            <span x-show="t.priority && !t.completed" class="inline-flex items-center gap-1 text-muted">
                                                <x-lucide-flag class="h-3 w-3" /> Alta
                                            </span>
                                            <x-lucide-repeat class="h-3.5 w-3.5 text-muted" x-show="t.repeat" role="img" aria-label="Se repite" />
                                            <x-lucide-sticky-note class="h-3.5 w-3.5 text-muted" x-show="t.notes" aria-label="Tiene notas" />
                                        </span>
                                    </button>

                                    <span class="hidden h-9 w-6 shrink-0 cursor-grab items-center justify-center text-muted/60 lg:flex" x-show="!t.completed" title="Arrastra para reordenar" aria-hidden="true">
                                        <x-lucide-grip-vertical class="h-4 w-4" />
                                    </span>
                                </div>
                            </li>
                        </template>
                    </ul>
                </section>
            </template>

            {{-- Nada todavía --}}
            <section class="v-tarjeta" x-show="!tareas.length" x-cloak>
                <x-estado-vacio ilustracion titulo="Aún no tienes pendientes"
                    texto="Anota lo primero que tengas que hacer; aquí se irán acomodando por día.">
                    <button type="button" class="v-btn-secundario" @click="abrirNueva()">Agregar pendiente</button>
                </x-estado-vacio>
            </section>

            <p class="m-0 text-center text-[13px] text-muted lg:hidden" x-show="tareas.length" x-cloak>
                Desliza a la derecha para completar y a la izquierda para borrar.
            </p>
        </div>

        {{-- ===== Panel de detalle (escritorio) ===== --}}
        <aside class="sticky top-6 hidden xl:block">
            <section class="v-tarjeta" x-show="!sel">
                <span class="v-etiqueta">Detalle</span>
                <p class="m-0 mt-4 text-[15px] text-muted">Elige un pendiente para ver sus notas, cambiarle la fecha o la prioridad.</p>
                <p class="m-0 mt-3 text-[13px] text-muted">Atajo: <kbd class="rounded bg-soft px-1.5 font-sans text-xs">N</kbd> nuevo pendiente.</p>
            </section>

            <template x-if="sel">
                <form class="v-tarjeta" @submit.prevent="guardarEdicion()" @keydown.escape="cerrarEdicion()">
                    <div class="mb-5 flex items-center justify-between gap-2">
                        <span class="v-etiqueta">Editar pendiente</span>
                        <button type="button" @click="cerrarEdicion()" class="flex h-9 w-9 items-center justify-center rounded-full bg-soft text-muted hover:text-ink">
                            <x-lucide-x class="h-[18px] w-[18px]" /><span class="sr-only">Cerrar</span>
                        </button>
                    </div>
                    @include('tareas::partials.campos', ['m' => 'sel', 'id' => 'panel'])
                    <div class="mt-6 flex flex-wrap gap-2">
                        <button type="submit" class="v-btn-secundario flex-1" :disabled="guardando || !sel.title.trim()">Guardar</button>
                        <button type="button" class="v-btn-suave" @click="alternar(tareas.find(t => t.id === sel.id))" x-text="sel.completed ? 'Reabrir' : 'Completar'"></button>
                        <button type="button" class="v-btn-suave !text-loss" @click="borrar(sel)">
                            <x-lucide-trash-2 class="h-5 w-5" /><span class="sr-only">Borrar</span>
                        </button>
                    </div>
                </form>
            </template>
        </aside>

        {{-- ===== Hojas (celular) y ventana (computadora) ===== --}}
        <x-bottom-sheet nombre="nueva-tarea" titulo="Nuevo pendiente">
            <form method="POST" action="{{ route('tareas.store') }}" @submit.prevent="guardarNueva()">
                @csrf
                @include('tareas::partials.campos', ['m' => 'nueva', 'id' => 'nueva'])
                <button type="submit" class="v-btn-principal mt-6 w-full" :disabled="guardando || !nueva.title.trim()">Guardar pendiente</button>
            </form>
        </x-bottom-sheet>

        <x-bottom-sheet nombre="editar-tarea" titulo="Editar pendiente">
            <template x-if="sel">
                <form @submit.prevent="guardarEdicion()">
                    @include('tareas::partials.campos', ['m' => 'sel', 'id' => 'hoja'])
                    <div class="mt-6 flex gap-2">
                        <button type="submit" class="v-btn-secundario flex-1" :disabled="guardando || !sel.title.trim()">Guardar</button>
                        <button type="button" class="v-btn-suave !text-loss" @click="borrar(sel)">
                            <x-lucide-trash-2 class="h-5 w-5" /> Borrar
                        </button>
                    </div>
                </form>
            </template>
        </x-bottom-sheet>
    </div>
</x-vitae-layout>
