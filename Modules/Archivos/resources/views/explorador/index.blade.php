@extends('archivos::layouts.archivos')

@section('title', 'MTISS Archivos')

@php
    $app = config('apps.archivos');
    $uuid0 = '00000000-0000-0000-0000-000000000000';
    $rutas = [
        'carpeta' => route('archivos.datos.carpeta'),
        'compartidos' => route('archivos.datos.compartidos'),
        'papelera' => route('archivos.datos.papelera'),
        'restaurar' => route('archivos.restaurar'),
        'vaciarPapelera' => route('archivos.papelera.vaciar'),
        'origenes' => route('archivos.datos.origenes'),
        'origen' => route('archivos.datos.origen', ['tipo' => '__TIPO__']),
        'buscar' => route('archivos.datos.buscar'),
        'subir' => route('archivos.subir'),
        'carpetas' => route('archivos.carpetas.store'),
        'renombrar' => route('archivos.renombrar'),
        'mover' => route('archivos.mover'),
        'borrar' => route('archivos.borrar'),
        'compartidoCon' => route('archivos.compartir.index', ['tipo' => '__TIPO__', 'uuid' => $uuid0]),
        'compartir' => route('archivos.compartir.store'),
        'dejarDeCompartir' => route('archivos.compartir.destroy', ['permiso' => 0]),
        'candidatos' => route('archivos.candidatos'),
        'uso' => route('archivos.datos.uso'),
        'versiones' => route('archivos.versiones.index', ['uuid' => $uuid0]),
        'adminCuotas' => route('archivos.admin.cuotas'),
        'adminCuotasStore' => route('archivos.admin.cuotas.store'),
        'adminCuotasDestroy' => route('archivos.admin.cuotas.destroy', ['cuota' => 0]),
        'adminActividad' => route('archivos.admin.actividad'),
    ];
@endphp

