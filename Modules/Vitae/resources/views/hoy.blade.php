{{--
    Hoy: encabezado marino con saludo y fecha (hora local del usuario) y un bloque por cada módulo permitido.
    Celular: partials/hoy-movil (Diseño móvil). Escritorio: izquierda ánimo y rutina; derecha lo que sigue, pendientes y
    finanzas. Las dos vistas comparten el mismo hoyApp.
    Datos: Modules\Vitae\Services\Hoy ($hoy); interactividad: resources/js/vitae/hoy.js (hoyApp).
--}}
@php
    // Solo las rutas de los módulos permitidos (sin permiso, ni siquiera se ven en la página)
    $rutas = [
        'hoy' => route('home.home'),
        'diario' => $hoy['animo'] !== null ? url('/diario/' . $hoy['fecha']) : null,
        'paso' => $hoy['rutina'] !== null ? url('/rutina/pasos/__ID__/toggle') : null,
        'tarea' => $hoy['tareas'] !== null ? url('/tareas/__ID__/toggle') : null,
        'tareas' => $hoy['tareas'] !== null ? url('/tareas') : null,
    ];
    $hayBloques = collect(['animo', 'rutina', 'agenda', 'tareas', 'finanzas'])->contains(fn ($b) => $hoy[$b] !== null);
@endphp

