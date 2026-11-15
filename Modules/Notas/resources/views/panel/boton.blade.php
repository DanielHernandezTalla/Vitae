{{--
    Botón flotante de notas en las pantallas de GSK (lo incluye x-app-module-layout si el usuario tiene notas.index).
    Las notas se ligan a la PANTALLA (nombre de la ruta), no al registro. El globito cuenta las notas de esta pantalla
    (propias y compartidas, sin archivadas). Trabaja con las rutas notas.panel.* (dominio y sesión de GSK).
    Recibe $ruta (nombre de la ruta actual) y $titulo (título de la página, para la etiqueta si la pantalla no está en
    el catálogo).
--}}
@php
    $config = \Modules\Notas\Services\ConfigCliente::para('notas.panel.', relativas: true, pantalla: ['ruta' => $ruta, 'titulo' => $titulo]);
@endphp

@include('notas::partials.estilos')
@include('notas::partials.script')

<div x-data="notasApp(@js($config))" @keydown.escape.window="cerrarTodo()" @focus.window="alVolver()">

    {{-- Botón --}}
    <button type="button" @click="panel.abierto ? cerrarPanel() : abrirPanel()"
        class="fixed bottom-6 right-6 z-[50] flex h-10 w-10 items-center justify-center rounded-full bg-lime-700 text-white shadow-lg ring-2 ring-white/60 transition hover:bg-lime-800"
        :title="panel.total ? (panel.total === 1 ? '1 nota en esta pantalla' : panel.total + ' notas en esta pantalla') : 'Notas'"
        :aria-expanded="panel.abierto">
        <i class="bi text-base" :class="panel.abierto ? 'bi-x-lg' : 'bi-sticky-fill'"></i>
        <span x-show="panel.total > 0 && !panel.abierto" x-cloak x-text="panel.total > 99 ? '99+' : panel.total"
            class="absolute -right-1 -top-1 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-semibold leading-none ring-2 ring-white"></span>
    </button>

    {{-- Panel --}}
    <section x-show="panel.abierto" x-cloak x-transition.opacity.scale.origin.bottom.right
        class="fixed inset-0 z-[55] flex flex-col overflow-hidden bg-stone-50 shadow-2xl sm:inset-auto sm:bottom-[4.25rem] sm:right-6 sm:h-[min(75vh,42rem)] sm:w-[21rem] sm:rounded-2xl sm:border sm:border-stone-200"
        aria-label="Notas">

        {{-- Encabezado --}}
        <header class="flex shrink-0 items-center gap-2 border-b border-stone-200 bg-white px-4 py-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-lime-100 text-lime-800"><i class="bi bi-sticky-fill"></i></span>
            <div class="min-w-0 flex-1 leading-tight">
                <h2 class="font-semibold text-gray-900">Notas</h2>
                <p class="truncate text-xs text-gray-500" title="{{ $titulo }}">{{ $titulo }}</p>
            </div>
            <a href="{{ route('notas.index') }}" target="_blank" title="Abrir MTISS Notas" class="rounded-lg p-1.5 text-gray-500 hover:bg-stone-100 hover:text-gray-900">
                <i class="bi bi-box-arrow-up-right"></i>
            </a>
            <button type="button" @click="cerrarPanel()" title="Cerrar" class="rounded-lg p-1.5 text-gray-500 hover:bg-stone-100 hover:text-gray-900"><i class="bi bi-x-lg"></i></button>
        </header>

        {{-- Pestañas --}}
        <nav class="flex shrink-0 gap-1 border-b border-stone-200 bg-white px-3">
            <button type="button" @click="cambiarPestana('pantalla')" class="-mb-px flex items-center gap-1.5 border-b-2 px-2 py-2 text-sm"
                :class="panel.pestana === 'pantalla' ? 'border-lime-700 font-medium text-lime-900' : 'border-transparent text-gray-500 hover:text-gray-800'">
                <i class="bi bi-geo-alt"></i>En esta pantalla
                <span x-show="panel.total" x-text="panel.total" class="rounded-full bg-lime-100 px-1.5 text-[11px] font-semibold text-lime-900"></span>
            </button>
            <button type="button" @click="cambiarPestana('todas')" class="-mb-px flex items-center gap-1.5 border-b-2 px-2 py-2 text-sm"
                :class="panel.pestana === 'todas' ? 'border-lime-700 font-medium text-lime-900' : 'border-transparent text-gray-500 hover:text-gray-800'">
                <i class="bi bi-sticky"></i>Todas mis notas
            </button>
        </nav>

        <div class="min-h-0 flex-1 overflow-y-auto p-3 scroll-fino">
            {{-- En esta pantalla: escribir una nota nueva (queda ligada a la pantalla) --}}
            <div x-show="panel.pestana === 'pantalla'" class="mb-3" @click.outside="if (nueva.abierta && !editor.nota) guardarNueva()">
                @include('notas::partials.nueva')
            </div>

            {{-- Todas: buscador --}}
            <label x-show="panel.pestana === 'todas'" class="relative mb-3 block">
                <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="search" x-model="q" @input.debounce.400ms="cargar()" placeholder="Buscar en tus notas"
                    class="w-full rounded-full border border-stone-200 bg-white py-1.5 pl-9 pr-4 text-sm text-gray-800 placeholder:text-gray-500 focus:border-lime-400 focus:ring-2 focus:ring-lime-200">
            </label>

            {{-- Todas: filtrar por carpeta (mías y compartidas conmigo) --}}
            <label x-show="panel.pestana === 'todas'" class="relative mb-3 block">
                <i class="bi bi-folder pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <select @change="abrirCarpeta($event.target.value ? +$event.target.value : null)"
                    class="w-full rounded-full border border-stone-200 bg-white py-1.5 pl-9 pr-8 text-sm text-gray-800 focus:border-lime-400 focus:ring-2 focus:ring-lime-200">
                    <option value="" :selected="!carpetaActual">Todas mis notas</option>
                    <template x-if="carpetas.mias.length">
                        <optgroup label="Mis carpetas">
                            <template x-for="item in visiblesTodo(carpetas.mias)" :key="item.c.id">
                                <option :value="item.c.id" :selected="carpetaActual === item.c.id" x-text="'   '.repeat(item.nivel) + item.c.nombre"></option>
                            </template>
                        </optgroup>
                    </template>
                    <template x-if="carpetas.compartidas.length">
                        <optgroup label="Compartidas conmigo">
                            <template x-for="item in visiblesTodo(carpetas.compartidas)" :key="item.c.id">
                                <option :value="item.c.id" :selected="carpetaActual === item.c.id" x-text="'   '.repeat(item.nivel) + item.c.nombre + (item.c.dueno ? ' (' + item.c.dueno + ')' : '')"></option>
                            </template>
                        </optgroup>
                    </template>
                </select>
            </label>

            {{-- Cargando / vacío --}}
            <div x-show="cargando && !notas.length" class="py-12 text-center text-gray-400"><i class="bi bi-arrow-repeat animate-spin text-2xl"></i></div>
            <div x-show="!cargando && !notas.length" x-cloak class="px-4 py-10 text-center text-gray-500">
                <i class="bi text-4xl text-stone-300" :class="q ? 'bi-search' : (panel.pestana === 'pantalla' ? 'bi-geo-alt' : 'bi-sticky')"></i>
                <p class="mt-2 text-sm" x-show="q" x-text="'No hay notas que coincidan con «' + q + '».'"></p>
                <template x-if="!q && panel.pestana === 'pantalla'">
                    <p class="mt-2 text-sm">
                        Esta pantalla no tiene notas. Escribe una arriba o
                        <button type="button" @click="cambiarPestana('todas')" class="font-medium text-lime-800 hover:underline">liga una de tus notas</button>.
                    </p>
                </template>
                <p class="mt-2 text-sm" x-show="!q && panel.pestana === 'todas'">Todavía no tienes notas.</p>
            </div>

            {{-- Notas --}}
            <div class="grid grid-cols-1 gap-2">
                <template x-for="(n, i) in notas" :key="n.id">
                    @include('notas::partials.tarjeta')
                </template>
            </div>
        </div>
    </section>

    @include('notas::partials.carpetas-dialogos')
    @include('notas::partials.editor')
    @include('notas::partials.compartir')
    @include('notas::partials.confirmacion')
    @include('notas::partials.avisos')
</div>
