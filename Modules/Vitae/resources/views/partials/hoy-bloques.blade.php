{{--
    Bloques de Hoy, una sola vista para celular y computadora (docs/diseno-visual.md, "Diseño móvil" y "Diseño de
    computadora"). Va dentro del x-data de hoyApp. Recibe $hoy, $rutas y $secciones.
    - Celular: rutina y ánimo en dos tejas, lo que toca ahora, pendientes (3) y dinero, en ese orden (max-lg:order-*:
      las dos columnas se deshacen con max-lg:contents).
    - Computadora: izquierda la rutina del momento y los pendientes; derecha lo que sigue en Mi semana, el ánimo y el
      dinero. Las tejas y "Ahora toca" son solo del celular; "Rutina" y "Lo que sigue" solo de computadora.
--}}
@php
    // Caritas en tono suave (los nombres son los del Diario): fondo y boca, de triste a contenta
    $caras = [
        1 => ['#E3A29C', 'M10 25q7-8 14 0'],
        2 => ['#E8B795', 'M11 24q6-4 12 0'],
        3 => ['#E6D59A', 'M11 23h12'],
        4 => ['#A9CDB6', 'M11 21q6 5 12 0'],
        5 => ['#83BEA5', 'M10 20q7 9 14 0'],
    ];
    $animos = \Modules\Diario\Entities\JournalEntry::ANIMOS;
    $flecha = 'h-[17px] w-[17px] shrink-0 text-borde';
@endphp

<div class="flex flex-col lg:grid lg:grid-cols-2 lg:items-start lg:gap-x-7">
    {{-- ===================== Columna izquierda (computadora) ===================== --}}
    <div class="max-lg:contents lg:-mt-[26px]">
        {{-- Rutina del momento (computadora) --}}
        @if ($hoy['rutina'] !== null)
            <section class="hidden lg:block" aria-label="Rutina del momento">
                <div class="v-seccion">
                    <h2>Rutina</h2>
                    @if ($secciones['rutina']['url'] ?? null)
                        <a href="{{ $secciones['rutina']['url'] }}" class="v-liga">Toda la rutina</a>
                    @endif
                </div>
                <ul class="v-lista">
                    <li class="flex items-center gap-3.5 px-4 py-3.5">
                        <svg viewBox="0 0 44 44" class="h-11 w-11 shrink-0 -rotate-90" aria-hidden="true">
                            <circle cx="22" cy="22" r="18" fill="none" stroke-width="5" class="stroke-gold/25 dark:stroke-gold/35" />
                            <circle cx="22" cy="22" r="18" fill="none" stroke-width="5" stroke-linecap="round" pathLength="100"
                                class="stroke-gold transition-[stroke-dasharray] duration-300" x-show="hechos" :stroke-dasharray="`${avanceBloque} 100`" />
                        </svg>
                        <span class="min-w-0 flex-1">
                            <span class="cifra block text-[17px] font-semibold" x-text="rutina.pasos.length ? `${hechos} de ${rutina.pasos.length} pasos` : rutina.nombre"></span>
                            <span class="v-secundario block" x-text="rutina.avanceDia !== null ? `${rutina.nombre} · hoy llevas ${rutina.avanceDia}% de toda tu rutina` : rutina.nombre"></span>
                        </span>
                    </li>
                    <template x-for="p in rutina.pasos" :key="'r' + p.id">
                        <li>
                            <button type="button" class="v-fila" @click="alternarPaso(p)" :aria-pressed="p.hecho">
                                <span class="v-casilla" :class="p.hecho && 'v-casilla-hecha'"><x-lucide-check class="h-3.5 w-3.5" stroke-width="2.6" /></span>
                                <span class="min-w-0 flex-1" :class="p.hecho && 'text-muted'">
                                    <span class="block" x-text="p.name"></span>
                                    <span class="v-secundario block" x-show="p.note" x-text="p.note"></span>
                                </span>
                            </button>
                        </li>
                    </template>
                    <template x-if="!rutina.pasos.length">
                        <li><p class="v-fila m-0 text-muted"
                            x-text="rutina.hayPasos ? `No hay pasos de ${rutina.nombre.toLowerCase()} para hoy.` : 'Arma tu rutina con los pasos de la mañana, el día y la noche.'"></p></li>
                    </template>
                </ul>
            </section>
        @endif

        {{-- Pendientes: 3 en el celular, la lista completa en computadora --}}
        @if ($hoy['tareas'] !== null)
            <section class="max-lg:order-4" aria-label="Pendientes">
                <div class="v-seccion">
                    <h2>Pendientes</h2>
                    <a href="{{ $secciones['tareas']['url'] ?? '#' }}" class="v-liga" x-text="!escritorio && tareas.total > 3 ? `Ver los ${tareas.total}` : 'Ver todos'">Ver todos</a>
                </div>
                <ul class="v-lista">
                    <template x-for="t in tareas.lista.slice(0, escritorio ? tareas.lista.length : 3)" :key="t.id">
                        <li>
                            <button type="button" class="v-fila" @click="!t.completed && completar(t)" :aria-pressed="t.completed">
                                <span class="v-casilla" :class="t.completed ? 'v-casilla-hecha' : (t.grupo === 'atrasadas' && '!border-loss')"><x-lucide-check class="h-3.5 w-3.5" stroke-width="2.6" /></span>
                                <span class="min-w-0 flex-1 break-words" :class="t.completed && 'opacity-60'" x-text="t.title"></span>
                                <x-lucide-flag class="h-4 w-4 shrink-0 text-muted" x-show="t.priority" aria-label="Prioridad alta" />
                                <span class="v-secundario !text-loss" x-show="t.grupo === 'atrasadas'">Atrasado</span>
                            </button>
                        </li>
                    </template>
                    <template x-if="escritorio && !tareas.lista.length">
                        <li><p class="v-fila m-0 text-muted" x-text="tareas.pendientes ? 'Nada atrasado ni para hoy.' : 'No tienes pendientes. ¡Bien!'"></p></li>
                    </template>
                    <li>
                        <form method="POST" action="{{ $rutas['tareas'] }}" @submit.prevent="agregarTarea()" class="v-fila">
                            @csrf
                            <input type="hidden" name="due_date" value="{{ $hoy['fecha'] }}">
                            <span class="grid h-6 w-6 shrink-0 place-items-center text-azul"><x-lucide-plus class="h-5 w-5" /></span>
                            <label for="hoy-tarea" class="sr-only">Nuevo pendiente para hoy</label>
                            <input id="hoy-tarea" name="title" x-model="nuevaTarea" maxlength="200" autocomplete="off" enterkeyhint="done"
                                class="min-h-[38px] min-w-0 flex-1 border-0 bg-transparent p-0 text-[17px] text-ink placeholder:text-azul focus:ring-0" placeholder="Agregar para hoy">
                            <button type="submit" x-show="nuevaTarea.trim()" x-cloak :disabled="agregando" class="min-h-[38px] px-1 text-[15px] font-medium text-azul">Agregar</button>
                        </form>
                    </li>
                </ul>
                <p class="v-secundario m-0 px-4 pt-2" x-show="escritorio && tareas.total > tareas.lista.length" x-cloak
                    x-text="`Y ${tareas.total - tareas.lista.length} más para hoy o sin fecha.`"></p>
            </section>
        @endif
    </div>

    {{-- ===================== Columna derecha (computadora) ===================== --}}
    <div class="max-lg:contents lg:-mt-[26px]">
        {{-- Rutina y ánimo en dos tejas (celular) --}}
        @if ($hoy['rutina'] !== null || $hoy['animo'] !== null)
            <div class="grid gap-3 max-lg:order-1 lg:hidden {{ $hoy['rutina'] !== null && $hoy['animo'] !== null ? 'grid-cols-2' : '' }}">
                @if ($hoy['rutina'] !== null)
                    <a href="{{ $secciones['rutina']['url'] ?? '#' }}" class="flex h-[134px] flex-col justify-between rounded-[24px] bg-surface px-4 py-3.5 text-ink no-underline transition-transform active:scale-[.97]">
                        <span class="v-secundario font-medium">Rutina</span>
                        <span class="flex items-center gap-3">
                            <svg viewBox="0 0 76 76" class="h-[62px] w-[62px] shrink-0 -rotate-90" aria-hidden="true">
                                <circle cx="38" cy="38" r="32" fill="none" stroke-width="11" class="stroke-gold/25 dark:stroke-gold/35" />
                                <circle cx="38" cy="38" r="32" fill="none" stroke-width="11" stroke-linecap="round" pathLength="100"
                                    class="stroke-gold transition-[stroke-dasharray] duration-300" x-show="hechos" :stroke-dasharray="`${avanceBloque} 100`" />
                            </svg>
                            <span class="min-w-0">
                                <span class="cifra block text-[22px] font-semibold leading-tight" x-text="`${hechos}/${rutina.pasos.length}`"></span>
                                <span class="block text-[13px] leading-tight text-muted" x-text="rutina.nombre"></span>
                            </span>
                        </span>
                    </a>
                @endif

                @if ($hoy['animo'] !== null)
                    <button type="button" @click="animoAbierto = !animoAbierto" :aria-expanded="animoAbierto"
                        class="flex h-[134px] flex-col justify-between rounded-[24px] bg-surface px-4 py-3.5 text-left text-ink transition-transform active:scale-[.97]">
                        <span class="v-secundario font-medium">Ánimo</span>
                        <span>
                            @foreach ($caras as $n => [$fondo, $boca])
                                <span x-show="mood === {{ $n }}" @if ($hoy['animo']['mood'] !== $n) x-cloak @endif>
                                    <span class="grid h-[42px] w-[42px] place-items-center rounded-full text-[#1E2A44]" style="background: {{ $fondo }}">
                                        <svg viewBox="0 0 34 34" class="h-[34px] w-[34px]" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M11 12v.5M23 12v.5{{ $boca }}" /></svg>
                                    </span>
                                    <span class="mt-1 block text-xl font-semibold leading-tight">{{ $animos[$n][0] }}</span>
                                </span>
                            @endforeach
                            <span x-show="mood === null" @if ($hoy['animo']['mood'] !== null) x-cloak @endif>
                                <span class="grid h-[42px] w-[42px] place-items-center rounded-full bg-soft text-muted"><x-lucide-plus class="h-5 w-5" /></span>
                                <span class="mt-1 block text-[17px] font-medium leading-tight">¿Cómo estás?</span>
                            </span>
                        </span>
                    </button>
                @endif
            </div>
        @endif

        {{-- Ahora toca: la actividad de Mi semana y los pasos del momento (celular) --}}
        @if ($hoy['rutina'] !== null || $hoy['agenda'] !== null)
            <section class="max-lg:order-3 lg:hidden" aria-label="Ahora toca">
                <div class="v-seccion">
                    <h2>Ahora toca</h2>
                    @if ($hoy['agenda'] !== null)
                        <a href="{{ $secciones['semana']['url'] ?? '#' }}" class="v-liga">Ver semana</a>
                    @endif
                </div>
                <ul class="v-lista">
                    @if ($hoy['agenda'] !== null)
                        <template x-for="e in agenda.entradas.slice(0, 1)" :key="'a' + e.id">
                            <li>
                                <div class="v-fila">
                                    <span class="flex w-6 shrink-0 justify-center"><span class="h-8 w-[5px] rounded-full" :style="`background-color: ${e.color ?? '#8A94A6'}`"></span></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate" x-text="e.title"></span>
                                        <span class="v-secundario cifra block" x-text="e.start_time ? (e.end_time ? `${e.start_time} a ${e.end_time}` : e.start_time) : 'Sin hora'"></span>
                                    </span>
                                    <span class="v-secundario" x-text="e.ahora ? 'En curso' : 'Sigue'"></span>
                                </div>
                            </li>
                        </template>
                    @endif
                    @if ($hoy['rutina'] !== null)
                        <template x-for="p in pasosAhora" :key="'p' + p.id">
                            <li>
                                <button type="button" class="v-fila" @click="marcarAhora(p)" :aria-pressed="p.hecho">
                                    <span class="v-casilla" :class="p.hecho && 'v-casilla-hecha'"><x-lucide-check class="h-3.5 w-3.5" stroke-width="2.6" /></span>
                                    <span class="min-w-0 flex-1" :class="p.hecho && 'opacity-60'">
                                        <span class="block" x-text="p.name"></span>
                                        <span class="v-secundario block" x-show="p.note" x-text="p.note"></span>
                                    </span>
                                </button>
                            </li>
                        </template>
                        <template x-if="!pasosAhora.length">
                            <li>
                                <a class="v-fila" href="{{ $secciones['rutina']['url'] ?? '#' }}">
                                    <span class="v-casilla" :class="rutina.pasos.length && 'v-casilla-hecha'"><x-lucide-check class="h-3.5 w-3.5" stroke-width="2.6" /></span>
                                    <span class="min-w-0 flex-1 text-muted"
                                        x-text="rutina.pasos.length ? 'Terminaste los pasos de este momento' : (rutina.hayPasos ? 'No hay pasos en este momento' : 'Arma tu rutina')"></span>
                                </a>
                            </li>
                        </template>
                    @else
                        <template x-if="!agenda.entradas.length">
                            <li><p class="v-fila m-0 text-muted" x-text="agenda.deHoy ? 'Ya no queda nada más hoy' : 'No tienes nada para hoy'"></p></li>
                        </template>
                    @endif
                </ul>
            </section>
        @endif

        {{-- Lo que sigue en Mi semana (computadora) --}}
        @if ($hoy['agenda'] !== null)
            <section class="hidden lg:block" aria-label="Lo que sigue">
                <div class="v-seccion">
                    <h2>Lo que sigue</h2>
                    <a href="{{ $secciones['semana']['url'] ?? '#' }}" class="v-liga">Mi semana</a>
                </div>
                <ul class="v-lista">
                    <template x-for="e in agenda.entradas" :key="'s' + e.id">
                        <li>
                            <div class="v-fila">
                                <span class="flex w-6 shrink-0 justify-center"><span class="h-8 w-[5px] rounded-full" :style="`background-color: ${e.color ?? '#8A94A6'}`"></span></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate" x-text="e.title"></span>
                                    <span class="v-secundario cifra block" x-text="e.start_time ? (e.end_time ? `${e.start_time} a ${e.end_time}` : e.start_time) : 'Sin hora'"></span>
                                </span>
                                <span class="v-secundario" :class="e.ahora && '!text-azul font-medium'" x-text="e.ahora ? 'Ahora' : ''"></span>
                            </div>
                        </li>
                    </template>
                    <template x-if="!agenda.entradas.length">
                        <li><p class="v-fila m-0 text-muted" x-text="agenda.deHoy ? 'Ya no queda nada más hoy en Mi semana.' : 'No tienes nada en Mi semana para hoy.'"></p></li>
                    </template>
                </ul>
                <p class="v-secundario m-0 px-4 pt-2" x-show="agenda.mas" x-cloak x-text="`Y ${agenda.mas} más hoy.`"></p>
            </section>
        @endif

        {{-- Ánimo: en el celular se abre desde su teja; en computadora siempre está --}}
        @if ($hoy['animo'] !== null)
            <section class="max-lg:order-2" aria-label="¿Cómo te sientes?">
                <div class="v-seccion hidden lg:flex">
                    <h2>¿Cómo te sientes?</h2>
                    @if ($secciones['diario']['url'] ?? null)
                        <a href="{{ $secciones['diario']['url'] }}" class="v-liga">Escribir</a>
                    @endif
                </div>
                <div x-show="animoAbierto" x-cloak x-transition.opacity.duration.200ms class="mt-3 rounded-[24px] bg-surface p-4 lg:!mt-0 lg:!block lg:rounded-[20px]">
                    <div class="flex items-center justify-between lg:hidden">
                        <span class="v-secundario font-medium">¿Cómo te sientes?</span>
                        @if ($secciones['diario']['url'] ?? null)
                            <a href="{{ $secciones['diario']['url'] }}" class="v-liga">Escribir</a>
                        @endif
                    </div>
                    <div class="mt-3 flex justify-between lg:mt-0 lg:justify-around">
                        @foreach ($caras as $n => [$fondo, $boca])
                            <button type="button" @click="elegirAnimo({{ $n }}); animoAbierto = false" :aria-pressed="mood === {{ $n }}" aria-label="{{ $animos[$n][0] }}"
                                class="flex flex-col items-center gap-1.5 text-muted transition-transform active:scale-95">
                                <span class="grid h-12 w-12 place-items-center rounded-full"
                                    :class="mood === {{ $n }} ? 'text-[#1E2A44]' : 'bg-soft'" :style="mood === {{ $n }} ? 'background: {{ $fondo }}' : ''">
                                    <svg viewBox="0 0 34 34" class="h-[34px] w-[34px]" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M11 12v.5M23 12v.5{{ $boca }}" /></svg>
                                </span>
                                <span class="hidden text-[13px] lg:block" :class="mood === {{ $n }} && 'font-medium text-ink'" aria-hidden="true">{{ $animos[$n][0] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Dinero --}}
        @if ($hoy['finanzas'] !== null)
            <section class="max-lg:order-5" aria-label="Dinero">
                <div class="v-seccion">
                    <h2>Dinero</h2>
                    @if ($secciones['finanzas']['url'] ?? null)
                        <a href="{{ $secciones['finanzas']['url'] }}" class="v-liga hidden lg:inline-flex">Finanzas</a>
                    @endif
                </div>
                <ul class="v-lista v-lista-teja">
                    <li>
                        <a class="v-fila" href="{{ $secciones['finanzas']['url'] ?? '#' }}">
                            <span class="v-teja bg-[#2B62C9]"><x-lucide-arrow-up-right class="h-[19px] w-[19px]" /></span>
                            <span class="flex-1" x-text="finanzas.hayCuentas ? 'Gastado hoy' : 'Agrega tus cuentas'"></span>
                            <span class="cifra text-muted" x-show="finanzas.hayCuentas" x-text="dinero(finanzas.gastadoHoy)"></span>
                            <x-lucide-chevron-right class="{{ $flecha }}" />
                        </a>
                    </li>
                    <li class="hidden lg:block" x-show="finanzas.hayCuentas">
                        <a class="v-fila" href="{{ $secciones['finanzas']['url'] ?? '#' }}">
                            <span class="v-teja bg-[#2E7D5B]"><x-lucide-wallet class="h-[19px] w-[19px]" /></span>
                            <span class="flex-1">Patrimonio neto</span>
                            <span class="cifra font-medium" :class="finanzas.neto < 0 && 'text-loss'" x-text="dinero(finanzas.neto)"></span>
                            <x-lucide-chevron-right class="{{ $flecha }}" />
                        </a>
                    </li>
                    <template x-for="p in finanzas.pagos" :key="'p' + p.id">
                        <li>
                            <a class="v-fila" :href="`{{ url('/finanzas/cuentas') }}/${p.id}`">
                                <span class="v-teja bg-[#C2453D]"><x-lucide-credit-card class="h-[19px] w-[19px]" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate" x-text="p.nombre"></span>
                                    <span class="v-secundario block" :class="p.dias <= 3 && '!text-loss'" x-text="`Paga ${diasPago(p.dias)}`"></span>
                                </span>
                                <span class="cifra text-muted" x-text="dinero(p.deuda)"></span>
                                <x-lucide-chevron-right class="{{ $flecha }}" />
                            </a>
                        </li>
                    </template>
                    <template x-for="f in finanzas.fijos ?? []" :key="'f' + f.id">
                        <li>
                            <a class="v-fila" href="{{ Route::has('finanzas.fijos') ? route('finanzas.fijos') : '#' }}">
                                <span class="v-teja bg-[#5D6472]"><x-lucide-repeat class="h-[19px] w-[19px]" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate" x-text="f.nombre"></span>
                                    <span class="v-secundario block" :class="f.atrasado && '!text-loss'" x-text="f.cuando"></span>
                                </span>
                                <span class="cifra text-muted" x-text="dinero(f.monto)"></span>
                                <x-lucide-chevron-right class="{{ $flecha }}" />
                            </a>
                        </li>
                    </template>
                    <template x-for="i in finanzas.porLiquidar" :key="'l' + i.id">
                        <li>
                            <a class="v-fila" :href="`{{ url('/finanzas/plazos') }}/${i.id}`">
                                <span class="v-teja bg-[#2F7A58]"><x-lucide-calendar-check class="h-[19px] w-[19px]" /></span>
                                <span class="min-w-0 flex-1"><span class="block truncate" x-text="i.nombre"></span><span class="v-secundario block">Por liquidar</span></span>
                                <span class="cifra text-muted" x-text="dinero(i.capital)"></span>
                                <x-lucide-chevron-right class="{{ $flecha }}" />
                            </a>
                        </li>
                    </template>
                    <template x-for="i in finanzas.porCobrar" :key="'c' + i.id">
                        <li>
                            <a class="v-fila" :href="`{{ url('/finanzas/plazos') }}/${i.id}`">
                                <span class="v-teja bg-[#2F7A58]"><x-lucide-coins class="h-[19px] w-[19px]" /></span>
                                <span class="min-w-0 flex-1"><span class="block truncate" x-text="i.nombre"></span><span class="v-secundario block">Interés por cobrar</span></span>
                                <x-lucide-chevron-right class="{{ $flecha }}" />
                            </a>
                        </li>
                    </template>
                </ul>
            </section>
        @endif
    </div>
</div>
