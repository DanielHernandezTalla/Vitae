@php
    use App\Helpers\PermissionHelper;
    $userPermissions = PermissionHelper::getUserPermissions();

    $esModulos = !$modulo_id;
    $esCategorias = $modulo_id && !$categoria_id;
    $esPantallas = $modulo_id && $categoria_id && !$pantalla;
    $esEventos = $modulo_id && $categoria_id && $pantalla;

    $moduloActual = $modulo_id ? $modulos_loc->find($modulo_id) : null;
    $categoriaActual = $categoria_id ? $categorias->find($categoria_id) : null;
    $pantallaActual = $pantalla ? $pantallas->find($pantalla) : null;
@endphp
<x-app-module-layout title="Roles y Permisos">
    <x-catalogo.pagina titulo="Roles y permisos">

        {{-- Explorador: llena el alto disponible bajo el encabezado oscuro (topbar + encabezado ≈ 16rem) --}}
        {{-- id="explorador-rp": al navegar se reemplaza su contenido sin recargar la página (ver navegación abajo) --}}
        <div
            id="explorador-rp"
            x-data="exploradorVista()"
            x-init="aplicarOrdenAlfabetico(ordenAlfabetico)"
            @keydown.escape.window="if (pantallaChica()) cerrarArbol()"
            class="flex h-[calc(100vh-16rem)] min-h-[30rem] flex-col overflow-hidden rounded-2xl border border-slate-300/70 bg-white shadow-sm"
        >
            {{-- Ruta (breadcrumb) + Acciones --}}
            <div class="flex shrink-0 flex-col gap-3 border-b lg:flex-row lg:items-center lg:justify-between border-indigo-100 bg-gradient-to-r from-indigo-50 to-blue-50 px-4 py-3">
                <nav
                    class="-mx-1 flex min-w-0 items-center gap-1.5 overflow-x-auto whitespace-nowrap px-1 pb-0.5 text-sm text-gray-500 lg:flex-wrap lg:overflow-visible lg:whitespace-normal"
                    aria-label="Ruta"
                    style="scrollbar-width: thin;"
                >
                    {{-- MÓDULOS --}}
                    @if ($esModulos)
                        <div
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-indigo-500 py-1 pl-1.5 pr-3 shadow-sm">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/20 text-white">
                                <i class="bi bi-collection text-xs"></i>
                            </span>
                            <span class="text-[10px] font-bold uppercase tracking-wide max-sm:hidden text-white">Módulos</span>
                            <span class="font-semibold text-white">Todos</span>
                        </div>
                    @else
                        <a
                            href="{{ route('datos.rolesypermisos.index', ['rol' => $rol]) }}"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-indigo-50 py-1 pl-1.5 pr-3 transition-colors hover:bg-indigo-100"
                        >
                            <span
                                class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-100 text-indigo-600"
                            >
                                <i class="bi bi-collection text-xs"></i>
                            </span>
                            <span class="text-[10px] font-bold uppercase tracking-wide max-sm:hidden text-indigo-500">Módulos</span>
                            <span class="font-semibold text-gray-800">{{ $moduloActual?->name }}</span>
                        </a>
                    @endif

                    @if ($modulo_id)
                        <i class="bi bi-chevron-right shrink-0 text-gray-300"></i>

                        {{-- CATEGORÍAS --}}
                        @if ($esCategorias)
                            <div
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-400 py-1 pl-1.5 pr-3 shadow-sm">
                                <span
                                    class="flex h-6 w-6 items-center justify-center rounded-full bg-white/20 text-white"
                                >
                                    <i class="bi bi-folder text-xs"></i>
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wide max-sm:hidden text-white">Categorías</span>
                                <span class="font-semibold text-white">—</span>
                            </div>
                        @else
                            <a
                                href="{{ route('datos.rolesypermisos.index', ['rol' => $rol, 'modulo_id' => $modulo_id]) }}"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-50 py-1 pl-1.5 pr-3 transition-colors hover:bg-amber-100"
                            >
                                <span
                                    class="flex h-6 w-6 items-center justify-center rounded-full bg-amber-100 text-amber-600"
                                >
                                    <i class="bi bi-folder text-xs"></i>
                                </span>
                                <span
                                    class="text-[10px] font-bold uppercase tracking-wide max-sm:hidden text-amber-500">Categorías</span>
                                <span class="font-semibold text-gray-800">{{ $categoriaActual?->name }}</span>
                            </a>
                        @endif

                        @if ($categoria_id)
                            <i class="bi bi-chevron-right shrink-0 text-gray-300"></i>

                            {{-- PANTALLAS --}}
                            @if ($esPantallas)
                                <div
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-sky-500 py-1 pl-1.5 pr-3 shadow-sm">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-full bg-white/20 text-white"
                                    >
                                        <i class="bi bi-window-stack text-xs"></i>
                                    </span>
                                    <span
                                        class="text-[10px] font-bold uppercase tracking-wide max-sm:hidden text-white">Pantallas</span>
                                    <span class="font-semibold text-white">—</span>
                                </div>
                            @else
                                <a
                                    href="{{ route('datos.rolesypermisos.index', ['rol' => $rol, 'modulo_id' => $modulo_id, 'categoria' => $categoria_id]) }}"
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-sky-50 py-1 pl-1.5 pr-3 transition-colors hover:bg-sky-100"
                                >
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-full bg-sky-100 text-sky-600"
                                    >
                                        <i class="bi bi-window-stack text-xs"></i>
                                    </span>
                                    <span
                                        class="text-[10px] font-bold uppercase tracking-wide max-sm:hidden text-sky-500">Pantallas</span>
                                    <span class="font-semibold text-gray-800">{{ $pantallaActual?->name }}</span>
                                </a>
                            @endif

                            @if ($pantalla)
                                <i class="bi bi-chevron-right shrink-0 text-gray-300"></i>

                                {{-- PERMISOS --}}
                                <div
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-500 py-1 pl-1.5 pr-3 shadow-sm">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-full bg-white/20 text-white"
                                    >
                                        <i class="bi bi-shield-check text-xs"></i>
                                    </span>
                                    <span
                                        class="text-[10px] font-bold uppercase tracking-wide max-sm:hidden text-white">Permisos</span>
                                    <span class="font-semibold text-white">—</span>
                                </div>
                            @endif
                        @endif
                    @endif
                </nav>

                {{-- Acciones dinámicas por nivel --}}
                <div class="flex flex-wrap items-center gap-2 lg:shrink-0 lg:flex-nowrap lg:justify-end">
                    {{-- Selector de rol compacto --}}
                    <form
                        action="{{ route('datos.rolesypermisos.index') }}"
                        method="GET"
                        class="relative min-w-0 flex-1 sm:flex-none"
                    >
                        <span
                            class="pointer-events-none absolute left-2.5 top-1/2 inline-flex -translate-y-1/2 items-center text-gray-400"
                        >
                            <i class="bi bi-person-gear text-xs"></i>
                        </span>
                        <select
                            name="rol"
                            onchange="this.form.requestSubmit()"
                            title="Seleccionar rol"
                            class="h-8 w-full cursor-pointer appearance-none truncate rounded-full border border-gray-200 bg-white py-1 pl-8 pr-8 text-xs font-semibold text-gray-600 shadow-sm focus:border-indigo-400 focus:outline-none focus:ring-4 focus:ring-indigo-100"
                        >
                            <option value="">Rol: Todos</option>
                            {{-- Dentro de un módulo el controlador ya filtró: roles del módulo + generales (sin módulo) --}}
                            @php
                                $gruposRoles = $modulo_id
                                    ? collect([
                                        'Roles del módulo' => $roles->where('modulo_id', $modulo_id),
                                        'Generales' => $roles->whereNull('modulo_id'),
                                        'Otro módulo' => $roles->whereNotNull('modulo_id')->where('modulo_id', '!=', $modulo_id),
                                    ])->filter(fn ($g) => $g->isNotEmpty())
                                    : collect(['' => $roles]);
                            @endphp
                            @foreach ($gruposRoles as $grupo => $rolesGrupo)
                                @if ($grupo !== '' && $gruposRoles->count() > 1)
                                    <optgroup label="{{ $grupo }}">
                                @endif
                                @foreach ($rolesGrupo as $rolitem)
                                    <option
                                        value="{{ $rolitem->id }}"
                                        {{ $rolitem->id == $rol ? 'selected' : '' }}
                                    >
                                        {{ $rolitem->name }}
                                    </option>
                                @endforeach
                                @if ($grupo !== '' && $gruposRoles->count() > 1)
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>
                        <input
                            type="hidden"
                            name="modulo_id"
                            value="{{ $modulo_id }}"
                        >
                        <input
                            type="hidden"
                            name="categoria"
                            value="{{ $categoria_id }}"
                        >
                        <input
                            type="hidden"
                            name="pantalla"
                            value="{{ $pantalla }}"
                        >
                    </form>

                    {{-- Toggle del árbol de permisos del rol --}}
                    <div class="flex items-center gap-1 rounded-full border border-gray-200 bg-gray-50 p-1">
                        <button
                            type="button"
                            @click="toggleArbol()"
                            :class="arbolVisible ? 'bg-white text-gray-800 shadow-sm' :
                                'text-gray-400 hover:text-gray-600'"
                            class="inline-flex h-7 w-7 items-center justify-center rounded-full transition-colors"
                            title="Mostrar u ocultar permisos del rol"
                        >
                            <i class="bi bi-diagram-3 text-sm"></i>
                        </button>
                    </div>

                    {{-- Toggle Lista / Cuadrícula (solo listas de ítems) --}}
                    @if (!$esEventos)
                        <div class="flex items-center gap-1 rounded-full border border-gray-200 bg-gray-50 p-1">
                            <button
                                type="button"
                                @click="setVista('lista')"
                                :class="vista === 'lista' ? 'bg-white text-gray-800 shadow-sm' :
                                    'text-gray-400 hover:text-gray-600'"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-full transition-colors"
                                title="Vista lista"
                            >
                                <i class="bi bi-list-ul text-sm"></i>
                            </button>
                            <button
                                type="button"
                                @click="setVista('cuadricula')"
                                :class="vista === 'cuadricula' ? 'bg-white text-gray-800 shadow-sm' :
                                    'text-gray-400 hover:text-gray-600'"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-full transition-colors"
                                title="Vista cuadrícula"
                            >
                                <i class="bi bi-grid-3x3-gap text-sm"></i>
                            </button>
                        </div>

                        {{-- Orden alfabético (mantiene el orden actual al desactivar) --}}
                        <div class="flex items-center gap-1 rounded-full border border-gray-200 bg-gray-50 p-1">
                            <button
                                type="button"
                                @click="setOrdenAlfabetico(!ordenAlfabetico)"
                                :class="ordenAlfabetico ? 'bg-white text-gray-800 shadow-sm' :
                                    'text-gray-400 hover:text-gray-600'"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-full transition-colors"
                                :title="ordenAlfabetico ? 'Volver al orden actual' : 'Ordenar alfabéticamente (A-Z)'"
                            >
                                <i class="bi bi-sort-alpha-down text-sm"></i>
                            </button>
                        </div>
                    @endif

                    @if ($esModulos)
                        @if (in_array('datos.modulos.index', $userPermissions->toArray()))
                            <a
                                href="{{ route('datos.modulos.index') }}"
                                target="_blank"
                                title="Ver todos los módulos"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition-colors hover:bg-gray-50 hover:text-gray-700"
                            >
                                <i class="bi bi-box-arrow-up-right text-sm"></i>
                            </a>
                        @endif
                        @if (in_array('datos.modulos.create', $userPermissions->toArray()))
                            <button
                                type="button"
                                data-modal-toggle="modalCrearModulo"
                                class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-indigo-600"
                            >
                                <i class="bi bi-plus-lg"></i>
                                <span class="max-sm:hidden">Nuevo módulo</span>
                            </button>
                        @endif
                    @elseif ($esCategorias)
                        @if (in_array('datos.categorytypepermissions.index', $userPermissions->toArray()))
                            <a
                                href="{{ route('datos.categorytypepermissions.index') }}"
                                target="_blank"
                                title="Ver todas las categorías"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition-colors hover:bg-gray-50 hover:text-gray-700"
                            >
                                <i class="bi bi-box-arrow-up-right text-sm"></i>
                            </a>
                        @endif
                        @if (in_array('datos.categorytypepermissions.create', $userPermissions->toArray()))
                            <button
                                type="button"
                                data-modal-toggle="modalCrearCategoria"
                                class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-indigo-600"
                            >
                                <i class="bi bi-plus-lg"></i>
                                <span class="max-sm:hidden">Nueva categoría</span>
                            </button>
                        @endif
                    @elseif ($esPantallas)
                        @if (in_array('datos.typepermissions.index', $userPermissions->toArray()))
                            <a
                                href="{{ route('datos.typepermissions.index') }}"
                                target="_blank"
                                title="Ver todas las pantallas"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition-colors hover:bg-gray-50 hover:text-gray-700"
                            >
                                <i class="bi bi-box-arrow-up-right text-sm"></i>
                            </a>
                        @endif
                        @if (in_array('datos.typepermissions.create', $userPermissions->toArray()))
                            <button
                                type="button"
                                data-modal-toggle="modalCrearPantalla"
                                class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-indigo-600"
                            >
                                <i class="bi bi-plus-lg"></i>
                                <span class="max-sm:hidden">Nueva pantalla</span>
                            </button>
                        @endif
                    @elseif ($esEventos)
                        @if (in_array('datos.permissions.index', $userPermissions->toArray()))
                            <a
                                href="{{ route('datos.permissions.index') }}"
                                target="_blank"
                                title="Ver todos los permisos"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition-colors hover:bg-gray-50 hover:text-gray-700"
                            >
                                <i class="bi bi-box-arrow-up-right text-sm"></i>
                            </a>
                        @endif
                        @if (in_array('datos.permissions.create', $userPermissions->toArray()))
                            <button
                                type="button"
                                data-modal-toggle="modalCrearEvento"
                                class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-indigo-600"
                            >
                                <i class="bi bi-plus-lg"></i>
                                <span class="max-sm:hidden">Nuevo permiso</span>
                            </button>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Contenido + árbol de permisos --}}
            <div class="relative flex min-h-0 flex-1">
                {{-- Celular/tablet: fondo detrás del árbol; al tocarlo se cierra --}}
                <div
                    x-show="arbolVisible"
                    x-cloak
                    x-transition.opacity
                    @click="cerrarArbol()"
                    class="absolute inset-0 z-10 bg-gray-900/30 lg:hidden"
                    aria-hidden="true"
                ></div>
                <div class="rp-contenido flex-1 overflow-y-auto p-4">
                    @if ($esModulos)
                        @include('core::rolesypermisos._step-modulos', [
                            'rol' => $rol,
                            'modulos_loc' => $modulos_loc,
                            'modulo_id' => $modulo_id,
                        ])
                    @elseif ($esCategorias)
                        @include('core::rolesypermisos._step-categorias', [
                            'rol' => $rol,
                            'modulo_id' => $modulo_id,
                            'categorias' => $categorias ?? [],
                            'categoria_id' => $categoria_id,
                        ])
                    @elseif ($esPantallas)
                        @include('core::rolesypermisos._step-pantallas', [
                            'rol' => $rol,
                            'modulo_id' => $modulo_id,
                            'categoria_id' => $categoria_id,
                            'pantallas' => $pantallas ?? [],
                            'pantalla' => $pantalla,
                        ])
                    @elseif ($esEventos)
                        @include('core::rolesypermisos._step-eventos', [
                            'rol' => $rol,
                            'modulo_id' => $modulo_id,
                            'categoria_id' => $categoria_id,
                            'pantalla' => $pantalla,
                            'roles' => $roles,
                            'permisosAsignados' => $permisosAsignados ?? collect(),
                            'permisosNoAsignados' => $permisosNoAsignados ?? collect(),
                        ])
                    @endif
                </div>

                @include('core::rolesypermisos._arbol-permisos', [
                    'todosLosPermisos' => $todosLosPermisos,
                    'rol' => $rol,
                ])
            </div>
        </div>
    </x-catalogo.pagina>

    {{-- Modales globales --}}
    @include('core::rolesypermisos._modal-confirmar-eliminar', [
        'id' => 'modalConfirmarEliminar',
        'itemName' => 'Elemento',
        'nombreId' => 'nombreEliminar',
        'confirmarFunction' => 'confirmarEliminacion(event)',
        'cerrarFunction' => 'cerrarModalEliminar()',
    ])

    <script>
        // Menos de 1024px (lg): el árbol de permisos se muestra como panel sobre el contenido
        function pantallaChica() {
            return window.matchMedia('(max-width: 1023px)').matches;
        }

        function exploradorVista() {
            return {
                // Cuadrícula por defecto. La clave cambió (antes 'explorador.vista') para que todos arranquen en
                // cuadrícula una vez; después se recuerda lo que cada quien elija.
                vista: localStorage.getItem('explorador.vista.v2') || 'cuadricula',
                // Celular/tablet: el árbol arranca cerrado (se abre como panel encima del contenido).
                // Escritorio: columna lateral y se recuerda si se dejó abierto o cerrado.
                arbolVisible: !pantallaChica() && localStorage.getItem('explorador.arbol') !== '0',
                ordenAlfabetico: localStorage.getItem('explorador.orden') === 'az',
                setVista(v) {
                    this.vista = v;
                    localStorage.setItem('explorador.vista.v2', v);
                },
                toggleArbol() {
                    this.arbolVisible = !this.arbolVisible;
                    if (!pantallaChica()) localStorage.setItem('explorador.arbol', this.arbolVisible ? '1' : '0');
                },
                cerrarArbol() {
                    if (this.arbolVisible) this.toggleArbol();
                },
                setOrdenAlfabetico(v) {
                    this.ordenAlfabetico = v;
                    localStorage.setItem('explorador.orden', v ? 'az' : 'actual');
                    aplicarOrdenAlfabetico(v);
                }
            };
        }

        // Contenedores que manejan listas de ítems (módulos, categorías y pantallas)
        function contenedoresDeListas() {
            return ['contenedor-modulos', 'contenedor-categorias', 'contenedor-pantallas']
                .map(id => document.getElementById(id))
                .filter(Boolean);
        }

        // Ordena los formularios hijos de un contenedor: A-Z o el orden actual (original)
        function ordenarAlfabeticamente(contenedor, activar) {
            const forms = Array.from(contenedor.children).filter(el => el.tagName === 'FORM');
            if (!forms.length) return;

            forms.forEach((form, index) => {
                if (!form.dataset.ordenOriginal) {
                    form.dataset.ordenOriginal = index;
                }
            });

            forms.sort((a, b) => {
                if (!activar) {
                    return (parseInt(a.dataset.ordenOriginal) || 0) - (parseInt(b.dataset.ordenOriginal) || 0);
                }

                const nameA = (a.querySelector('.explorer-name')?.textContent || '').trim().toLowerCase();
                const nameB = (b.querySelector('.explorer-name')?.textContent || '').trim().toLowerCase();

                return nameA.localeCompare(nameB, 'es', {
                    sensitivity: 'base'
                });
            });

            forms.forEach(form => contenedor.appendChild(form));
        }

        function aplicarOrdenAlfabetico(activar) {
            window.ordenAlfabeticoActivo = !!activar;
            contenedoresDeListas().forEach(contenedor => ordenarAlfabeticamente(contenedor, !!activar));
        }

        function reordenarElementos(contenedorId, formClass, dataPrefix) {
            const contenedor = document.getElementById(contenedorId);
            if (!contenedor) return;

            const forms = Array.from(contenedor.querySelectorAll(`form.${formClass}`));

            forms.sort((a, b) => {
                const ordenA = parseInt(a.querySelector(`[data-${dataPrefix}-orden]`)?.dataset[
                    `${dataPrefix}Orden`]) || 0;
                const ordenB = parseInt(b.querySelector(`[data-${dataPrefix}-orden]`)?.dataset[
                    `${dataPrefix}Orden`]) || 0;
                return ordenA - ordenB;
            });

            forms.forEach(form => {
                contenedor.appendChild(form);
            });

            // Si el orden alfabético está activo, se respeta tras reordenar por 'orden'
            if (window.ordenAlfabeticoActivo) {
                ordenarAlfabeticamente(contenedor, true);
            }
        }
    </script>

    <script>
        // Color de cada botón (módulo, categoría o pantalla) = el color de su ícono, en la variable --c que usa
        // .explorer-grid (cuadrícula) y .explorer-list (lista). Se vuelve a calcular si se agregan o editan ítems sin recargar.
        function pintarExplorador(raiz) {
            raiz.querySelectorAll('.explorer-item').forEach(item => {
                const icono = item.querySelector('.explorer-icon i') || item.querySelector('.explorer-icon');
                if (icono) item.style.setProperty('--c', getComputedStyle(icono).color);
            });
        }

        function prepararColores() {
            ['contenedor-modulos', 'contenedor-categorias', 'contenedor-pantallas'].forEach(id => {
                const contenedor = document.getElementById(id);
                if (!contenedor) return;
                pintarExplorador(contenedor);
                new MutationObserver(() => pintarExplorador(contenedor))
                    .observe(contenedor, { childList: true, subtree: true, attributeFilter: ['style', 'class'] });
            });
        }

        document.addEventListener('DOMContentLoaded', prepararColores);

        // ===== Navegación sin recargar =====
        // Módulos, categorías, pantallas, la ruta, el rol y Atrás/Adelante piden la misma página por fetch y solo se
        // reemplaza el contenido de #explorador-rp. Los scripts de cada nivel (<script data-rp-paso>) se vuelven a
        // ejecutar dentro de un bloque { } para que sus let/const no choquen con los de la carga anterior; sus
        // funciones siguen siendo globales (las usan los onclick / oncontextmenu). Si algo falla, navegación normal.
        (function () {
            const base = @js(route('datos.rolesypermisos.index'));
            let peticion = null;

            const raiz = () => document.getElementById('explorador-rp');
            const esDelExplorador = url => url.split('?')[0].split('#')[0] === base;

            // Modales x-modal-ajax del nivel nuevo: misma configuración que el componente, y sus botones data-modal-toggle
            function prepararModales(contenedor) {
                window.modalesAjaxInstancias = window.modalesAjaxInstancias || {};
                contenedor.querySelectorAll('.modal-ajax-generico').forEach(modalEl => {
                    if (typeof Modal === 'undefined') return;
                    window.modalesAjaxInstancias[modalEl.id] = new Modal(modalEl, {
                        placement: 'center',
                        backdrop: 'dynamic',
                        backdropClasses: 'bg-gray-900/75 fixed inset-0 z-40',
                        closable: true,
                        onHide: () => document.activeElement?.blur(),
                    }, { id: modalEl.id, override: true });
                });
                contenedor.querySelectorAll('[data-modal-toggle]').forEach(boton => {
                    boton.addEventListener('click', e => {
                        e.preventDefault();
                        window.modalesAjaxInstancias[boton.dataset.modalToggle]?.toggle();
                    });
                });
            }

            async function cargar(url, { historial = true } = {}) {
                const r = raiz();
                if (!r) return;
                peticion?.abort();
                peticion = new AbortController();
                r.classList.add('rp-cargando');
                r.setAttribute('aria-busy', 'true');

                try {
                    const resp = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        signal: peticion.signal,
                    });
                    // Sesión vencida u otra página (p. ej. login): navegación normal
                    if (!resp.ok || !esDelExplorador(resp.url)) throw new Error('respuesta ' + resp.status);

                    const doc = new DOMParser().parseFromString(await resp.text(), 'text/html');
                    const nuevo = doc.getElementById('explorador-rp');
                    if (!nuevo) throw new Error('sin explorador');

                    r.innerHTML = nuevo.innerHTML;

                    doc.querySelectorAll('script[data-rp-paso]').forEach(viejo => {
                        const script = document.createElement('script');
                        script.textContent = '{\n' + viejo.textContent + '\n}';
                        document.body.appendChild(script);
                        script.remove();
                    });

                    prepararModales(r);
                    prepararColores();
                    aplicarOrdenAlfabetico(localStorage.getItem('explorador.orden') === 'az');

                    if (historial) history.pushState({ rp: true }, '', resp.url);
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    console.warn('Roles y permisos: se recarga la página', error);
                    window.location.href = url;
                } finally {
                    r.classList.remove('rp-cargando');
                    r.removeAttribute('aria-busy');
                }
            }

            // Asignar / quitar un permiso: POST por fetch y se vuelve a pintar el nivel actual (listas, contadores y árbol)
            async function guardarPermiso(form) {
                const r = raiz();
                r?.classList.add('rp-cargando');
                try {
                    const resp = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: new FormData(form),
                        credentials: 'same-origin',
                    });
                    const datos = await resp.json().catch(() => ({}));
                    if (!resp.ok || datos.success === false) throw new Error(datos.message || 'No se pudo guardar el permiso.');
                    await cargar(window.location.href, { historial: false });
                    showAlert('success', datos.message || 'Permiso actualizado.');
                } catch (error) {
                    r?.classList.remove('rp-cargando');
                    showAlert('error', error.message || 'No se pudo guardar el permiso.');
                }
            }

            document.addEventListener('submit', e => {
                const form = e.target;
                if (!(form instanceof HTMLFormElement) || !form.closest('#explorador-rp')) return;

                if (form.matches('.permisos-lote-form')) {
                    e.preventDefault();
                    if (form.querySelector('input[data-permiso]:checked')) guardarPermiso(form);
                    return;
                }

                const accion = new URL(form.getAttribute('action') || '', location.href).href;
                if ((form.getAttribute('method') || 'get').toLowerCase() !== 'get' || !esDelExplorador(accion)) return;
                e.preventDefault();
                const parametros = new URLSearchParams(new FormData(form));
                // Sin parámetros vacíos (?rol=&modulo_id=8 queda ?modulo_id=8)
                [...parametros.keys()].forEach(k => { if (!parametros.get(k)) parametros.delete(k); });
                const consulta = parametros.toString();
                cargar(base + (consulta ? '?' + consulta : ''));
            });

            document.addEventListener('click', e => {
                const enlace = e.target.closest('#explorador-rp a[href]');
                if (!enlace || enlace.target || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
                if (!esDelExplorador(enlace.href)) return;
                e.preventDefault();
                cargar(enlace.href);
            });

            // Para los scripts de cada nivel (p. ej. después de crear o eliminar un permiso)
            window.rpRecargar = () => cargar(window.location.href, { historial: false });

            history.replaceState({ rp: true }, '', location.href);
            window.addEventListener('popstate', e => {
                if (e.state?.rp) cargar(location.href, { historial: false });
            });
        })();

        // Columna de permisos (asignados / disponibles) con selección múltiple: clic, Shift+clic (rango) y "Seleccionar todos"
        function listaPermisos() {
            return {
                sel: 0,
                total: 0,
                ultimo: null,
                init() {
                    this.contar();
                },
                cajas() {
                    return [...this.$root.querySelectorAll('input[data-permiso]')];
                },
                contar() {
                    const cajas = this.cajas();
                    this.total = cajas.length;
                    this.sel = cajas.filter(c => c.checked).length;
                },
                marcar(e) {
                    const cajas = this.cajas();
                    const i = cajas.indexOf(e.target);
                    if (e.shiftKey && this.ultimo !== null && this.ultimo !== i) {
                        const [desde, hasta] = [Math.min(i, this.ultimo), Math.max(i, this.ultimo)];
                        cajas.slice(desde, hasta + 1).forEach(c => (c.checked = e.target.checked));
                    }
                    this.ultimo = i;
                    this.contar();
                },
                todos(marcar) {
                    this.cajas().forEach(c => (c.checked = marcar));
                    this.ultimo = null;
                    this.contar();
                },
            };
        }
    </script>

    <style>
        /* Mientras carga otro nivel: el contenido se atenúa y no se puede volver a hacer clic */
        #explorador-rp .rp-contenido { transition: opacity .15s; }
        #explorador-rp.rp-cargando .rp-contenido { opacity: .5; pointer-events: none; cursor: progress; }

        /* Cuadrícula: botones como las tarjetas de pantalla del home (tinte, barra lateral y borde del color del ítem) */
        .explorer-grid .explorer-item {
            position: relative;
            overflow: hidden;
            border: 1px solid rgb(203 213 225 / 0.8);
            background: #fff;
            background: linear-gradient(135deg, color-mix(in srgb, var(--c, #5850ec) 9%, #fff) 0%, #fff 60%);
            box-shadow: 0 1px 3px rgb(15 23 42 / 0.12);
            padding-left: 1rem;
        }

        .explorer-grid .explorer-item::before {
            content: '';
            position: absolute;
            inset: 0 auto 0 0;
            width: 4px;
            background: var(--c, #5850ec);
            opacity: 0.55;
            transition: opacity 0.15s;
        }

        .explorer-grid .explorer-item:hover {
            transform: translateY(-2px);
            border-color: color-mix(in srgb, var(--c, #5850ec) 35%, #fff);
            box-shadow: 0 4px 10px rgb(15 23 42 / 0.12);
        }

        .explorer-grid .explorer-item:hover::before {
            opacity: 1;
        }

        .explorer-grid .explorer-icon {
            box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--c, #5850ec) 30%, transparent);
        }

        /* Ítem abierto (el que trae bg-indigo-50): borde y anillo de su color */
        .explorer-grid .explorer-item.bg-indigo-50 {
            border-color: var(--c, #5850ec);
            box-shadow: 0 0 0 2px color-mix(in srgb, var(--c, #5850ec) 25%, transparent);
        }

        .explorer-grid .explorer-item.bg-indigo-50::before {
            opacity: 1;
        }

        /* Lista: el mismo color del ítem, más discreto (tinte a la izquierda, barra y borde al pasar el mouse) */
        .explorer-list .explorer-item {
            position: relative;
            overflow: hidden;
            border: 1px solid rgb(226 232 240);
            background: #fff;
            background: linear-gradient(90deg, color-mix(in srgb, var(--c, #5850ec) 8%, #fff) 0%, #fff 45%);
            padding-left: 1rem;
        }

        .explorer-list .explorer-item::before {
            content: '';
            position: absolute;
            inset: 0 auto 0 0;
            width: 3px;
            background: var(--c, #5850ec);
            opacity: 0.5;
            transition: opacity 0.15s;
        }

        .explorer-list .explorer-item:hover {
            border-color: color-mix(in srgb, var(--c, #5850ec) 35%, #fff);
            background: linear-gradient(90deg, color-mix(in srgb, var(--c, #5850ec) 14%, #fff) 0%, #fff 60%);
            box-shadow: 0 2px 6px rgb(15 23 42 / 0.08);
        }

        .explorer-list .explorer-item:hover::before,
        .explorer-list .explorer-item.bg-indigo-50::before {
            opacity: 1;
        }

        .explorer-list .explorer-item:hover .explorer-chevron {
            color: var(--c, #5850ec);
        }

        .explorer-list .explorer-item.bg-indigo-50 {
            border-color: var(--c, #5850ec);
            background: linear-gradient(90deg, color-mix(in srgb, var(--c, #5850ec) 16%, #fff) 0%, #fff 70%);
            box-shadow: 0 0 0 2px color-mix(in srgb, var(--c, #5850ec) 20%, transparent);
        }

        .vista-cuadricula .explorer-item {
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 1.25rem 0.75rem;
            text-align: center;
            aspect-ratio: 1;
        }

        .vista-cuadricula .explorer-icon {
            width: 4.5rem;
            height: 4.5rem;
            flex: none;
            border-radius: 1rem;
            position: relative;
        }

        .vista-cuadricula .explorer-icon i {
            font-size: 2.2rem;
            line-height: 1;
        }

        .vista-cuadricula .explorer-orden {
            display: flex;
            height: 1.35rem;
            min-width: 1.35rem;
            padding: 0 0.4rem;
            font-size: 0.72rem;
            right: 0.4rem;
            top: 0.4rem;
        }

        .vista-cuadricula .explorer-name {
            width: 100%;
            text-align: center;
            white-space: normal;
            overflow-wrap: break-word;
        }

        .vista-cuadricula .explorer-route,
        .vista-cuadricula .explorer-chevron {
            display: none;
        }
    </style>
</x-app-module-layout>