@section('content')
    <div x-data="explorador(@js(['rutas' => $rutas, 'uuid0' => $uuid0, 'yo' => auth()->id(), 'maxMb' => config('archivos.max_mb'), 'admin' => auth()->user()->can('archivos.admin')]))"
        class="flex h-full flex-col" @keydown.escape.window="cerrarTodo()">

        {{-- Barra superior --}}
        <header class="flex h-14 shrink-0 items-center gap-3 border-b border-stone-200 bg-white px-3 sm:px-4">
            <a href="#mios" class="flex shrink-0 items-center gap-2.5">
                <img src="{{ asset('images/apps/archivos/icon.svg') }}?v={{ $app['version'] }}" alt="" width="32" height="32" class="h-8 w-8">
                <span class="hidden font-semibold text-gray-900 sm:inline">{{ $app['nombre'] }}</span>
            </a>

            <form class="mx-auto w-full max-w-xl" @submit.prevent="buscarTexto()">
                <label class="relative block">
                    <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="search" x-model="q" placeholder="Buscar archivos y carpetas"
                        class="w-full rounded-full border-0 bg-stone-100 py-2 pl-9 pr-4 text-sm text-gray-800 placeholder:text-gray-500 focus:bg-white focus:ring-2 focus:ring-stone-300">
                </label>
            </form>

            <div class="flex shrink-0 items-center gap-1">
                <span class="hidden max-w-[12rem] truncate text-sm text-gray-600 lg:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('archivos.logout') }}">
                    @csrf
                    <button type="submit" title="Cerrar sesión" class="rounded-lg px-2.5 py-1.5 text-gray-500 hover:bg-stone-100 hover:text-gray-900">
                        <i class="bi bi-box-arrow-right text-lg"></i>
                    </button>
                </form>
            </div>
        </header>

        <div class="flex min-h-0 flex-1">
            {{-- Secciones --}}
            <nav class="hidden w-60 shrink-0 flex-col gap-0.5 overflow-y-auto border-r border-stone-200 bg-white p-3 scroll-fino md:flex">
                <template x-for="s in secciones" :key="s.id">
                    <a :href="'#' + s.id" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm"
                        :class="seccion === s.id ? 'bg-stone-200/70 font-medium text-gray-900' : 'text-gray-600 hover:bg-stone-100 hover:text-gray-900'">
                        <i class="bi" :class="s.icono"></i><span x-text="s.nombre"></span>
                    </a>
                </template>

                <p class="mb-1 mt-5 px-3 text-[11px] font-semibold uppercase tracking-wider text-gray-400">Por origen</p>
                <template x-for="o in origenes" :key="o.tipo">
                    <a :href="'#origen/' + o.tipo" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm"
                        :class="seccion === 'origen' && origen?.tipo === o.tipo ? 'bg-stone-200/70 font-medium text-gray-900' : 'text-gray-600 hover:bg-stone-100 hover:text-gray-900'">
                        <i class="bi" :class="iconoOrigen(o.tipo)"></i><span x-text="o.nombre"></span>
                    </a>
                </template>
                <p x-show="!origenes.length" class="px-3 text-xs text-gray-400">Sin módulos con archivos.</p>

                <a href="#papelera" class="mt-5 flex items-center gap-3 rounded-lg px-3 py-2 text-sm"
                    :class="seccion === 'papelera' ? 'bg-stone-200/70 font-medium text-gray-900' : 'text-gray-600 hover:bg-stone-100 hover:text-gray-900'">
                    <i class="bi bi-trash3"></i>Papelera
                </a>

                <template x-if="esAdmin">
                    <a href="#admin/cuotas" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm"
                        :class="seccion === 'admin' ? 'bg-stone-200/70 font-medium text-gray-900' : 'text-gray-600 hover:bg-stone-100 hover:text-gray-900'">
                        <i class="bi bi-sliders"></i>Administración
                    </a>
                </template>

                {{-- Espacio usado (cuota personal) --}}
                {{-- Alcancía: se llena de rosa (rojo al pasar el aviso) según el espacio usado; cae una moneda mientras se sube algo --}}
                <div x-show="uso" x-cloak class="mt-auto flex items-center gap-3 border-t border-stone-100 px-3 pt-4 text-xs text-gray-600"
                    :title="uso && uso.limite !== null ? Math.round(uso.porcentaje) + '% usado' : ''">
                    <svg viewBox="0 0 72 56" class="h-12 w-16 shrink-0" aria-hidden="true">
                        <defs><clipPath id="alcancia-cuerpo"><ellipse cx="32" cy="30" rx="24" ry="17"/></clipPath></defs>
                        <rect x="16" y="42" width="7" height="10" rx="2.5" fill="#D6D3D1"/>
                        <rect x="40" y="42" width="7" height="10" rx="2.5" fill="#D6D3D1"/>
                        <ellipse cx="32" cy="30" rx="24" ry="17" fill="#F5F5F4"/>
                        <g clip-path="url(#alcancia-cuerpo)">
                            <rect x="0" width="72" :y="47 - 34 * nivelAlcancia" :height="34 * nivelAlcancia" class="transition-all duration-700"
                                :fill="uso && uso.limite !== null && uso.porcentaje >= uso.aviso ? '#F87171' : '#F9A8C4'"/>
                        </g>
                        <ellipse cx="32" cy="30" rx="24" ry="17" fill="none" stroke="#A8A29E" stroke-width="1.6"/>
                        <path d="M17 16 l2 -10 l9 7z" fill="#F48BB0" stroke="#A8A29E" stroke-width="1.4" stroke-linejoin="round"/>
                        <ellipse cx="58" cy="31" rx="5" ry="6.5" fill="#F48BB0" stroke="#A8A29E" stroke-width="1.4"/>
                        <circle cx="57" cy="29" r="1" fill="#9D174D"/><circle cx="57" cy="33" r="1" fill="#9D174D"/>
                        <circle cx="46" cy="24" r="1.8" fill="#3B2A33"/>
                        <rect x="25" y="12" width="13" height="3" rx="1.5" fill="#57534E"/>
                        <path d="M8 29 q-6 1 -4 7" fill="none" stroke="#A8A29E" stroke-width="1.6" stroke-linecap="round"/>
                        <g x-show="subiendo" class="alcancia-moneda"><circle cx="31.5" cy="6" r="4.5" fill="#FAC775" stroke="#BA7517" stroke-width="1.2"/></g>
                    </svg>
                    <div class="min-w-0">
                        <p class="font-medium text-gray-800">Tu alcancía</p>
                        <template x-if="uso && uso.limite !== null">
                            <div>
                                <p x-text="tamano(uso.uso) + ' de ' + tamano(uso.limite)"></p>
                                <p x-show="uso.porcentaje >= uso.aviso" class="mt-0.5 text-red-600">Ya casi se llena.</p>
                                <p x-show="uso.porcentaje < uso.aviso" class="text-gray-400" x-text="'Le caben ' + tamano(Math.max(0, uso.limite - uso.uso)) + ' más'"></p>
                            </div>
                        </template>
                        <p x-show="uso && uso.limite === null" x-text="tamano(uso?.uso || 0) + ' (sin límite)'"></p>
                    </div>
                </div>
            </nav>

            <main class="relative flex min-w-0 flex-1 flex-col"
                @dragover.prevent="if (puedeSubir) arrastrando = true" @dragleave.self="arrastrando = false" @drop.prevent="soltar($event)">

                {{-- Secciones en celular --}}
                <div class="flex gap-2 overflow-x-auto border-b border-stone-200 bg-white px-3 py-2 scroll-fino md:hidden">
                    <template x-for="s in [...secciones, ...origenes.map(o => ({ id: 'origen/' + o.tipo, nombre: o.nombre, icono: iconoOrigen(o.tipo), tipo: o.tipo })), { id: 'papelera', nombre: 'Papelera', icono: 'bi-trash3' }, ...(esAdmin ? [{ id: 'admin', nombre: 'Administración', icono: 'bi-sliders' }] : [])]" :key="s.id">
                        <a :href="'#' + s.id" class="flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1 text-xs"
                            :class="(s.tipo ? seccion === 'origen' && origen?.tipo === s.tipo : seccion === s.id) ? 'border-stone-700 bg-stone-700 text-white' : 'border-stone-200 text-gray-600'">
                            <i class="bi" :class="s.icono"></i><span x-text="s.nombre"></span>
                        </a>
                    </template>
                </div>

                @include('archivos::explorador.partials.admin')

                {{-- Barra de la carpeta: migas y acciones --}}
                <div x-show="seccion !== 'admin'" class="flex flex-wrap items-center gap-2 px-4 pb-2 pt-4 sm:px-6">
                    <nav class="flex min-w-0 flex-1 items-center gap-1 text-lg" aria-label="Ubicación">
                        <template x-for="(m, i) in migas" :key="i">
                            <span class="flex min-w-0 items-center gap-1">
                                <i x-show="i > 0" class="bi bi-chevron-right shrink-0 text-xs text-gray-400"></i>
                                <a :href="m.hash" class="truncate rounded-md px-1.5 py-0.5"
                                    :class="i === migas.length - 1 ? 'font-semibold text-gray-900' : 'text-gray-500 hover:bg-stone-200/60 hover:text-gray-800'" x-text="m.nombre"></a>
                            </span>
                        </template>
                    </nav>

                    <div class="flex items-center gap-2">
                        <template x-if="seccion === 'papelera' && !cargando && !vacio">
                            <button type="button" @click="dialogo = 'vaciar'" class="flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-sm text-red-600 hover:bg-red-50">
                                <i class="bi bi-trash3"></i><span>Vaciar papelera</span>
                            </button>
                        </template>

                        <template x-if="seccion === 'origen' && (grupo || !origen?.agrupado)">
                            <div class="flex rounded-lg bg-stone-200/60 p-0.5 text-xs">
                                <template x-for="f in [['todos', 'Todos'], ['mios', 'Míos'], ['otros', 'De otros']]" :key="f[0]">
                                    <button type="button" @click="de = f[0]; cargar()" class="rounded-md px-2.5 py-1"
                                        :class="de === f[0] ? 'bg-white font-medium text-gray-900 shadow-sm' : 'text-gray-600'" x-text="f[1]"></button>
                                </template>
                            </div>
                        </template>

                        <template x-if="puedeSubir">
                            <div class="flex gap-2">
                                <button type="button" @click="abrirNombre('carpeta')" class="flex items-center gap-1.5 rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm text-gray-700 hover:bg-stone-50">
                                    <i class="bi bi-folder-plus"></i><span class="hidden sm:inline">Nueva carpeta</span>
                                </button>
                                <button type="button" @click="document.getElementById('archivos-subir').click()" class="flex items-center gap-1.5 rounded-lg bg-stone-800 px-3 py-1.5 text-sm font-medium text-white hover:bg-stone-700">
                                    <i class="bi bi-upload"></i><span class="hidden sm:inline">Subir</span>
                                </button>
                            </div>
                        </template>
                        <input type="file" multiple class="hidden" id="archivos-subir" @change="subir([...$event.target.files]); $event.target.value = ''">

                        <div class="flex rounded-lg bg-stone-200/60 p-0.5">
                            <button type="button" @click="cambiarVista('lista')" title="Lista" class="rounded-md px-2 py-1" :class="vista === 'lista' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500'"><i class="bi bi-list-ul"></i></button>
                            <button type="button" @click="cambiarVista('cuadricula')" title="Cuadrícula" class="rounded-md px-2 py-1" :class="vista === 'cuadricula' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500'"><i class="bi bi-grid"></i></button>
                        </div>
                    </div>
                </div>

                <p x-show="seccion === 'papelera'" x-cloak class="mx-4 mb-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 sm:mx-6">
                    <i class="bi bi-info-circle mr-1"></i>Lo que está aquí se borra para siempre a los <span x-text="diasPapelera"></span> días. Restaurarlo lo regresa a su carpeta.
                </p>

                {{-- Acciones de la selección: flotante, para que la lista no se mueva al seleccionar --}}
                <div x-show="seleccion.length" x-cloak class="absolute bottom-5 left-1/2 z-20 flex w-[calc(100%-2rem)] max-w-md -translate-x-1/2 items-center gap-2 rounded-xl bg-stone-800 px-3 py-2 text-sm text-white shadow-2xl">
                    <button type="button" @click="seleccion = []" title="Quitar selección" class="rounded px-1.5 hover:bg-white/10"><i class="bi bi-x-lg"></i></button>
                    <span x-text="seleccion.length === 1 ? '1 seleccionado' : seleccion.length + ' seleccionados'"></span>
                    <div class="ml-auto flex gap-1">
                        <button type="button" x-show="seleccionEditable" @click="abrirMover(seleccionados())" class="rounded-lg px-2.5 py-1 hover:bg-white/10"><i class="bi bi-folder-symlink mr-1"></i>Mover</button>
                        <button type="button" x-show="seleccionEditable" @click="confirmarBorrar(seleccionados())" class="rounded-lg px-2.5 py-1 hover:bg-white/10"><i class="bi bi-trash3 mr-1"></i>Borrar</button>
                        <button type="button" x-show="seccion === 'papelera'" @click="restaurar(seleccionados())" class="rounded-lg px-2.5 py-1 hover:bg-white/10"><i class="bi bi-arrow-counterclockwise mr-1"></i>Restaurar</button>
                    </div>
                </div>

                {{-- Contenido --}}
                <div x-show="seccion !== 'admin'" class="min-h-0 flex-1 overflow-y-auto px-4 pb-24 sm:px-6 scroll-fino">
                    <template x-if="cargando">
                        <div class="space-y-2 pt-2">
                            <template x-for="i in 6"><div class="h-11 animate-pulse rounded-lg bg-stone-200/60"></div></template>
                        </div>
                    </template>

                    <template x-if="!cargando && vacio">
                        <div class="flex flex-col items-center justify-center py-20 text-center">
                            {{-- Papelera: duerme; compartidos: saluda; buscar u origen: normal; carpeta o "Mis archivos": asomado en la caja --}}
                            <div x-show="seccion === 'papelera'"><x-mascota pose="duerme" class="h-28 w-28" /></div>
                            <div x-show="seccion === 'compartidos'"><x-mascota pose="saluda" class="h-28 w-28" /></div>
                            <div x-show="seccion === 'buscar' || seccion === 'origen'"><x-mascota class="h-28 w-28" /></div>
                            <div x-show="!['papelera', 'compartidos', 'buscar', 'origen'].includes(seccion)"><x-mascota pose="caja" class="h-28 w-28" /></div>
                            <p class="mt-3 font-medium text-gray-700" x-text="mensajeVacio"></p>
                            <p x-show="puedeSubir" class="mt-1 text-sm text-gray-500">Arrastra archivos aquí o usa <b>Subir</b>.</p>
                        </div>
                    </template>

                    {{-- Grupos (p. ej. conversaciones del chat) --}}
                    <div x-show="!cargando && lista.grupos.length" class="grid grid-cols-1 gap-2 pt-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        <template x-for="g in lista.grupos" :key="g.id">
                            <a :href="'#origen/' + origen.tipo + '/' + encodeURIComponent(g.id)" class="flex items-center gap-3 rounded-xl border border-stone-200 bg-white px-4 py-3 hover:border-stone-300 hover:shadow-sm">
                                <i class="bi bi-chat-square-text-fill text-xl text-emerald-600"></i>
                                <span class="truncate text-sm font-medium text-gray-800" x-text="g.nombre"></span>
                            </a>
                        </template>
                    </div>

                    {{-- Lista --}}
                    <template x-if="!cargando && !vacio && vista === 'lista' && !lista.grupos.length">
                        <table class="w-full table-fixed text-sm">
                            <thead class="sticky top-0 z-10 bg-stone-100 text-left text-xs text-gray-500">
                                <tr class="border-b border-stone-200">
                                    <th class="w-9 py-2"><input type="checkbox" class="rounded border-gray-300 text-stone-700 focus:ring-stone-300" :checked="todosSeleccionados" @change="seleccionarTodos($event.target.checked)"></th>
                                    <th class="py-2"><button type="button" @click="ordenarPor('nombre')" class="hover:text-gray-800">Nombre <i class="bi" :class="iconoOrden('nombre')"></i></button></th>
                                    <th class="hidden w-44 py-2 lg:table-cell">Dueño</th>
                                    <th class="hidden w-40 py-2 sm:table-cell"><button type="button" @click="ordenarPor('modificado')" class="hover:text-gray-800"><span x-text="seccion === 'papelera' ? 'Se borra para siempre' : 'Modificado'"></span> <i class="bi" :class="iconoOrden('modificado')"></i></button></th>
                                    <th class="hidden w-24 py-2 text-right md:table-cell"><button type="button" @click="ordenarPor('tamano')" class="hover:text-gray-800">Tamaño <i class="bi" :class="iconoOrden('tamano')"></i></button></th>
                                    <th class="w-10"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="it in ordenados" :key="clave(it)">
                                    <tr class="group cursor-default border-b border-stone-200/70" :class="seleccionado(it) ? 'bg-stone-200/60' : 'hover:bg-white'" @dblclick="abrir(it)">
                                        <td class="py-1.5"><input type="checkbox" class="rounded border-gray-300 text-stone-700 focus:ring-stone-300" :checked="seleccionado(it)" @change="alternar(it)"></td>
                                        <td class="py-1.5">
                                            <button type="button" @click="abrir(it)" class="flex w-full min-w-0 items-center gap-3 text-left">
                                                <span class="flex h-8 w-8 shrink-0 items-center justify-center">
                                                    <template x-if="it.imagen"><img :src="it.url_ver + '?miniatura=1'" alt="" loading="lazy" class="h-8 w-8 rounded object-cover"></template>
                                                    <template x-if="!it.imagen"><i class="bi text-xl" :class="icono(it)"></i></template>
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="block truncate font-medium text-gray-800 group-hover:underline" x-text="it.nombre"></span>
                                                    <span class="block truncate text-xs text-gray-500 sm:hidden" x-text="detalle(it)"></span>
                                                </span>
                                                <i x-show="it.modulo" class="bi bi-lock text-xs text-gray-400" title="Es de un módulo: solo lectura"></i>
                                            </button>
                                        </td>
                                        <td class="hidden truncate py-1.5 text-gray-600 lg:table-cell" x-text="it.dueno.id === yo ? 'Yo' : it.dueno.nombre"></td>
                                        <td class="hidden py-1.5 text-gray-600 sm:table-cell" x-text="it.se_borra ? fechaCorta(it.se_borra) : fecha(it.modificado)"></td>
                                        <td class="hidden py-1.5 text-right text-gray-600 md:table-cell" x-text="it.tipo === 'archivo' ? tamano(it.tamano) : '—'"></td>
                                        <td class="py-1.5 text-right">
                                            <button type="button" @click.stop="abrirMenu(it, $event)" class="rounded-md px-2 py-1 text-gray-500 hover:bg-stone-200 hover:text-gray-900" title="Más acciones"><i class="bi bi-three-dots-vertical"></i></button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </template>

                    {{-- Cuadrícula --}}
                    <template x-if="!cargando && !vacio && vista === 'cuadricula' && !lista.grupos.length">
                        <div class="grid grid-cols-2 gap-3 pt-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                            <template x-for="it in ordenados" :key="clave(it)">
                                <div class="group relative overflow-hidden rounded-xl border bg-white" :class="seleccionado(it) ? 'border-stone-600 ring-2 ring-stone-300' : 'border-stone-200 hover:shadow-sm'" @dblclick="abrir(it)">
                                    <button type="button" @click="abrir(it)" class="flex aspect-[4/3] w-full items-center justify-center bg-stone-50">
                                        <template x-if="it.imagen"><img :src="it.url_ver + '?miniatura=1'" alt="" loading="lazy" class="h-full w-full object-cover"></template>
                                        <template x-if="!it.imagen"><i class="bi text-5xl" :class="icono(it)"></i></template>
                                    </button>
                                    <input type="checkbox" class="absolute left-2 top-2 rounded border-gray-300 text-stone-700 opacity-0 focus:ring-stone-300 group-hover:opacity-100" :class="seleccionado(it) && '!opacity-100'" :checked="seleccionado(it)" @change="alternar(it)">
                                    <div class="flex items-center gap-1 px-3 py-2">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-medium text-gray-800" x-text="it.nombre"></p>
                                            <p class="truncate text-xs text-gray-500" x-text="detalle(it)"></p>
                                        </div>
                                        <button type="button" @click.stop="abrirMenu(it, $event)" class="rounded-md px-1.5 py-1 text-gray-500 hover:bg-stone-100"><i class="bi bi-three-dots-vertical"></i></button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- Soltar archivos --}}
                <div x-show="arrastrando" x-cloak class="pointer-events-none absolute inset-3 z-20 flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-pink-300 bg-pink-50/95">
                    <x-mascota pose="come" class="h-24 w-24" />
                    <p class="text-lg font-semibold text-pink-900">Suéltalo aquí</p>
                    <p class="text-sm text-pink-700">Se sube a la carpeta que tienes abierta.</p>
                </div>
            </main>
        </div>

        {{-- Menú de acciones de un elemento --}}
        <div x-show="menu.item" x-cloak @click.outside="menu.item = null" class="fixed z-40 w-52 overflow-hidden rounded-xl border border-stone-200 bg-white py-1 text-sm shadow-xl"
            :style="`top: ${menu.y}px; left: ${menu.x}px`">
            <template x-if="menu.item">
                <div>
                    <button type="button" x-show="!menu.item.se_borra" @click="abrir(menu.item); menu.item = null" class="flex w-full items-center gap-3 px-4 py-2 text-left hover:bg-stone-100"><i class="bi" :class="menu.item.tipo === 'carpeta' ? 'bi-folder2-open' : 'bi-eye'"></i>Abrir</button>
                    <a x-show="menu.item.tipo === 'archivo' && !menu.item.se_borra" :href="menu.item.url_descargar" @click="menu.item = null" class="flex items-center gap-3 px-4 py-2 hover:bg-stone-100"><i class="bi bi-download"></i>Descargar</a>
                    <template x-if="menu.item.editable">
                        <div class="border-t border-stone-100">
                            <button type="button" @click="abrirNombre('renombrar', menu.item); menu.item = null" class="flex w-full items-center gap-3 px-4 py-2 text-left hover:bg-stone-100"><i class="bi bi-pencil"></i>Renombrar</button>
                            <button type="button" @click="abrirMover([menu.item]); menu.item = null" class="flex w-full items-center gap-3 px-4 py-2 text-left hover:bg-stone-100"><i class="bi bi-folder-symlink"></i>Mover</button>
                        </div>
                    </template>
                    <template x-if="menu.item.tipo === 'archivo' && !menu.item.se_borra">
                        <div class="border-t border-stone-100">
                            <button type="button" @click="abrirVersiones(menu.item); menu.item = null" class="flex w-full items-center gap-3 px-4 py-2 text-left hover:bg-stone-100"><i class="bi bi-clock-history"></i>Versiones</button>
                        </div>
                    </template>
                    <button type="button" x-show="menu.item.nivel === 'administrar' && !menu.item.modulo && !menu.item.se_borra" @click="abrirCompartir(menu.item); menu.item = null" class="flex w-full items-center gap-3 border-t border-stone-100 px-4 py-2 text-left hover:bg-stone-100"><i class="bi bi-person-plus"></i>Compartir</button>
                    <button type="button" x-show="menu.item.editable" @click="confirmarBorrar([menu.item]); menu.item = null" class="flex w-full items-center gap-3 border-t border-stone-100 px-4 py-2 text-left text-red-600 hover:bg-red-50"><i class="bi bi-trash3"></i>Borrar</button>
                    <p x-show="menu.item.modulo" class="border-t border-stone-100 px-4 py-2 text-xs text-gray-500"><i class="bi bi-lock mr-1"></i>Es de un módulo: se cambia desde ahí.</p>
                    <button type="button" x-show="menu.item.se_borra" @click="restaurar([menu.item]); menu.item = null" class="flex w-full items-center gap-3 px-4 py-2 text-left hover:bg-stone-100"><i class="bi bi-arrow-counterclockwise"></i>Restaurar</button>
                </div>
            </template>
        </div>

        {{-- Diálogo: nombre (nueva carpeta / renombrar) --}}
        <div x-show="dialogo === 'nombre'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="dialogo = null">
            <form class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl" @submit.prevent="guardarNombre()">
                <h2 class="font-semibold text-gray-900" x-text="nombre.item ? 'Renombrar' : 'Nueva carpeta'"></h2>
                <input type="text" x-model="nombre.valor" id="archivos-nombre" maxlength="200" required
                    class="mt-4 w-full rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
                <p x-show="nombre.error" class="mt-2 text-sm text-red-600" x-text="nombre.error"></p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="dialogo = null" class="rounded-lg px-4 py-2 text-sm text-gray-600 hover:bg-stone-100">Cancelar</button>
                    <button type="submit" :disabled="ocupado" class="rounded-lg bg-stone-800 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700 disabled:opacity-60" x-text="nombre.item ? 'Guardar' : 'Crear'"></button>
                </div>
            </form>
        </div>

        {{-- Diálogo: mover --}}
        <div x-show="dialogo === 'mover'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="dialogo = null">
            <div class="flex max-h-[80vh] w-full max-w-md flex-col rounded-2xl bg-white shadow-2xl">
                <div class="border-b border-stone-100 p-5 pb-3">
                    <h2 class="font-semibold text-gray-900">Mover <span class="font-normal text-gray-500" x-text="mover.items.length === 1 ? '«' + mover.items[0].nombre + '»' : mover.items.length + ' elementos'"></span></h2>
                    <div class="mt-3 flex flex-wrap items-center gap-1 text-sm">
                        <button type="button" @click="navegarMover(null)" class="rounded px-1.5 py-0.5 hover:bg-stone-100" :class="!mover.carpeta ? 'font-semibold' : 'text-gray-500'">Mis archivos</button>
                        <template x-for="m in mover.migas" :key="m.uuid">
                            <span class="flex items-center gap-1"><i class="bi bi-chevron-right text-[10px] text-gray-400"></i>
                                <button type="button" @click="navegarMover(m.uuid)" class="rounded px-1.5 py-0.5 hover:bg-stone-100" x-text="m.nombre"></button></span>
                        </template>
                    </div>
                </div>
                <div class="min-h-[12rem] flex-1 overflow-y-auto p-2 scroll-fino">
                    <p x-show="mover.cargando" class="p-4 text-sm text-gray-500">Cargando…</p>
                    <template x-for="c in mover.carpetas" :key="c.uuid">
                        <button type="button" @click="navegarMover(c.uuid)" :disabled="mover.items.some(i => i.uuid === c.uuid)"
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-stone-100 disabled:opacity-40">
                            <i class="bi bi-folder-fill text-amber-400"></i><span class="truncate" x-text="c.nombre"></span>
                            <span x-show="c.dueno.id !== yo" class="ml-auto shrink-0 text-xs text-gray-400">compartida</span>
                        </button>
                    </template>
                    <p x-show="!mover.cargando && !mover.carpetas.length" class="p-4 text-sm text-gray-500">No hay carpetas aquí.</p>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-stone-100 p-4">
                    <p x-show="mover.error" class="mr-auto text-sm text-red-600" x-text="mover.error"></p>
                    <button type="button" @click="dialogo = null" class="rounded-lg px-4 py-2 text-sm text-gray-600 hover:bg-stone-100">Cancelar</button>
                    <button type="button" @click="guardarMover()" :disabled="ocupado || !mover.editable" class="rounded-lg bg-stone-800 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700 disabled:opacity-50">Mover aquí</button>
                </div>
            </div>
        </div>

        {{-- Diálogo: compartir --}}
        <div x-show="dialogo === 'compartir'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="dialogo = null">
            <div class="flex max-h-[85vh] w-full max-w-lg flex-col rounded-2xl bg-white shadow-2xl">
                <div class="p-5 pb-3">
                    <h2 class="truncate font-semibold text-gray-900">Compartir «<span x-text="compartir.item?.nombre"></span>»</h2>
                    <div class="relative mt-4">
                        <input type="text" x-model="compartir.q" @input.debounce.300ms="buscarCandidatos()" placeholder="Busca una persona o un rol"
                            class="w-full rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
                        <div x-show="compartir.candidatos.length" class="absolute inset-x-0 top-full z-10 mt-1 max-h-60 overflow-y-auto rounded-lg border border-stone-200 bg-white py-1 shadow-lg scroll-fino">
                            <template x-for="c in compartir.candidatos" :key="c.quien + c.id">
                                <button type="button" @click="elegirCandidato(c)" class="flex w-full items-center gap-3 px-3 py-2 text-left text-sm hover:bg-stone-100">
                                    <i class="bi" :class="c.quien === 'rol' ? 'bi-people text-indigo-600' : 'bi-person text-gray-500'"></i>
                                    <span class="min-w-0"><span class="block truncate" x-text="c.nombre"></span><span class="block truncate text-xs text-gray-500" x-text="c.quien === 'rol' ? 'Rol de GSK' : c.detalle"></span></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <template x-if="compartir.elegido">
                        <div class="mt-3 flex flex-wrap items-end gap-2 rounded-xl bg-stone-50 p-3">
                            <p class="w-full truncate text-sm"><i class="bi mr-1" :class="compartir.elegido.quien === 'rol' ? 'bi-people' : 'bi-person'"></i><b x-text="compartir.elegido.nombre"></b></p>
                            <label class="text-xs text-gray-600">Puede
                                <select x-model="compartir.nivel" class="mt-1 block rounded-lg border-stone-300 py-1.5 text-sm focus:border-stone-500 focus:ring-stone-300">
                                    <option value="ver">Ver</option><option value="editar">Editar</option>
                                </select>
                            </label>
                            <label class="text-xs text-gray-600">Hasta (opcional)
                                <input type="date" x-model="compartir.vence" :min="hoy" class="mt-1 block rounded-lg border-stone-300 py-1.5 text-sm focus:border-stone-500 focus:ring-stone-300">
                            </label>
                            <button type="button" @click="guardarCompartir()" :disabled="ocupado" class="ml-auto rounded-lg bg-stone-800 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700 disabled:opacity-60">Compartir</button>
                        </div>
                    </template>
                    <p x-show="compartir.error" class="mt-2 text-sm text-red-600" x-text="compartir.error"></p>
                </div>
                <div class="flex-1 overflow-y-auto border-t border-stone-100 px-5 py-3 scroll-fino">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">Con acceso</p>
                    <p class="flex items-center gap-3 py-1.5 text-sm"><i class="bi bi-person-check text-gray-500"></i><span class="flex-1">Tú</span><span class="text-xs text-gray-500">Dueño</span></p>
                    <template x-for="p in compartir.lista" :key="p.id">
                        <div class="flex items-center gap-3 py-1.5 text-sm">
                            <i class="bi" :class="p.quien === 'rol' ? 'bi-people text-indigo-600' : 'bi-person text-gray-500'"></i>
                            <span class="min-w-0 flex-1"><span class="block truncate" x-text="p.nombre"></span><span x-show="p.vence" class="block text-xs text-gray-500" x-text="'Hasta el ' + fechaCorta(p.vence)"></span></span>
                            <span class="text-xs text-gray-600" x-text="p.nivel === 'editar' ? 'Puede editar' : 'Puede ver'"></span>
                            <button type="button" @click="quitarCompartido(p)" title="Dejar de compartir" class="rounded-md px-1.5 py-0.5 text-gray-400 hover:bg-red-50 hover:text-red-600"><i class="bi bi-x-lg"></i></button>
                        </div>
                    </template>
                    <p x-show="!compartir.lista.length" class="py-1.5 text-sm text-gray-500">Todavía no lo has compartido.</p>
                    <p class="mt-3 text-xs text-gray-500">Lo que compartes en una carpeta lo ven también en todo lo que está dentro. Para usar MTISS Archivos, la persona necesita el rol «Archivos».</p>
                </div>
                <div class="flex justify-end border-t border-stone-100 p-4">
                    <button type="button" @click="dialogo = null" class="rounded-lg px-4 py-2 text-sm text-gray-600 hover:bg-stone-100">Listo</button>
                </div>
            </div>
        </div>

        {{-- Diálogo: versiones --}}
        <div x-show="dialogo === 'versiones'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="dialogo = null">
            <div class="flex max-h-[85vh] w-full max-w-lg flex-col rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start gap-3 p-5 pb-3">
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate font-semibold text-gray-900">Versiones de «<span x-text="versiones.item?.nombre"></span>»</h2>
                        <p class="mt-1 text-xs text-gray-500">Se guardan las últimas <span x-text="versiones.maximo"></span> anteriores. Restaurar una la vuelve la actual.</p>
                    </div>
                    <template x-if="versiones.editable">
                        <button type="button" @click="document.getElementById('archivos-version').click()" :disabled="ocupado"
                            class="flex shrink-0 items-center gap-1.5 rounded-lg bg-stone-800 px-3 py-1.5 text-sm font-medium text-white hover:bg-stone-700 disabled:opacity-60">
                            <i class="bi bi-upload"></i><span x-text="ocupado ? 'Subiendo…' : 'Subir nueva'"></span>
                        </button>
                    </template>
                    <input type="file" class="hidden" id="archivos-version" @change="subirVersion($event.target.files[0]); $event.target.value = ''">
                </div>
                <p x-show="versiones.error" class="px-5 pb-2 text-sm text-red-600" x-text="versiones.error"></p>
                <ul class="flex-1 overflow-y-auto border-t border-stone-100 px-2 py-2 scroll-fino">
                    <p x-show="versiones.cargando" class="p-4 text-sm text-gray-500">Cargando…</p>
                    <template x-for="v in versiones.lista" :key="v.numero">
                        <li class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm hover:bg-stone-50">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold" :class="v.actual ? 'bg-stone-800 text-white' : 'bg-stone-100 text-gray-600'" x-text="'v' + v.numero"></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-gray-800"><span x-text="v.actual ? 'Actual' : fecha(v.fecha)"></span><span x-show="v.nombre !== versiones.item?.nombre" class="font-normal text-gray-500" x-text="' · ' + v.nombre"></span></p>
                                <p class="truncate text-xs text-gray-500" x-text="[v.actual ? fecha(v.fecha) : null, tamano(v.tamano), v.subido_por].filter(Boolean).join(' · ')"></p>
                            </div>
                            <a :href="v.url_descargar" title="Descargar" class="rounded-md px-2 py-1 text-gray-500 hover:bg-stone-200 hover:text-gray-900"><i class="bi bi-download"></i></a>
                            <button type="button" x-show="versiones.editable && !v.actual" @click="restaurarVersion(v)" :disabled="ocupado" class="rounded-md px-2 py-1 text-xs text-stone-700 hover:bg-stone-200">Restaurar</button>
                        </li>
                    </template>
                </ul>
                <div class="flex justify-end border-t border-stone-100 p-4">
                    <button type="button" @click="dialogo = null" class="rounded-lg px-4 py-2 text-sm text-gray-600 hover:bg-stone-100">Cerrar</button>
                </div>
            </div>
        </div>

        {{-- Diálogo: borrar --}}
        <div x-show="dialogo === 'borrar'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="dialogo = null">
            <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl">
                <h2 class="font-semibold text-gray-900">¿Borrar <span x-text="borrar.length === 1 ? '«' + borrar[0]?.nombre + '»' : borrar.length + ' elementos'"></span>?</h2>
                <p class="mt-2 text-sm text-gray-600">Se mandan a la papelera. Lo que está dentro de una carpeta se va con ella.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="dialogo = null" class="rounded-lg px-4 py-2 text-sm text-gray-600 hover:bg-stone-100">Cancelar</button>
                    <button type="button" @click="guardarBorrar()" :disabled="ocupado" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60">Borrar</button>
                </div>
            </div>
        </div>

        {{-- Vaciar papelera --}}
        <div x-show="dialogo === 'vaciar'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="dialogo = null">
            <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl">
                <h2 class="font-semibold text-gray-900">¿Vaciar la papelera?</h2>
                <p class="mt-2 text-sm text-gray-600">
                    Se borra para siempre lo que tienes ahí (<span x-text="items.length === 1 ? '1 elemento' : items.length + ' elementos'"></span>,
                    con todo lo que está dentro de sus carpetas). <b class="font-medium text-gray-800">No se puede deshacer.</b>
                </p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="dialogo = null" class="rounded-lg px-4 py-2 text-sm text-gray-600 hover:bg-stone-100">Cancelar</button>
                    <button type="button" @click="guardarVaciar()" :disabled="ocupado" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60">Vaciar papelera</button>
                </div>
            </div>
        </div>

        {{-- Vista previa --}}
        <div x-show="dialogo === 'vista'" x-cloak class="fixed inset-0 z-50 flex flex-col bg-black/85">
            <div class="flex items-center gap-3 px-4 py-3 text-white">
                <i class="bi text-lg" :class="vista_previa && icono(vista_previa)"></i>
                <p class="min-w-0 flex-1 truncate text-sm font-medium" x-text="vista_previa?.nombre"></p>
                <a :href="vista_previa?.url_descargar" class="rounded-lg px-3 py-1.5 text-sm hover:bg-white/10"><i class="bi bi-download mr-1"></i>Descargar</a>
                <button type="button" @click="dialogo = null" class="rounded-lg px-2.5 py-1.5 hover:bg-white/10" title="Cerrar"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="flex min-h-0 flex-1 items-center justify-center p-4" @click.self="dialogo = null">
                <template x-if="vista_previa && vista_previa.imagen">
                    <img :src="vista_previa.url_ver" alt="" class="max-h-full max-w-full rounded shadow-2xl">
                </template>
                <template x-if="vista_previa && vista_previa.mime === 'application/pdf'">
                    <iframe :src="vista_previa.url_ver" class="h-full w-full max-w-5xl rounded bg-white"></iframe>
                </template>
            </div>
        </div>

        {{-- Subidas en curso --}}
        <div x-show="subidas.length" x-cloak class="fixed bottom-4 right-4 z-30 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-2xl">
            <div class="flex items-center gap-2 bg-stone-800 px-4 py-2.5 text-sm text-white">
                <span class="flex-1" x-text="subiendo ? 'Subiendo ' + subidas.filter(s => s.estado === 'subiendo' || s.estado === 'espera').length + '…' : (subidas.some(s => s.estado === 'error') ? 'Subidas terminadas' : 'Todo quedó guardado en tu alcancía')"></span>
                <button type="button" x-show="!subiendo" @click="subidas = []" class="rounded px-1 hover:bg-white/10"><i class="bi bi-x-lg"></i></button>
            </div>
            <ul class="max-h-64 overflow-y-auto scroll-fino">
                <template x-for="s in subidas" :key="s.id">
                    <li class="border-b border-stone-100 px-4 py-2.5 text-sm last:border-0">
                        <div class="flex items-center gap-2">
                            <span class="min-w-0 flex-1 truncate" x-text="s.nombre"></span>
                            <i x-show="s.estado === 'listo'" class="bi bi-check-circle-fill text-emerald-600"></i>
                            <i x-show="s.estado === 'error'" class="bi bi-exclamation-circle-fill text-red-600"></i>
                            <span x-show="s.estado === 'subiendo'" class="text-xs text-gray-500" x-text="s.avance + '%'"></span>
                        </div>
                        <div x-show="s.estado === 'subiendo' || s.estado === 'espera'" class="mt-1.5 h-1 overflow-hidden rounded bg-stone-100"><div class="barra-moneda h-full transition-all" :style="`width: ${s.avance}%`"></div></div>
                        <p x-show="s.error" class="mt-0.5 text-xs text-red-600" x-text="s.error"></p>
                    </li>
                </template>
            </ul>
        </div>

        {{-- Avisos --}}
        <div class="pointer-events-none fixed bottom-4 left-1/2 z-[60] flex -translate-x-1/2 flex-col items-center gap-2">
            <template x-for="a in avisos" :key="a.id">
                <div class="pointer-events-auto rounded-xl px-4 py-2.5 text-sm text-white shadow-lg" :class="a.tipo === 'error' ? 'bg-red-600' : 'bg-stone-800'" x-text="a.texto"></div>
            </template>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function explorador(cfg) {
        const csrf = document.querySelector('meta[name=csrf-token]').content;
        const iconos = {
            pdf: 'bi-file-earmark-pdf-fill text-red-500',
            doc: 'bi-file-earmark-word-fill text-blue-600', docx: 'bi-file-earmark-word-fill text-blue-600',
            xls: 'bi-file-earmark-excel-fill text-emerald-600', xlsx: 'bi-file-earmark-excel-fill text-emerald-600', csv: 'bi-file-earmark-spreadsheet-fill text-emerald-600',
            ppt: 'bi-file-earmark-ppt-fill text-orange-500', pptx: 'bi-file-earmark-ppt-fill text-orange-500',
            zip: 'bi-file-earmark-zip-fill text-amber-500', rar: 'bi-file-earmark-zip-fill text-amber-500', '7z': 'bi-file-earmark-zip-fill text-amber-500',
            txt: 'bi-file-earmark-text-fill text-gray-500', xml: 'bi-file-earmark-code-fill text-gray-500', json: 'bi-file-earmark-code-fill text-gray-500',
            mp4: 'bi-file-earmark-play-fill text-purple-500', mov: 'bi-file-earmark-play-fill text-purple-500',
            mp3: 'bi-file-earmark-music-fill text-pink-500', wav: 'bi-file-earmark-music-fill text-pink-500',
        };

        return {
            yo: cfg.yo,
            secciones: [
                { id: 'mios', nombre: 'Mis archivos', icono: 'bi-hdd-stack' },
                { id: 'compartidos', nombre: 'Compartidos conmigo', icono: 'bi-people' },
            ],
            diasPapelera: 30,
            esAdmin: cfg.admin,
            uso: null,
            versiones: { item: null, lista: [], editable: false, maximo: 5, cargando: false, error: '' },
            admin: {
                pestana: 'cuotas', cargando: false, cuotas: [], usuarios: [], alertas: [], modulos: [],
                actividad: { filas: [], pagina: 1, paginas: 1, total: 0, acciones: {} },
                filtros: { q: '', accion: '', modulo: '', desde: '', hasta: '', usuario: '', usuarioNombre: '' },
                cuota: null,   // la que se está editando
            },
            seccion: 'mios',
            carpeta: null, nivel: 'administrar', origen: null, grupo: null, de: 'todos', q: '',
            migas: [], origenes: [],
            lista: { carpetas: [], archivos: [], grupos: [] },
            cargando: true, ocupado: false, arrastrando: false,
            vista: 'lista', orden: { campo: 'nombre', asc: true },
            seleccion: [],
            menu: { item: null, x: 0, y: 0 },
            dialogo: null,
            nombre: { item: null, valor: '', error: '' },
            mover: { items: [], carpeta: null, migas: [], carpetas: [], editable: true, cargando: false, error: '' },
            compartir: { item: null, lista: [], q: '', candidatos: [], elegido: null, nivel: 'ver', vence: '', error: '' },
            borrar: [],
            vista_previa: null,
            subidas: [], avisos: [],
            hoy: new Date().toISOString().slice(0, 10),
            peticion: 0,

            init() {
                try { this.vista = localStorage.getItem('archivos:vista') || 'lista'; } catch (e) {}
                window.addEventListener('hashchange', () => this.leerHash());
                this.api('GET', cfg.rutas.origenes).then(o => this.origenes = o).catch(() => {});
                this.cargarUso();
                this.leerHash();
            },

            // ---------- Navegación (#mios, #carpeta/uuid, #compartidos, #origen/tipo/grupo, #buscar/texto) ----------

            leerHash() {
                const [seccion, ...resto] = location.hash.replace(/^#/, '').split('/').map(decodeURIComponent);
                this.seleccion = []; this.menu.item = null;
                this.carpeta = null; this.grupo = null;

                if (seccion === 'carpeta' && resto[0]) { this.carpeta = resto[0]; this.seccion = this.seccion === 'compartidos' ? 'compartidos' : 'mios'; }
                else if (seccion === 'compartidos') this.seccion = 'compartidos';
                else if (seccion === 'papelera') this.seccion = 'papelera';
                else if (seccion === 'admin' && this.esAdmin) { this.seccion = 'admin'; this.admin.pestana = resto[0] === 'actividad' ? 'actividad' : 'cuotas'; }
                else if (seccion === 'origen' && resto[0]) {
                    this.seccion = 'origen';
                    this.origen = this.origenes.find(o => o.tipo === resto[0]) || { tipo: resto[0], nombre: 'Origen', agrupado: resto[0] === 'chat.mensaje' };
                    this.grupo = resto[1] ? { id: resto[1], nombre: '' } : null;
                    this.de = 'todos';
                } else if (seccion === 'buscar' && resto[0]) { this.seccion = 'buscar'; this.q = resto.join('/'); }
                else this.seccion = 'mios';

                if (this.seccion !== 'buscar') this.q = '';
                this.cargar();
            },

            async cargar() {
                if (this.seccion === 'admin') { this.cargando = false; return this.cargarAdmin(); }
                const n = ++this.peticion;
                this.cargando = true;
                try {
                    let datos;
                    if (this.seccion === 'compartidos' && !this.carpeta) datos = await this.api('GET', cfg.rutas.compartidos);
                    else if (this.seccion === 'papelera') { datos = await this.api('GET', cfg.rutas.papelera); this.diasPapelera = datos.dias; }
                    else if (this.seccion === 'origen') {
                        const p = new URLSearchParams({ de: this.de });
                        if (this.grupo) p.set('grupo', this.grupo.id);
                        datos = await this.api('GET', cfg.rutas.origen.replace('__TIPO__', this.origen.tipo) + '?' + p);
                    } else if (this.seccion === 'buscar') datos = await this.api('GET', cfg.rutas.buscar + '?' + new URLSearchParams({ q: this.q }));
                    else datos = await this.api('GET', cfg.rutas.carpeta + (this.carpeta ? '/' + this.carpeta : ''));
                    if (n !== this.peticion) return;

                    this.lista = { carpetas: datos.carpetas || [], archivos: datos.archivos || [], grupos: datos.grupos || [] };
                    this.nivel = datos.nivel || null;
                    if (datos.grupo) this.grupo = datos.grupo;
                    this.armarMigas(datos.migas || []);
                } catch (e) {
                    if (n !== this.peticion) return;
                    this.lista = { carpetas: [], archivos: [], grupos: [] };
                    this.armarMigas([]);
                    if (e.estado === 404) { this.avisar('Esa carpeta no existe o ya no tienes acceso.', 'error'); history.replaceState(null, '', '#mios'); this.seccion = 'mios'; this.carpeta = null; return this.cargar(); }
                    this.avisar(e.mensaje, 'error');
                } finally {
                    if (n === this.peticion) this.cargando = false;
                }
            },

            armarMigas(migas) {
                const raiz = this.seccion === 'compartidos' ? { nombre: 'Compartidos conmigo', hash: '#compartidos' }
                    : this.seccion === 'papelera' ? { nombre: 'Papelera', hash: '#papelera' }
                    : this.seccion === 'origen' ? { nombre: this.origen?.nombre || 'Origen', hash: '#origen/' + this.origen?.tipo }
                    : this.seccion === 'buscar' ? { nombre: 'Resultados de «' + this.q + '»', hash: location.hash }
                    : { nombre: 'Mis archivos', hash: '#mios' };
                this.migas = [raiz, ...migas.map(m => ({ nombre: m.nombre, hash: '#carpeta/' + m.uuid }))];
                if (this.grupo) this.migas.push({ nombre: this.grupo.nombre || 'Conversación', hash: location.hash });
            },

            buscarTexto() {
                const q = this.q.trim();
                if (q.length < 2) return this.avisar('Escribe al menos 2 letras para buscar.', 'error');
                location.hash = 'buscar/' + encodeURIComponent(q);
            },

            abrir(it) {
                if (it.se_borra) return;   // en la papelera solo se restaura
                if (it.tipo === 'carpeta') { location.hash = 'carpeta/' + it.uuid; return; }
                if (it.imagen || it.mime === 'application/pdf') { this.vista_previa = it; this.dialogo = 'vista'; return; }
                window.location.href = it.url_descargar;   // Word, Excel...: se abren con el programa de la máquina
            },

            // ---------- Lista ----------

            get items() { return [...this.lista.carpetas, ...this.lista.archivos]; },
            get vacio() { return !this.items.length && !this.lista.grupos.length; },
            get ordenados() {
                const { campo, asc } = this.orden;
                const valor = it => campo === 'tamano' ? (it.tamano || 0) : campo === 'modificado' ? (it.modificado || '') : it.nombre.toLowerCase();
                const cmp = (a, b) => (valor(a) < valor(b) ? -1 : valor(a) > valor(b) ? 1 : 0) * (asc ? 1 : -1);
                return [...this.lista.carpetas.sort(cmp), ...this.lista.archivos.sort(cmp)];
            },
            get mensajeVacio() {
                return { papelera: 'Nada en el chiquero: la papelera está vacía.', compartidos: 'Nadie te ha compartido nada todavía.', buscar: 'No se encontró nada con «' + this.q + '».', origen: 'No hay archivos aquí.' }[this.seccion]
                    || (this.carpeta ? 'Esta carpeta está vacía.' : 'Todavía no tienes archivos.');
            },
            get puedeSubir() { return this.seccion !== 'origen' && this.seccion !== 'buscar' && (this.carpeta ? ['editar', 'administrar'].includes(this.nivel) : this.seccion === 'mios'); },
            ordenarPor(campo) { this.orden = { campo, asc: this.orden.campo === campo ? !this.orden.asc : campo === 'nombre' }; },
            iconoOrden(campo) { return this.orden.campo !== campo ? '' : this.orden.asc ? 'bi-arrow-up' : 'bi-arrow-down'; },
            cambiarVista(v) { this.vista = v; try { localStorage.setItem('archivos:vista', v); } catch (e) {} },

            clave(it) { return it.tipo + ':' + it.uuid; },
            seleccionado(it) { return this.seleccion.includes(this.clave(it)); },
            alternar(it) { const k = this.clave(it); this.seleccion = this.seleccion.includes(k) ? this.seleccion.filter(x => x !== k) : [...this.seleccion, k]; },
            seleccionados() { return this.items.filter(it => this.seleccionado(it)); },
            get todosSeleccionados() { return this.items.length > 0 && this.seleccion.length === this.items.length; },
            seleccionarTodos(si) { this.seleccion = si ? this.items.map(it => this.clave(it)) : []; },
            get seleccionEditable() { const s = this.seleccionados(); return s.length > 0 && s.every(it => it.editable); },

            abrirMenu(it, e) {
                const r = e.currentTarget.getBoundingClientRect();
                this.menu = { item: it, x: Math.max(8, Math.min(r.right - 208, window.innerWidth - 216)), y: Math.min(r.bottom + 4, window.innerHeight - 290) };
            },
            cerrarTodo() { this.menu.item = null; this.dialogo = null; },

            // ---------- Formato ----------

            icono(it) {
                if (it.tipo === 'carpeta') return 'bi-folder-fill text-amber-400';
                if (it.imagen) return 'bi-file-earmark-image-fill text-sky-500';
                return iconos[(it.extension || '').toLowerCase()] || 'bi-file-earmark-fill text-gray-400';
            },
            iconoOrigen(tipo) { return tipo.startsWith('chat.') ? 'bi-chat-dots' : 'bi-diagram-3'; },
            tamano(b) {
                if (b == null) return '';
                if (b < 1024) return b + ' B';
                if (b < 1048576) return Math.round(b / 1024) + ' KB';
                if (b < 1073741824) return (b / 1048576).toFixed(b < 10485760 ? 1 : 0) + ' MB';
                return (b / 1073741824).toFixed(b % 1073741824 ? 1 : 0) + ' GB';
            },
            fecha(iso) {
                if (!iso) return '';
                const d = new Date(iso), hoy = new Date();
                const mismoDia = d.toDateString() === hoy.toDateString();
                return mismoDia ? 'Hoy, ' + d.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' })
                    : d.toLocaleDateString('es-MX', { day: 'numeric', month: 'short', year: d.getFullYear() === hoy.getFullYear() ? undefined : 'numeric' });
            },
            fechaCorta(ymd) { return new Date(ymd + 'T12:00').toLocaleDateString('es-MX', { day: 'numeric', month: 'short', year: 'numeric' }); },
            detalle(it) { return [this.fecha(it.modificado), it.tipo === 'archivo' ? this.tamano(it.tamano) : null, it.dueno.id !== this.yo ? it.dueno.nombre : null].filter(Boolean).join(' · '); },

            // ---------- Subir ----------

            get subiendo() { return this.subidas.some(s => s.estado === 'subiendo' || s.estado === 'espera'); },

            soltar(e) {
                this.arrastrando = false;
                if (!this.puedeSubir) return;
                this.subir([...e.dataTransfer.files]);
            },

            async subir(archivos) {
                if (!archivos.length) return;
                const carpeta = this.carpeta;
                const ids = archivos.map((f, i) => Date.now() + '-' + i);
                this.subidas = [...this.subidas.filter(s => s.estado !== 'listo'),
                    ...archivos.map((f, i) => ({ id: ids[i], nombre: f.name, archivo: f, avance: 0, estado: 'espera', error: '' }))];
                // Las de this.subidas (las que vigila Alpine), no los objetos originales: si no, la pantalla no se entera del avance
                const nuevas = ids.map(id => this.subidas.find(s => s.id === id));

                // Una a la vez: el servidor y la red no se saturan
                for (const s of nuevas) {
                    if (s.archivo.size > cfg.maxMb * 1048576) { s.estado = 'error'; s.error = 'Pesa más de ' + cfg.maxMb + ' MB.'; continue; }
                    s.estado = 'subiendo';
                    try { await this.enviarArchivo(s, carpeta); s.estado = 'listo'; s.avance = 100; }
                    catch (e) { s.estado = 'error'; s.error = e.mensaje; }
                }
                if (this.carpeta === carpeta) this.cargar();
                this.cargarUso();
            },

            enviarArchivo(s, carpeta) {
                return new Promise((resolver, rechazar) => {
                    const datos = new FormData();
                    datos.append('archivo', s.archivo);
                    if (carpeta) datos.append('carpeta', carpeta);
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', cfg.rutas.subir);
                    xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.upload.onprogress = e => { if (e.lengthComputable) s.avance = Math.round(e.loaded / e.total * 100); };
                    xhr.onload = () => xhr.status < 300 ? resolver() : rechazar(this.error(xhr.status, xhr.responseText));
                    xhr.onerror = () => rechazar({ mensaje: 'Sin conexión.' });
                    xhr.send(datos);
                });
            },

            // ---------- Nueva carpeta / renombrar ----------

            abrirNombre(modo, item = null) {
                this.nombre = { item, valor: item ? item.nombre : 'Nueva carpeta', error: '' };
                this.dialogo = 'nombre';
                // Por id: $refs no se resuelve cuando se abre desde un botón dentro de un x-if
                this.enfocarCuandoSeVea(document.getElementById('archivos-nombre'), input => {
                    const punto = item && item.tipo === 'archivo' ? item.nombre.lastIndexOf('.') : -1;
                    input.setSelectionRange(0, punto > 0 ? punto : input.value.length);   // sin la extensión, como en Windows
                });
            },

            // Alpine muestra el diálogo un poco después de cambiar el estado, y algo oculto no acepta el foco
            enfocarCuandoSeVea(input, despues, intentos = 20) {
                if (input.offsetParent === null) {
                    if (intentos > 0) setTimeout(() => this.enfocarCuandoSeVea(input, despues, intentos - 1), 25);
                    return;
                }
                input.focus();
                despues?.(input);
            },

            async guardarNombre() {
                this.ocupado = true; this.nombre.error = '';
                try {
                    if (this.nombre.item) {
                        await this.api('PUT', cfg.rutas.renombrar, { tipo: this.nombre.item.tipo, uuid: this.nombre.item.uuid, nombre: this.nombre.valor });
                    } else {
                        await this.api('POST', cfg.rutas.carpetas, { nombre: this.nombre.valor, padre: this.carpeta });
                    }
                    this.dialogo = null;
                    this.cargar();
                } catch (e) { this.nombre.error = e.mensaje; }
                finally { this.ocupado = false; }
            },

            // ---------- Mover ----------

            abrirMover(items) {
                this.mover = { items, carpeta: null, migas: [], carpetas: [], editable: true, cargando: false, error: '' };
                this.dialogo = 'mover';
                this.navegarMover(this.carpeta && this.seccion === 'mios' ? this.carpeta : null);
            },

            async navegarMover(uuid) {
                this.mover.cargando = true; this.mover.error = '';
                try {
                    const datos = await this.api('GET', cfg.rutas.carpeta + (uuid ? '/' + uuid : ''));
                    let carpetas = datos.carpetas;
                    // En la raíz también salen las carpetas compartidas donde puede editar
                    if (!uuid) carpetas = [...carpetas, ...(await this.api('GET', cfg.rutas.compartidos)).carpetas.filter(c => c.editable)];
                    Object.assign(this.mover, { carpeta: uuid, migas: datos.migas, carpetas, editable: ['editar', 'administrar'].includes(datos.nivel) });
                } catch (e) { this.mover.error = e.mensaje; }
                finally { this.mover.cargando = false; }
            },

            async guardarMover() {
                this.ocupado = true; this.mover.error = '';
                try {
                    await this.api('PUT', cfg.rutas.mover, { items: this.mover.items.map(i => ({ tipo: i.tipo, uuid: i.uuid })), destino: this.mover.carpeta });
                    this.dialogo = null; this.seleccion = [];
                    this.avisar(this.mover.items.length === 1 ? 'Movido.' : this.mover.items.length + ' elementos movidos.');
                    this.cargar();
                } catch (e) { this.mover.error = e.mensaje; }
                finally { this.ocupado = false; }
            },

            // ---------- Borrar ----------

            confirmarBorrar(items) { this.borrar = items; this.dialogo = 'borrar'; },

            async restaurar(items) {
                try {
                    await this.api('PUT', cfg.rutas.restaurar, { items: items.map(i => ({ tipo: i.tipo, uuid: i.uuid })) });
                    this.seleccion = [];
                    this.avisar(items.length === 1 ? '«' + items[0].nombre + '» volvió a su lugar.' : items.length + ' elementos restaurados.');
                    this.cargarUso();
                    this.cargar();
                } catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            async guardarBorrar() {
                this.ocupado = true;
                try {
                    await this.api('DELETE', cfg.rutas.borrar, { items: this.borrar.map(i => ({ tipo: i.tipo, uuid: i.uuid })) });
                    this.dialogo = null; this.seleccion = [];
                    this.avisar(this.borrar.length === 1 ? 'Se mandó a la papelera.' : this.borrar.length + ' elementos a la papelera.');
                    this.cargarUso();
                    this.cargar();
                } catch (e) { this.avisar(e.mensaje, 'error'); }
                finally { this.ocupado = false; }
            },

            async guardarVaciar() {
                this.ocupado = true;
                try {
                    await this.api('DELETE', cfg.rutas.vaciarPapelera);
                    this.dialogo = null; this.seleccion = [];
                    this.avisar('Papelera vacía.');
                    this.cargarUso();
                    this.cargar();
                } catch (e) { this.avisar(e.mensaje, 'error'); }
                finally { this.ocupado = false; }
            },

            // ---------- Compartir ----------

            async abrirCompartir(item) {
                this.compartir = { item, lista: [], q: '', candidatos: [], elegido: null, nivel: 'ver', vence: '', error: '' };
                this.dialogo = 'compartir';
                try { this.compartir.lista = await this.api('GET', cfg.rutas.compartidoCon.replace('__TIPO__', item.tipo).replace(cfg.uuid0, item.uuid)); }
                catch (e) { this.compartir.error = e.mensaje; }
            },

            async buscarCandidatos() {
                const q = this.compartir.q.trim();
                if (q.length < 2) { this.compartir.candidatos = []; return; }
                try {
                    const r = await this.api('GET', cfg.rutas.candidatos + '?' + new URLSearchParams({ q }));
                    this.compartir.candidatos = [...r.usuarios.filter(u => u.id !== this.yo).map(u => ({ ...u, quien: 'usuario' })), ...r.roles.map(x => ({ ...x, quien: 'rol' }))];
                } catch (e) { this.compartir.candidatos = []; }
            },

            elegirCandidato(c) { this.compartir.elegido = c; this.compartir.candidatos = []; this.compartir.q = ''; },

            async guardarCompartir() {
                const { item, elegido, nivel, vence } = this.compartir;
                this.ocupado = true; this.compartir.error = '';
                try {
                    this.compartir.lista = await this.api('POST', cfg.rutas.compartir, { tipo: item.tipo, uuid: item.uuid, quien: elegido.quien, quien_id: elegido.id, nivel, vence: vence || null });
                    this.compartir.elegido = null; this.compartir.vence = '';
                } catch (e) { this.compartir.error = e.mensaje; }
                finally { this.ocupado = false; }
            },

            async quitarCompartido(p) {
                try {
                    await this.api('DELETE', cfg.rutas.dejarDeCompartir.replace(/0$/, p.id));
                    this.compartir.lista = this.compartir.lista.filter(x => x.id !== p.id);
                } catch (e) { this.compartir.error = e.mensaje; }
            },

            // ---------- Espacio usado ----------

            cargarUso() { this.api('GET', cfg.rutas.uso).then(u => this.uso = u).catch(() => {}); },

            // Qué tan llena se ve la alcancía (0 a 1). Sin límite: un poquito, para que no se vea vacía.
            get nivelAlcancia() {
                if (!this.uso) return 0;
                if (this.uso.limite === null) return this.uso.uso > 0 ? .25 : 0;
                return Math.min(1, Math.max(this.uso.uso > 0 ? .06 : 0, this.uso.porcentaje / 100));
            },

            // ---------- Versiones ----------

            async abrirVersiones(item) {
                this.versiones = { item, lista: [], editable: false, maximo: 5, cargando: true, error: '' };
                this.dialogo = 'versiones';
                try { this.ponerVersiones(await this.api('GET', this.urlVersiones(item))); }
                catch (e) { this.versiones.error = e.mensaje; }
                finally { this.versiones.cargando = false; }
            },

            urlVersiones(item) { return cfg.rutas.versiones.replace(cfg.uuid0, item.uuid); },
            ponerVersiones(r) { Object.assign(this.versiones, { lista: r.versiones, editable: r.editable, maximo: r.maximo }); },

            async subirVersion(archivo) {
                if (!archivo) return;
                if (archivo.size > cfg.maxMb * 1048576) { this.versiones.error = 'Pesa más de ' + cfg.maxMb + ' MB.'; return; }
                this.ocupado = true; this.versiones.error = '';
                try {
                    const datos = new FormData();
                    datos.append('archivo', archivo);
                    const r = await fetch(this.urlVersiones(this.versiones.item), { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: datos });
                    const texto = await r.text();
                    if (!r.ok) throw this.error(r.status, texto);
                    this.ponerVersiones(JSON.parse(texto));
                    this.avisar('Nueva versión guardada.');
                    this.cargar(); this.cargarUso();
                } catch (e) { this.versiones.error = e.mensaje; }
                finally { this.ocupado = false; }
            },

            async restaurarVersion(v) {
                this.ocupado = true; this.versiones.error = '';
                try {
                    this.ponerVersiones(await this.api('PUT', this.urlVersiones(this.versiones.item) + '/' + v.numero + '/restaurar'));
                    this.avisar('La versión ' + v.numero + ' es ahora la actual.');
                    this.cargar(); this.cargarUso();
                } catch (e) { this.versiones.error = e.mensaje; }
                finally { this.ocupado = false; }
            },

            // ---------- Administración ----------

            async cargarAdmin() {
                this.admin.cargando = true;
                try {
                    if (this.admin.pestana === 'cuotas') {
                        Object.assign(this.admin, await this.api('GET', cfg.rutas.adminCuotas));
                    } else {
                        const f = this.admin.filtros;
                        const p = new URLSearchParams(Object.entries({ q: f.q, accion: f.accion, modulo: f.modulo, desde: f.desde, hasta: f.hasta, usuario: f.usuario, pagina: this.admin.actividad.pagina }).filter(([, v]) => v));
                        this.admin.actividad = await this.api('GET', cfg.rutas.adminActividad + '?' + p);
                    }
                } catch (e) { this.avisar(e.mensaje, 'error'); }
                finally { this.admin.cargando = false; }
            },

            filtrarActividad(pagina = 1) { this.admin.actividad.pagina = pagina; this.cargarAdmin(); },
            filtrarPorUsuario(id, nombre) { Object.assign(this.admin.filtros, { usuario: id, usuarioNombre: nombre }); this.filtrarActividad(); },

            editarCuota(c = null) {
                this.admin.cuota = c
                    ? { ambito: c.ambito, ambito_id: c.ambito_id, nombre: c.nombre, limite_gb: c.limite === null ? '' : +(c.limite / 1073741824).toFixed(2), modo: c.modo, nueva: false, q: '', candidatos: [], error: '' }
                    : { ambito: 'usuario', ambito_id: '', nombre: '', limite_gb: 2, modo: 'bloqueo', nueva: true, q: '', candidatos: [], error: '' };
                this.dialogo = 'cuota';
            },

            async buscarParaCuota() {
                const c = this.admin.cuota, q = c.q.trim();
                if (q.length < 2) { c.candidatos = []; return; }
                const r = await this.api('GET', cfg.rutas.candidatos + '?' + new URLSearchParams({ q })).catch(() => ({ usuarios: [], roles: [] }));
                c.candidatos = c.ambito === 'rol' ? r.roles : r.usuarios;
            },

            async guardarCuota() {
                const c = this.admin.cuota;
                this.ocupado = true; c.error = '';
                try {
                    const r = await this.api('POST', cfg.rutas.adminCuotasStore, { ambito: c.ambito, ambito_id: c.ambito === 'general' ? null : String(c.ambito_id), limite_gb: c.limite_gb === '' ? null : c.limite_gb, modo: c.modo });
                    Object.assign(this.admin, r);
                    this.dialogo = null;
                    this.avisar('Cuota guardada.');
                    this.cargarUso();
                } catch (e) { c.error = e.mensaje; }
                finally { this.ocupado = false; }
            },

            async borrarCuota(c) {
                if (!confirm('¿Quitar la cuota de ' + c.nombre + '? Vuelve a aplicar la general (o la de sus roles).')) return;
                try { Object.assign(this.admin, await this.api('DELETE', cfg.rutas.adminCuotasDestroy.replace(/0$/, c.id))); this.cargarUso(); }
                catch (e) { this.avisar(e.mensaje, 'error'); }
            },

            nombreAmbito(a) { return { general: 'General', rol: 'Rol', usuario: 'Usuario', modulo: 'Módulo' }[a]; },

            // ---------- Servidor ----------

            async api(metodo, url, datos = null) {
                const cabeceras = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf };
                // IIS con WebDAV rechaza PUT y DELETE: van como POST con el método en una cabecera
                if (metodo === 'PUT' || metodo === 'DELETE') cabeceras['X-HTTP-Method-Override'] = metodo;
                if (datos) cabeceras['Content-Type'] = 'application/json';
                const r = await fetch(url, { method: metodo === 'GET' ? 'GET' : 'POST', headers: cabeceras, body: datos ? JSON.stringify(datos) : undefined });
                const texto = await r.text();
                if (!r.ok) throw this.error(r.status, texto);
                return texto ? JSON.parse(texto) : null;
            },

            error(estado, texto) {
                let json = {};
                try { json = JSON.parse(texto); } catch (e) {}
                const mensaje = json.errors ? Object.values(json.errors).flat()[0]
                    : estado === 401 || estado === 419 ? 'Tu sesión terminó: vuelve a entrar.'
                    : estado === 413 ? 'El archivo es demasiado grande.'
                    : json.message && estado < 500 ? json.message
                    : 'Algo salió mal. Intenta de nuevo.';
                if (estado === 401 || estado === 419) setTimeout(() => location.reload(), 1500);
                return { estado, mensaje };
            },

            avisar(texto, tipo = 'ok') {
                const id = Date.now() + Math.random();
                this.avisos.push({ id, texto, tipo });
                setTimeout(() => this.avisos = this.avisos.filter(a => a.id !== id), 3500);
            },
        };
    }
</script>
@endpush
