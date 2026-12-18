{{--
    Rutina de hoy. Celular (Diseño móvil): cada bloque con su título, su barra y su lista; el del momento abierto y
    primero, los demás plegados.
    Escritorio: cuadrícula de 2 × 2, todos abiertos. "Editar pasos" muestra también los que hoy no aplican, con
    flechas para ordenar; tocar un paso abre su hoja. La lógica vive en resources/js/vitae/rutina.js (rutinaApp).
--}}
@php
    $iconos = ['morning' => 'sun', 'day' => 'glass-water', 'night' => 'moon', 'weekly' => 'calendar-check'];
@endphp

<x-vitae-layout titulo="Rutina" seccion="rutina" :subtitulo="ucfirst($fechaLarga)"
    :botones="[['name' => 'Nuevo paso', 'icon' => 'plus-lg', 'href' => route('rutina.index', ['nuevo' => 1]), 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'rutina:nuevo\'))']]">

    <div x-data="rutinaApp(@js($datos))" @rutina:nuevo.window="nuevo()" class="space-y-4">

        {{-- Avance del día --}}
        <section class="v-tarjeta sm:flex sm:items-center sm:gap-5">
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-3">
                    <span class="v-etiqueta whitespace-nowrap"><x-lucide-sparkle class="h-3.5 w-3.5 text-gold" /> Avance de hoy</span>
                    <span class="cifra text-2xl font-extrabold text-ink" x-text="avanceDia === null ? '—' : avanceDia + '%'"></span>
                </div>
                <div class="v-avance mt-3"><span :style="`width: ${avanceDia ?? 0}%`"></span></div>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-2 sm:mt-0 sm:flex lg:grid-cols-2">
                <a href="{{ route('rutina.semana') }}" class="v-btn-suave !min-h-[44px] !px-4 no-underline max-lg:hidden">
                    <x-lucide-table class="h-5 w-5" /> Semana
                </a>
                <button type="button" class="v-btn-suave !min-h-[44px] !px-4 max-lg:!min-h-[36px] max-lg:justify-self-start max-lg:!border-0 max-lg:!bg-transparent max-lg:!px-0 max-lg:!font-normal max-lg:!text-azul" :class="editando && 'lg:!border-gold lg:!bg-gold/15'" @click="editando = !editando" :aria-pressed="editando">
                    <x-lucide-pencil class="h-5 w-5" />
                    <span x-text="editando ? 'Listo' : 'Editar pasos'"></span>
                </button>
            </div>
        </section>

        <div class="flex flex-col gap-1 lg:grid lg:grid-cols-2 lg:items-start lg:gap-4">
            @foreach (\Modules\Rutina\Entities\Habit::BLOQUES as $clave => $nombre)
                <section class="v-tarjeta !p-0 max-lg:!bg-transparent" :class="momento === @js($clave) && 'order-first lg:order-none'">
                    <header class="flex items-center gap-3 px-4 pb-2 pt-[22px] lg:px-6 lg:pb-3 lg:pt-6">
                        <button type="button" class="flex min-w-0 flex-1 items-center gap-2 text-left lg:pointer-events-none" @click="plegar(@js($clave))"
                            :aria-expanded="abierto(@js($clave))">
                            <span class="v-etiqueta max-lg:!text-xl">
                                <x-dynamic-component :component="'lucide-' . $iconos[$clave]" class="h-4 w-4 max-lg:hidden" />
                                {{ $nombre }}
                            </span>
                            <span x-show="momento === @js($clave)" class="rounded-full bg-gold/20 px-2 py-0.5 text-xs font-bold text-ink dark:bg-gold/35">Ahora</span>
                        </button>
                        <span class="cifra text-sm font-bold text-muted max-lg:font-normal" x-text="`${avance(@js($clave)).hechos} de ${avance(@js($clave)).total}`"></span>
                        <span class="text-muted transition-transform lg:hidden" :class="!abierto(@js($clave)) && '-rotate-90'">
                            <x-lucide-chevron-down class="h-4 w-4" />
                        </span>
                    </header>
                    <div class="px-4 lg:px-6" x-show="avance(@js($clave)).total">
                        <div class="v-avance max-lg:mb-2.5 max-lg:h-1.5 max-lg:bg-gold/20 max-lg:dark:bg-gold/30"><span :style="`width: ${avance(@js($clave)).total ? avance(@js($clave)).hechos * 100 / avance(@js($clave)).total : 0}%`"></span></div>
                    </div>

                    <div x-show="abierto(@js($clave))" class="pb-3 pt-2 max-lg:p-0">
                        <ul class="m-0 list-none p-0 max-lg:v-lista">
                            <template x-for="p in pasosDe(@js($clave))" :key="p.id">
                                <li class="flex items-center gap-1 pr-2 lg:pr-4">
                                    <button type="button" @click="alternar(p)" :aria-pressed="hecho(p)"
                                        class="flex min-h-[52px] min-w-0 flex-1 items-center gap-3 text-left transition-colors max-lg:v-fila lg:px-6 lg:hover:bg-canvas/60"
                                        :class="editando && !aplicaHoy(p) && 'opacity-50'">
                                        <x-casilla hecho="hecho(p)" x-show="!editando" />
                                        <x-lucide-pencil class="h-5 w-5 shrink-0 text-muted" x-show="editando" />
                                        <span class="min-w-0 flex-1 py-2">
                                            <span class="block text-base leading-snug max-lg:text-[17px]" :class="hecho(p) && !editando ? 'text-muted lg:line-through lg:decoration-gold/70' : 'text-ink'" x-text="p.name"></span>
                                            <span class="block text-[13px] text-muted" x-show="editando || p.note" x-text="editando ? diasTexto(p) : p.note"></span>
                                        </span>
                                        <span x-show="!editando && racha(p)" class="flex shrink-0 items-center gap-1 text-xs font-bold text-muted" :title="'Racha: ' + racha(p)">
                                            <x-lucide-flame class="h-3.5 w-3.5 text-gold" /><span x-text="racha(p)"></span>
                                        </span>
                                    </button>
                                    <template x-if="editando">
                                        <span class="flex shrink-0">
                                            <button type="button" class="flex h-10 w-10 items-center justify-center rounded-xl text-muted hover:bg-soft/60 hover:text-ink" @click="mover(p, -1)">
                                                <x-lucide-arrow-up class="h-4 w-4" /><span class="sr-only">Subir</span>
                                            </button>
                                            <button type="button" class="flex h-10 w-10 items-center justify-center rounded-xl text-muted hover:bg-soft/60 hover:text-ink" @click="mover(p, 1)">
                                                <x-lucide-arrow-down class="h-4 w-4" /><span class="sr-only">Bajar</span>
                                            </button>
                                        </span>
                                    </template>
                                </li>
                            </template>
                        </ul>
                        <p class="m-0 px-[18px] py-3 text-[15px] text-muted max-lg:rounded-[24px] max-lg:bg-surface lg:px-6" x-show="!pasosDe(@js($clave)).length">
                            {{ $clave === 'weekly' ? 'Sin pasos semanales.' : 'Hoy no hay pasos en este bloque.' }}
                        </p>
                        <div class="px-[18px] pt-1 max-lg:px-0 max-lg:pt-2 lg:px-6" x-show="editando">
                            <button type="button" class="v-btn-suave w-full !min-h-[44px]" @click="nuevo(@js($clave))">
                                <x-lucide-plus class="h-5 w-5" /> Agregar paso a {{ mb_strtolower($nombre) }}
                            </button>
                        </div>
                    </div>
                </section>
            @endforeach
        </div>

        {{-- Nada todavía --}}
        <section class="v-tarjeta" x-show="!pasos.length" x-cloak>
            <x-estado-vacio ilustracion titulo="Tu rutina está vacía"
                texto="Agrega los pasos de tu mañana, tu día y tu noche; cada día los irás marcando.">
                <button type="button" class="v-btn-secundario" @click="nuevo()">Agregar paso</button>
            </x-estado-vacio>
        </section>

        {{-- Frase del día (el "Tip extra" de tu hoja) --}}
        <section class="relative overflow-hidden rounded-[20px] border border-gold/40 bg-gold/10 px-5 py-4 max-lg:mt-6 max-lg:rounded-[24px] max-lg:border-0 max-lg:bg-surface lg:px-6">
            <div class="flex items-start gap-3">
                <x-destello class="mt-1 h-5 w-5 shrink-0" />
                <div class="min-w-0 flex-1" x-show="fraseEdit === null">
                    <p class="m-0 font-mano text-[22px] leading-snug text-ink max-lg:font-sans max-lg:text-[17px] max-lg:italic" x-show="frase" x-text="frase"></p>
                    <p class="m-0 text-[15px] text-muted" x-show="!frase">Escribe una frase que te acompañe cada día.</p>
                </div>
                <form class="min-w-0 flex-1" x-show="fraseEdit !== null" x-cloak @submit.prevent="guardarFrase()">
                    <label for="frase-dia" class="sr-only">Frase del día</label>
                    <textarea id="frase-dia" x-ref="frase" x-model="fraseEdit" maxlength="255" rows="2" class="v-campo"
                        @keydown.enter.prevent="guardarFrase()" @keydown.escape="fraseEdit = null"></textarea>
                    <div class="mt-2 flex gap-2">
                        <button type="submit" class="v-btn-secundario !min-h-[40px]">Guardar</button>
                        <button type="button" class="v-btn-suave !min-h-[40px]" @click="fraseEdit = null">Cancelar</button>
                    </div>
                </form>
                <button type="button" x-show="fraseEdit === null" @click="editarFrase()"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-muted hover:bg-gold/20 hover:text-ink">
                    <x-lucide-pencil class="h-4 w-4" /><span class="sr-only">Editar frase del día</span>
                </button>
            </div>
        </section>

        {{-- Hoja: crear o editar un paso --}}
        <x-bottom-sheet nombre="paso" titulo="Paso de la rutina">
            <template x-if="form">
                <form method="POST" action="{{ route('rutina.pasos.store') }}" @submit.prevent="guardarPaso()" class="space-y-5">
                    @csrf
                    <div>
                        <label for="paso-nombre" class="mb-1.5 block text-sm font-bold text-ink">Nombre</label>
                        <input id="paso-nombre" x-model="form.name" maxlength="100" required class="v-campo" placeholder="Ej. Vaso de agua al levantarme">
                    </div>
                    <div>
                        <span class="mb-1.5 block text-sm font-bold text-ink">Bloque</span>
                        <div class="grid grid-cols-2 gap-2">
                            <template x-for="b in bloques" :key="b.clave">
                                <button type="button" @click="form.block = b.clave" :aria-pressed="form.block === b.clave"
                                    class="min-h-[44px] rounded-xl border px-3 text-sm font-bold transition-colors"
                                    :class="form.block === b.clave ? 'border-ink bg-ink text-surface' : 'border-soft text-ink hover:bg-soft/50'" x-text="b.nombre"></button>
                            </template>
                        </div>
                    </div>
                    <div x-show="form.block !== 'weekly'">
                        <span class="mb-1.5 block text-sm font-bold text-ink">Días</span>
                        <div class="flex gap-1.5">
                            <template x-for="[n, letra, nombre] in dias" :key="n">
                                <button type="button" @click="alternarDia(n)" :aria-pressed="form.dias.includes(n)" :aria-label="nombre"
                                    class="flex h-11 flex-1 items-center justify-center rounded-full border text-sm font-extrabold transition-colors"
                                    :class="form.dias.includes(n) ? 'border-gold bg-gold text-[#1E2A44]' : 'border-soft text-muted'" x-text="letra"></button>
                            </template>
                        </div>
                        <p class="m-0 mt-1.5 text-[13px] text-muted" x-text="form.dias.length === 7 ? 'Todos los días' : 'Solo los días marcados'"></p>
                    </div>
                    <p class="m-0 text-[13px] text-muted" x-show="form.block === 'weekly'">Se marca una vez en la semana, el día que lo hagas; se reinicia cada lunes.</p>
                    <div>
                        <label for="paso-nota" class="mb-1.5 block text-sm font-bold text-ink">Nota <span class="font-normal text-muted">(opcional)</span></label>
                        <input id="paso-nota" x-model="form.note" maxlength="255" class="v-campo" placeholder="Ej. los lunes descanso">
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="v-btn-secundario flex-1" :disabled="guardando || !form.name.trim()" x-text="form.id ? 'Guardar paso' : 'Agregar paso'"></button>
                        <button type="button" x-show="form.id" class="v-btn-suave" @click="archivar()">
                            <x-lucide-archive class="h-5 w-5" /> Archivar
                        </button>
                    </div>
                </form>
            </template>
        </x-bottom-sheet>
    </div>
</x-vitae-layout>