<x-vitae-layout titulo="Hoy" seccion="hoy" :antetitulo="$hoy['fechaTexto']"
    :botones="[['name' => $avisosSinLeer ? 'Avisos, ' . $avisosSinLeer . ' sin leer' : 'Avisos', 'icon' => 'bell', 'href' => route('avisos.index'), 'badge' => $avisosSinLeer]]">
    {{-- Encabezado de Hoy con el patrón Órbitas: sol en la mañana y la tarde, luna en la noche --}}
    <x-slot:encabezado>
        <header class="relative shrink-0 overflow-hidden rounded-b-[28px] text-white lg:rounded-none"
            style="background-color: {{ $hoy['momento'] === 'noche' ? '#172033' : '#1E2A44' }}">
            <img src="{{ asset('images/brand/vitae-orbitas-' . $hoy['momento'] . '.svg') }}" alt=""
                class="pointer-events-none absolute right-0 top-1/2 h-[220px] w-auto max-w-none -translate-y-1/2 lg:h-[260px]">
            <div class="relative mx-auto max-w-[1200px] px-4 pb-8 pt-5 lg:px-8 lg:pb-10 lg:pt-8">
                <a href="{{ route('avisos.index') }}" class="absolute right-8 top-8 hidden h-11 w-11 place-items-center rounded-full bg-white/10 text-white no-underline hover:bg-white/20 lg:grid">
                    <x-lucide-bell class="h-5 w-5" />
                    <span class="sr-only">{{ $avisosSinLeer ? 'Avisos, ' . $avisosSinLeer . ' sin leer' : 'Avisos' }}</span>
                    @if ($avisosSinLeer)
                        <span class="cifra absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-loss px-1 text-[11px] font-semibold text-white" aria-hidden="true">{{ $avisosSinLeer }}</span>
                    @endif
                </a>
                <p class="m-0 hidden text-[13px] text-[#98A3B8] lg:block">Vitae <span class="px-1">›</span> <strong class="text-[#F0BC55]">Hoy</strong></p>
                <p class="m-0 font-mano text-[27px] leading-none text-[#F0BC55] lg:mt-2 lg:text-[30px]">{{ $hoy['saludo'] }}, {{ $hoy['nombre'] }}</p>
                <h1 class="m-0 mt-1.5 font-titulo text-[36px] leading-none text-white lg:text-[46px]">{{ $hoy['fechaTexto'] }}</h1>
            </div>
        </header>
    </x-slot:encabezado>

    @if (! $hayBloques)
        <section class="v-tarjeta">
            <x-estado-vacio texto="Todavía no tienes módulos asignados. Pide al administrador que te dé acceso." />
        </section>
    @else
        <div x-data="hoyApp({ datos: @js($hoy), rutas: @js($rutas) })">
        @include('vitae::partials.hoy-movil')

        <div class="hidden gap-6 lg:grid lg:grid-cols-2 lg:items-start">
            {{-- ===== Izquierda: ánimo y rutina ===== --}}
            <div class="space-y-4 lg:space-y-6">
                @if ($hoy['animo'] !== null)
                    <section class="v-tarjeta space-y-3" aria-label="Ánimo">
                        @include('vitae::partials.hoy-titulo', ['etiqueta' => '¿Cómo te sientes?', 'icono' => 'smile', 'url' => $secciones['diario']['url'] ?? null, 'enlace' => 'Escribir'])
                        <x-mood-picker />
                    </section>
                @endif

                @if ($hoy['rutina'] !== null)
                    <section class="v-tarjeta !px-0 !pb-2" aria-label="Rutina del momento">
                        <div class="px-[18px] lg:px-6">
                            @include('vitae::partials.hoy-titulo', ['etiqueta' => 'Rutina · ' . $hoy['rutina']['nombre'], 'icono' => $hoy['rutina']['bloque'] === 'night' ? 'moon' : 'sun', 'url' => $secciones['rutina']['url'] ?? null, 'enlace' => 'Toda la rutina'])
                        </div>
                        <template x-if="rutina.pasos.length">
                            <div>
                                <div class="flex items-center gap-3 px-[18px] pb-2 pt-1 lg:px-6">
                                    <div class="v-avance flex-1"><span :style="`width: ${avanceBloque}%`"></span></div>
                                    <span class="cifra text-sm font-bold text-muted" x-text="`${hechos} de ${rutina.pasos.length}`"></span>
                                </div>
                                <ul class="m-0 list-none p-0">
                                    <template x-for="p in rutina.pasos" :key="p.id">
                                        <li>
                                            <button type="button" @click="alternarPaso(p)" :aria-pressed="p.hecho"
                                                class="flex min-h-[52px] w-full items-center gap-3 px-[18px] text-left transition-colors hover:bg-canvas/60 lg:px-6">
                                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 transition-all duration-150"
                                                    :class="p.hecho ? 'scale-105 border-gold bg-gold' : 'border-muted'">
                                                    <x-lucide-check class="h-4 w-4 text-[#1E2A44]" stroke-width="3" x-show="p.hecho" />
                                                </span>
                                                <span class="min-w-0 flex-1 py-2">
                                                    <span class="block text-base leading-snug" :class="p.hecho ? 'text-muted line-through decoration-gold/70' : 'text-ink'" x-text="p.name"></span>
                                                    <span class="block text-[13px] text-muted" x-show="p.note" x-text="p.note"></span>
                                                </span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                                <p class="m-0 px-[18px] pt-1 text-[13px] text-muted lg:px-6" x-show="rutina.avanceDia !== null">
                                    Hoy llevas <strong class="text-ink" x-text="`${rutina.avanceDia}%`"></strong> de toda tu rutina.
                                </p>
                            </div>
                        </template>
                        <template x-if="!rutina.pasos.length">
                            <p class="m-0 px-[18px] pb-3 text-sm text-muted lg:px-6"
                                x-text="rutina.hayPasos ? `No hay pasos de ${rutina.nombre.toLowerCase()} para hoy.` : 'Arma tu rutina con los pasos de la mañana, el día y la noche.'"></p>
                        </template>
                    </section>
                @endif
            </div>

            {{-- ===== Derecha: lo que sigue, pendientes y finanzas ===== --}}
            <div class="space-y-4 lg:space-y-6">
                @if ($hoy['agenda'] !== null)
                    <section class="v-tarjeta space-y-2" aria-label="Lo que sigue">
                        @include('vitae::partials.hoy-titulo', ['etiqueta' => 'Lo que sigue', 'icono' => 'calendar-days', 'url' => $secciones['semana']['url'] ?? null, 'enlace' => 'Mi semana'])
                        <ul class="m-0 list-none space-y-1 p-0" x-show="agenda.entradas.length">
                            <template x-for="e in agenda.entradas" :key="e.id">
                                <li class="flex min-h-[48px] items-center gap-3 rounded-xl px-2" :class="e.ahora && 'bg-gold/15'">
                                    <span class="h-8 w-1.5 shrink-0 rounded-full" :style="`background-color: ${e.color ?? '#8A94A6'}`"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-[15px] font-semibold text-ink" x-text="e.title"></span>
                                        <span class="block text-[13px] text-muted" x-text="e.start_time ? (e.end_time ? `${e.start_time} a ${e.end_time}` : e.start_time) : 'Sin hora'"></span>
                                    </span>
                                    <span x-show="e.ahora" class="rounded-full bg-gold px-2 py-0.5 text-[11px] font-extrabold uppercase tracking-wide text-[#1E2A44]">Ahora</span>
                                </li>
                            </template>
                        </ul>
                        <p class="m-0 text-[13px] text-muted" x-show="agenda.mas" x-text="`Y ${agenda.mas} más hoy.`"></p>
                        <p class="m-0 text-sm text-muted" x-show="!agenda.entradas.length"
                            x-text="agenda.deHoy ? 'Ya no queda nada más hoy en Mi semana.' : 'No tienes nada en Mi semana para hoy.'"></p>
                    </section>
                @endif

                @if ($hoy['tareas'] !== null)
                    <section class="v-tarjeta !px-0 !pb-3" aria-label="Pendientes">
                        <div class="px-4 lg:px-5">
                            @include('vitae::partials.hoy-titulo', ['etiqueta' => 'Pendientes', 'icono' => 'square-check-big', 'url' => $secciones['tareas']['url'] ?? null, 'enlace' => 'Ver todos'])
                        </div>
                        <ul class="m-0 list-none p-0">
                            <template x-for="t in tareas.lista" :key="t.id">
                                <li class="flex min-h-[52px] items-center gap-2 border-t border-soft px-4 first:border-t-0 lg:px-5">
                                    <button type="button" @click="!t.completed && completar(t)" :aria-pressed="t.completed" :aria-label="'Completar: ' + t.title"
                                        class="-ml-2 flex h-11 w-11 shrink-0 items-center justify-center">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-full border-2 transition-all duration-150"
                                            :class="t.completed ? 'scale-105 border-gold bg-gold' : (t.grupo === 'atrasadas' ? 'border-loss' : 'border-muted')">
                                            <x-lucide-check class="h-4 w-4 text-[#1E2A44]" stroke-width="3" x-show="t.completed" />
                                        </span>
                                    </button>
                                    <span class="min-w-0 flex-1 py-2">
                                        <span class="block break-words text-base leading-snug" :class="t.completed ? 'text-muted line-through' : 'text-ink'" x-text="t.title"></span>
                                        <span class="text-[13px] font-bold text-loss" x-show="t.grupo === 'atrasadas'">Atrasado</span>
                                    </span>
                                    <x-lucide-flag class="h-4 w-4 shrink-0 text-gold" x-show="t.priority" />
                                </li>
                            </template>
                        </ul>
                        <p class="m-0 px-4 pb-1 text-sm text-muted lg:px-5" x-show="!tareas.lista.length"
                            x-text="tareas.pendientes ? 'Nada atrasado ni para hoy.' : 'No tienes pendientes. ¡Bien!'"></p>
                        <p class="m-0 px-4 text-[13px] text-muted lg:px-5" x-show="tareas.total > tareas.lista.length"
                            x-text="`Y ${tareas.total - tareas.lista.length} más para hoy o sin fecha.`"></p>
                        <form method="POST" action="{{ $rutas['tareas'] }}" @submit.prevent="agregarTarea()" class="mt-2 flex items-center gap-2 px-4 lg:px-5">
                            @csrf
                            <input type="hidden" name="due_date" value="{{ $hoy['fecha'] }}">
                            <label for="hoy-tarea" class="sr-only">Nuevo pendiente para hoy</label>
                            <input id="hoy-tarea" name="title" x-model="nuevaTarea" maxlength="200" autocomplete="off" class="v-campo flex-1" placeholder="Agregar un pendiente para hoy">
                            <button type="submit" class="v-btn-secundario h-12 w-12 shrink-0 justify-center !px-0" :disabled="agregando || !nuevaTarea.trim()">
                                <x-lucide-plus class="h-5 w-5" /><span class="sr-only">Agregar</span>
                            </button>
                        </form>
                    </section>
                @endif

                @if ($hoy['finanzas'] !== null)
                    <section class="v-tarjeta space-y-3" aria-label="Finanzas">
                        @include('vitae::partials.hoy-titulo', ['etiqueta' => 'Finanzas', 'icono' => 'wallet', 'url' => $secciones['finanzas']['url'] ?? null, 'enlace' => 'Patrimonio'])
                        <template x-if="finanzas.hayCuentas">
                            <div class="space-y-3">
                                <div class="grid grid-cols-2 gap-2">
                                    <div class="rounded-xl bg-soft/50 px-3 py-2">
                                        <span class="block text-[12px] font-semibold text-muted">Gastado hoy</span>
                                        <span class="cifra block text-lg font-bold text-ink" x-text="dinero(finanzas.gastadoHoy)"></span>
                                    </div>
                                    <div class="rounded-xl bg-soft/50 px-3 py-2">
                                        <span class="block text-[12px] font-semibold text-muted">Patrimonio neto</span>
                                        <span class="cifra block text-lg font-bold" :class="finanzas.neto < 0 ? 'text-loss' : 'text-ink'" x-text="dinero(finanzas.neto)"></span>
                                    </div>
                                </div>
                                <ul class="m-0 list-none space-y-1 p-0" x-show="finanzas.porLiquidar.length || finanzas.porCobrar.length || finanzas.pagos.length || finanzas.fijos?.length">
                                    <template x-for="f in finanzas.fijos ?? []" :key="'f' + f.id">
                                        <li><a href="{{ Route::has('finanzas.fijos') ? route('finanzas.fijos') : '#' }}" class="flex min-h-[44px] items-center gap-2 rounded-xl px-2 no-underline hover:bg-soft/50">
                                            <x-lucide-repeat class="h-4 w-4 shrink-0" ::class="f.atrasado ? 'text-loss' : 'text-muted'" />
                                            <span class="min-w-0 flex-1 truncate text-sm text-ink"><strong x-text="f.nombre"></strong> · <span x-text="f.cuando.toLowerCase()" :class="f.atrasado && 'font-bold text-loss'"></span></span>
                                            <span class="cifra text-sm font-bold text-ink" x-text="dinero(f.monto)"></span>
                                        </a></li>
                                    </template>
                                    <template x-for="i in finanzas.porLiquidar" :key="'l' + i.id">
                                        <li><a :href="`{{ url('/finanzas/plazos') }}/${i.id}`" class="flex min-h-[44px] items-center gap-2 rounded-xl px-2 no-underline hover:bg-soft/50">
                                            <x-lucide-calendar-check class="h-4 w-4 shrink-0 text-gold" />
                                            <span class="min-w-0 flex-1 truncate text-sm text-ink"><strong>Por liquidar:</strong> <span x-text="i.nombre"></span></span>
                                            <span class="cifra text-sm font-bold text-ink" x-text="dinero(i.capital)"></span>
                                        </a></li>
                                    </template>
                                    <template x-for="i in finanzas.porCobrar" :key="'c' + i.id">
                                        <li><a :href="`{{ url('/finanzas/plazos') }}/${i.id}`" class="flex min-h-[44px] items-center gap-2 rounded-xl px-2 no-underline hover:bg-soft/50">
                                            <x-lucide-coins class="h-4 w-4 shrink-0 text-gain" />
                                            <span class="min-w-0 flex-1 truncate text-sm text-ink"><strong>Cobrar interés:</strong> <span x-text="i.nombre"></span></span>
                                        </a></li>
                                    </template>
                                    <template x-for="p in finanzas.pagos" :key="'p' + p.id">
                                        <li><a :href="`{{ url('/finanzas/cuentas') }}/${p.id}`" class="flex min-h-[44px] items-center gap-2 rounded-xl px-2 no-underline hover:bg-soft/50">
                                            <x-lucide-credit-card class="h-4 w-4 shrink-0" ::class="p.dias <= 3 ? 'text-loss' : 'text-muted'" />
                                            <span class="min-w-0 flex-1 truncate text-sm text-ink"><strong x-text="p.nombre"></strong> · paga <span x-text="diasPago(p.dias)" :class="p.dias <= 3 && 'font-bold text-loss'"></span></span>
                                            <span class="cifra text-sm font-bold text-loss" x-text="dinero(p.deuda)"></span>
                                        </a></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                        <template x-if="!finanzas.hayCuentas">
                            <p class="m-0 text-sm text-muted">Agrega tus cuentas para ver aquí lo que gastas y cuánto vale todo lo que tienes.</p>
                        </template>
                    </section>
                @endif
            </div>
        </div>
        </div>
    @endif
</x-vitae-layout>
