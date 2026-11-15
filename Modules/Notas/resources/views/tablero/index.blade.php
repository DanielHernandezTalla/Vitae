@extends('notas::layouts.notas')

@section('title', 'MTISS Notas')

@php
    $app = config('apps.notas');
    $config = \Modules\Notas\Services\ConfigCliente::para('notas.');
@endphp

@push('styles')
    @include('notas::partials.estilos')
@endpush

@section('content')
    <div x-data="notasApp(@js($config))"
        class="flex h-full flex-col" @keydown.escape.window="cerrarTodo()" @focus.window="alVolver()">

        {{-- Barra superior --}}
        <header class="flex h-14 shrink-0 items-center gap-3 border-b border-stone-200 bg-white px-3 sm:px-4">
            <button type="button" @click="barraMovil = true" class="rounded-lg p-1.5 text-gray-600 hover:bg-stone-100 md:hidden" title="Carpetas">
                <i class="bi bi-list text-xl"></i>
            </button>
            <a href="{{ route('notas.index') }}" class="flex shrink-0 items-center gap-2.5">
                <img src="{{ asset('images/apps/notas/icon.svg') }}?v={{ $app['version'] }}" alt="" width="32" height="32" class="h-8 w-8">
                <span class="hidden font-semibold text-gray-900 sm:inline">{{ $app['nombre'] }}</span>
            </a>

            <form class="mx-auto w-full max-w-xl" @submit.prevent="cargar()">
                <label class="relative block">
                    <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="search" x-model="q" @input.debounce.400ms="cargar()" placeholder="Buscar en tus notas"
                        class="w-full rounded-full border-0 bg-stone-100 py-2 pl-9 pr-4 text-sm text-gray-800 placeholder:text-gray-500 focus:bg-white focus:ring-2 focus:ring-lime-300">
                </label>
            </form>

            <div class="flex shrink-0 items-center gap-1">
                <span class="hidden max-w-[12rem] truncate text-sm text-gray-600 lg:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('notas.logout') }}">
                    @csrf
                    <button type="submit" title="Cerrar sesión" class="rounded-lg px-2.5 py-1.5 text-gray-500 hover:bg-stone-100 hover:text-gray-900">
                        <i class="bi bi-box-arrow-right text-lg"></i>
                    </button>
                </form>
            </div>
        </header>

        <div class="flex min-h-0 flex-1">
        @include('notas::partials.carpetas-barra')

        <main class="min-h-0 flex-1 overflow-y-auto scroll-fino">
            <div class="mx-auto max-w-7xl px-3 pb-16 pt-5 sm:px-6">

                {{-- Saludo de la mascota según la hora (solo en "Todas las notas") --}}
                @php
                    $hora = now()->hour;
                    $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
                    $primerNombre = \Illuminate\Support\Str::of(auth()->user()->name)->trim()->before(' ')->title();
                @endphp
                <div x-show="vista === 'activas' && !carpetaActual && !q" class="mb-5 flex items-center gap-3">
                    <x-mascota pose="libreta" class="h-14 w-14" />
                    <div class="min-w-0">
                        <p class="text-lg font-semibold text-gray-900">{{ $saludo }}, {{ $primerNombre }}</p>
                        <p class="text-sm text-gray-500" x-text="(() => { const f = notas.filter((n) => n.fijada).length;
                            return f === 1 ? 'Tienes 1 nota fijada.' : f ? 'Tienes ' + f + ' notas fijadas.' : '¿Qué vamos a apuntar hoy?'; })()"></p>
                    </div>
                </div>

                {{-- Dónde estoy: Todas las notas / Archivadas / ruta de la carpeta, con sus acciones --}}
                <div class="mb-5 flex flex-wrap items-center gap-x-3 gap-y-2">
                    <h1 class="flex min-w-0 flex-wrap items-center gap-1 text-lg font-semibold text-gray-900">
                        <template x-if="vista === 'archivadas'"><span class="flex items-center gap-2"><i class="bi bi-archive text-gray-500"></i>Archivadas</span></template>
                        <template x-if="vista === 'activas' && !carpetaActual"><span class="flex items-center gap-2"><i class="bi bi-journal-text text-gray-500"></i>Todas las notas</span></template>
                        <template x-if="vista === 'activas' && carpetaActual">
                            <span class="flex min-w-0 flex-wrap items-center gap-1">
                                <button type="button" @click="cambiarVista('activas')" class="text-base font-normal text-gray-500 hover:text-gray-900 hover:underline">Todas las notas</button>
                                <template x-for="(c, k) in camino(carpetaActual)" :key="c.id">
                                    <span class="flex min-w-0 items-center gap-1">
                                        <i class="bi bi-chevron-right text-xs text-gray-400"></i>
                                        <button type="button" @click="abrirCarpeta(c.id)" class="flex min-w-0 items-center gap-1.5 truncate"
                                            :class="k === camino(carpetaActual).length - 1 ? '' : 'text-base font-normal text-gray-500 hover:text-gray-900 hover:underline'">
                                            <i x-show="k === camino(carpetaActual).length - 1" class="bi bi-folder2-open" :style="{ color: colorCarpeta(c) }"></i>
                                            <span class="truncate" x-text="c.nombre"></span>
                                        </button>
                                    </span>
                                </template>
                            </span>
                        </template>
                    </h1>

                    {{-- Carpeta de alguien más --}}
                    <span x-show="carpetaAjena()" x-cloak class="inline-flex items-center gap-1 rounded-full bg-stone-200/70 px-2.5 py-0.5 text-xs text-gray-600">
                        <i class="bi bi-people"></i>
                        <span x-text="'De ' + (camino(carpetaActual)[0]?.dueno || 'otro usuario') + ' · ' + (carpetaAbierta()?.nivel === 'editar' ? 'Puede editar' : 'Solo ver')"></span>
                    </span>

                    {{-- Acciones de la carpeta abierta --}}
                    <div x-show="vista === 'activas' && carpetaAbierta()" x-cloak class="ml-auto flex items-center gap-1">
                        <button type="button" x-show="carpetaAbierta()?.nivel !== 'ver'" @click="nuevaCarpeta(carpetaActual)"
                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm text-gray-600 hover:bg-stone-200/60 hover:text-gray-900"><i class="bi bi-folder-plus"></i><span class="hidden sm:inline">Subcarpeta</span></button>
                        <button type="button" x-show="carpetaAbierta()?.nivel !== 'ver'" @click="editarCarpeta(carpetaAbierta())" title="Renombrar y color"
                            class="rounded-lg px-2.5 py-1.5 text-sm text-gray-600 hover:bg-stone-200/60 hover:text-gray-900"><i class="bi bi-pencil"></i></button>
                        <button type="button" @click="abrirCompartirCarpeta(carpetaAbierta())"
                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm text-gray-600 hover:bg-stone-200/60 hover:text-gray-900">
                            <i class="bi" :class="carpetaAbierta()?.nivel === 'dueno' ? 'bi-person-plus' : 'bi-people'"></i>
                            <span class="hidden sm:inline" x-text="carpetaAbierta()?.nivel === 'dueno' ? 'Compartir' : 'Compartida con'"></span>
                        </button>
                        <button type="button" x-show="carpetaAbierta()?.nivel === 'dueno'" @click="borrarCarpeta(carpetaAbierta())" title="Borrar carpeta"
                            class="rounded-lg px-2.5 py-1.5 text-sm text-gray-600 hover:bg-red-50 hover:text-red-700"><i class="bi bi-trash"></i></button>
                    </div>
                </div>

                {{-- Subcarpetas de la carpeta abierta (también se les puede soltar una nota) --}}
                <div x-show="vista === 'activas' && carpetaActual && hijas(carpetaActual).length" x-cloak class="mb-6 grid grid-cols-[repeat(auto-fill,minmax(11rem,1fr))] gap-3">
                    <template x-for="h in hijas(carpetaActual)" :key="h.id">
                        <button type="button" @click="abrirCarpeta(h.id)"
                            @dragover.prevent="if (arrastrada) destinoDrop = h.id" @dragleave="if (destinoDrop === h.id) destinoDrop = null" @drop.prevent="soltarEnCarpeta(h.id)"
                            class="flex items-center gap-3 rounded-xl border bg-white px-3 py-2.5 text-left transition hover:shadow-md"
                            :class="destinoDrop === h.id ? 'border-lime-400 ring-2 ring-lime-400' : 'border-stone-200'">
                            <i class="bi bi-folder-fill text-2xl" :style="{ color: colorCarpeta(h) }"></i>
                            <span class="min-w-0 leading-tight">
                                <span class="block truncate text-sm font-medium text-gray-900" x-text="h.nombre"></span>
                                <span class="text-xs text-gray-500" x-text="totalArbol(h) === 1 ? '1 nota' : totalArbol(h) + ' notas'"></span>
                            </span>
                        </button>
                    </template>
                </div>

                {{-- Nueva nota (en una carpeta, queda dentro de ella) --}}
                <div x-show="vista === 'activas' && puedeEscribirAqui()" class="mx-auto mb-8 max-w-xl" @click.outside="if (nueva.abierta) guardarNueva()">
                    @include('notas::partials.nueva')
                </div>

                {{-- Cargando / vacío --}}
                {{-- Skeleton: tarjetas fantasma con la misma cuadrícula y alturas variadas mientras llegan las notas --}}
                <div x-show="cargando && !notas.length" class="grid grid-cols-[repeat(auto-fill,minmax(14rem,1fr))] items-start gap-4" aria-busy="true" aria-label="Cargando notas">
                    @foreach ([[60, 90, 75], [45, 80], [70, 95, 85, 55], [50, 70], [65, 85, 40], [55, 90, 70, 80], [40, 75], [60, 85, 65]] as $i => $renglones)
                        <div class="nota-esqueleto rounded-xl border border-stone-200 bg-white/70 px-4 pb-4 pt-3" style="--i: {{ $i }}">
                            <div class="nota-esqueleto-barra mb-3 h-4 w-2/5 rounded"></div>
                            @foreach ($renglones as $ancho)
                                <div class="nota-esqueleto-barra mt-2 h-3 rounded" style="width: {{ $ancho }}%"></div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                <div x-show="!cargando && !notas.length" x-cloak class="py-20 text-center text-gray-500">
                    {{-- Buscar sin resultados: normal; archivadas vacías: duerme; sin notas: con su libreta --}}
                    <div x-show="q"><x-mascota class="mx-auto h-24 w-24" /></div>
                    <div x-show="!q && vista === 'archivadas'"><x-mascota pose="duerme" class="mx-auto h-24 w-24" /></div>
                    <div x-show="!q && vista !== 'archivadas'"><x-mascota pose="libreta" class="mx-auto h-24 w-24" /></div>
                    <p x-show="!q && vista !== 'archivadas' && !carpetaActual" class="mt-3 text-base font-semibold text-gray-800">Tu primera nota te espera</p>
                    <p class="mt-3 text-sm" x-text="q ? 'No hay notas que coincidan con «' + q + '».'
                        : vista === 'archivadas' ? 'No tienes notas archivadas.'
                        : carpetaActual ? (puedeEscribirAqui() ? 'Esta carpeta no tiene notas. Escribe una arriba o arrastra una aquí desde «Todas las notas».' : 'Esta carpeta no tiene notas.')
                        : 'Aquí aparecerán tus notas. Escribe la primera arriba.'"></p>
                </div>

                {{-- Notas: fijadas y otras --}}
                <template x-for="grupo in grupos()" :key="grupo.id">
                    <section class="mb-8">
                        <h2 x-show="grupo.titulo" class="mb-2 px-1 text-[11px] font-semibold uppercase tracking-wider text-gray-500" x-text="grupo.titulo"></h2>
                        <div class="grid grid-cols-[repeat(auto-fill,minmax(14rem,1fr))] items-start gap-4">
                            <template x-for="(n, i) in grupo.notas" :key="n.id">
                                @include('notas::partials.tarjeta')
                            </template>
                        </div>
                    </section>
                </template>
            </div>
        </main>
        </div>

        @include('notas::partials.carpetas-dialogos')
        @include('notas::partials.editor')
        @include('notas::partials.compartir')
        @include('notas::partials.confirmacion')
        @include('notas::partials.avisos')
    </div>
@endsection

@push('scripts')
    @include('notas::partials.script')
@endpush
