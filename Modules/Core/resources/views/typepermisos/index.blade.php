@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();

    // Paleta (fondo -100 / texto -600) para los colores guardados en BD
    $colores = [
        'slate' => ['#f1f5f9', '#475569'],
        'gray' => ['#f3f4f6', '#4b5563'],
        'zinc' => ['#f4f4f5', '#52525b'],
        'neutral' => ['#f5f5f5', '#525252'],
        'stone' => ['#f5f5f4', '#57534e'],
        'red' => ['#fee2e2', '#dc2626'],
        'orange' => ['#ffedd5', '#ea580c'],
        'amber' => ['#fef3c7', '#d97706'],
        'yellow' => ['#fef9c3', '#ca8a04'],
        'lime' => ['#ecfccb', '#65a30d'],
        'green' => ['#dcfce7', '#16a34a'],
        'emerald' => ['#d1fae5', '#059669'],
        'teal' => ['#ccfbf1', '#0d9488'],
        'cyan' => ['#cffafe', '#0891b2'],
        'sky' => ['#e0f2fe', '#0284c7'],
        'blue' => ['#dbeafe', '#2563eb'],
        'indigo' => ['#e0e7ff', '#4f46e5'],
        'violet' => ['#ede9fe', '#7c3aed'],
        'purple' => ['#f3e8ff', '#9333ea'],
        'fuchsia' => ['#fae8ff', '#c026d3'],
        'pink' => ['#fce7f3', '#db2777'],
        'rose' => ['#ffe4e6', '#e11d48'],
        'brown' => ['#f5ebe0', '#8d5524'],
    ];

    // Filtros aplicados, para mostrarlos como chips sobre la tabla
    $chips = [
        request('modulo_id') ? 'Módulo: ' . ($modulos_loc->firstWhere('id', request('modulo_id'))->name ?? request('modulo_id')) : null,
        request('categoria_id') ? 'Categoría: ' . ($categorias->firstWhere('id', request('categoria_id'))->name ?? request('categoria_id')) : null,
        request('name') ? 'Búsqueda: ' . request('name') : null,
    ];
@endphp

<x-app-module-layout title="Pantallas">
    <x-catalogo.pagina
        titulo="Pantallas"
        :boton="[
            'name' => 'Agregar pantalla',
            'modal' => 'modalCrearPantalla',
            'permission' => 'datos.typepermissions.create',
            'color' => 'primary',
            'icon' => 'window-stack',
        ]"
    >
        <x-catalogo.filtros action="{{ route('datos.typepermissions.index') }}" subtitulo="Filtra las pantallas por módulo, categoría o nombre">
            <x-form.group>
                <x-form.select
                    name="modulo_id"
                    label="Módulo"
                    icon="box"
                    placeholder="Todos"
                    :options="$modulos_loc->pluck('name', 'id')->toArray()"
                    id="selectModulo"
                />
                <x-form.select
                    name="categoria_id"
                    label="Categoría"
                    icon="collection"
                    placeholder="Todas"
                    :options="$categorias->pluck('name', 'id')->toArray()"
                    id="selectCategoria"
                />
                <x-form.text
                    name="name"
                    label="Nombre"
                    icon="search"
                    placeholder="Buscar por nombre..."
                    autofocus
                />
                <x-form.submit
                    text="Buscar"
                    icon="funnel"
                />
                <x-form.clear />
            </x-form.group>
        </x-catalogo.filtros>

        <x-catalogo.listado titulo="Pantallas" icono="bi-window-stack" :chips="$chips">
            <div class="dsh-table-wrap rounded-xl">
                <table class="dsh-table">
                    <thead>
                        <tr>
                            <th>Id</th>
                            <th>Pantalla</th>
                            <th>Categoría</th>
                            <th>Ruta</th>
                            <th>Orden</th>
                            <th>Icono</th>
                            <th>Color</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($type_permissions as $type)
                            @php
                                $colorBase = explode('-', $type->color ?? 'indigo')[0];
                                [$bgColor, $textColor] = $colores[$colorBase] ?? $colores['indigo'];
                            @endphp
                            <tr class="transition-colors hover:bg-indigo-50/50">
                                <td>
                                    <span class="text-sm font-medium text-gray-500">{{ $type->id }}</span>
                                </td>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg"
                                            style="background-color: {{ $bgColor }}; color: {{ $textColor }};"
                                        >
                                            <i class="bi {{ $type->icon ?: 'bi-window-stack' }}"></i>
                                        </span>
                                        <span class="text-sm font-semibold text-gray-800">{{ $type->name }}</span>
                                    </div>
                                    @if (!empty($type->description))
                                        <p class="m-0 mt-0.5 truncate text-xs text-gray-500" title="{{ $type->description }}">
                                            {{ $type->description }}
                                        </p>
                                    @endif
                                </td>
                                <td>
                                    @if ($type->categoria)
                                        <span class="dsh-badge dsh-badge-blue">{{ $type->categoria }}</span>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin categoría</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="font-mono text-xs text-gray-600" title="{{ $type->route_name }}">
                                        {{ $type->route_name ?: 'Sin ruta' }}
                                    </span>
                                </td>
                                <td>
                                    @if (!empty($type->orden))
                                        <span class="dsh-badge dsh-badge-blue">{{ $type->orden }}</span>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin definir</span>
                                    @endif
                                </td>
                                <td>
                                    @if (!empty($type->icon))
                                        <span class="dsh-badge dsh-badge-indigo">
                                            <i class="bi {{ $type->icon }}"></i>
                                            {{ $type->icon }}
                                        </span>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin icono</span>
                                    @endif
                                </td>
                                <td>
                                    @if (!empty($type->color))
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="inline-block h-5 w-5 rounded-full border border-white shadow-sm ring-1 ring-gray-200"
                                                style="background-color: {{ $textColor }};"
                                            ></span>
                                            <span class="dsh-badge dsh-badge-gray" style="color: {{ $textColor }};">{{ $type->color }}</span>
                                        </div>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin color</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="dsh-flex dsh-gap-2">
                                        @if (in_array('datos.typepermissions.update', $permissions->toArray()))
                                            <button
                                                type="button"
                                                class="dsh-btn dsh-btn-edit"
                                                data-abrir-modal="modalEditarPantalla{{ $type->id }}"
                                                title="Editar pantalla"
                                            >
                                                <i class="bi bi-pencil"></i>
                                                <span>Editar</span>
                                            </button>
                                        @endif

                                        <x-tablas.delete-row
                                            id="{{ $type->id }}"
                                            route='datos.typepermissions.destroy'
                                            :label="'Pantalla: ' . $type->name . ($type->route_name ? ' (' . $type->route_name . ')' : '')"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-tablas.empty-data
                                :colspan="8"
                                icon="window-stack"
                                title="No hay pantallas"
                                message="No se encontraron pantallas registradas"
                            />
                        @endforelse
                    </tbody>
                </table>
                <x-tablas.paginate :data="$type_permissions" />
            </div>
        </x-catalogo.listado>
    </x-catalogo.pagina>

    @include('core::typepermisos.modalcreate')
    {{-- Modales de las filas: se refrescan junto con la tabla (catalogo-ajax.js) --}}
    <x-catalogo.modales>
        @foreach ($type_permissions as $type_permission)
            @include('core::typepermisos.modal[id]')
        @endforeach
    </x-catalogo.modales>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectModulo = document.getElementById('selectModulo');
            const selectCategoria = document.getElementById('selectCategoria');

            // Guardar todas las opciones originales de categorías
            const categoriasOriginales = selectCategoria.innerHTML;

            // Mapa de categorías por módulo (pasado desde PHP)
            const categoriasPorModulo = @json($categorias->groupBy('modulo_id')->map->pluck('name', 'id'));

            function filtrarCategorias() {
                const moduloId = selectModulo.value;

                // Restaurar todas las opciones
                selectCategoria.innerHTML = categoriasOriginales;

                if (moduloId) {
                    const categoriasFiltradas = categoriasPorModulo[moduloId] || {};

                    // Eliminar todas las opciones excepto la primera (Todas)
                    while (selectCategoria.options.length > 1) {
                        selectCategoria.remove(1);
                    }

                    // Agregar solo las categorías del módulo seleccionado
                    Object.entries(categoriasFiltradas).forEach(([id, nombre]) => {
                        const option = document.createElement('option');
                        option.value = id;
                        option.textContent = nombre;
                        selectCategoria.appendChild(option);
                    });
                }

                // Mantener la categoría seleccionada si existe
                const categoriaSeleccionada = '{{ request('categoria_id') }}';
                if (categoriaSeleccionada) {
                    selectCategoria.value = categoriaSeleccionada;
                }
            }

            selectModulo?.addEventListener('change', filtrarCategorias);

            // Ejecutar al cargar la página si hay módulo seleccionado
            filtrarCategorias();
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const categoriasPorModulo = @json($categorias->groupBy('modulo_id')->map->pluck('name', 'id'));

            document.querySelectorAll('[data-modal-modulo]').forEach(function(moduloSelect) {
                const categoriaSelect = document.getElementById(moduloSelect.dataset.target);
                if (!categoriaSelect) return;

                const opcionesOriginales = categoriaSelect.innerHTML;
                const placeholderOption = categoriaSelect.querySelector('option[value=""]');
                const placeholderHtml = placeholderOption
                    ? placeholderOption.outerHTML
                    : '<option value="">Elige una categoría</option>';

                function filtrarCategoriasModal() {
                    const moduloId = moduloSelect.value;
                    const seleccionada = categoriaSelect.dataset.selected || categoriaSelect.value;

                    if (!moduloId) {
                        categoriaSelect.innerHTML = opcionesOriginales;
                    } else {
                        categoriaSelect.innerHTML = placeholderHtml;
                        const categorias = categoriasPorModulo[moduloId] || {};
                        Object.entries(categorias).forEach(function([id, nombre]) {
                            const option = document.createElement('option');
                            option.value = id;
                            option.textContent = nombre;
                            categoriaSelect.appendChild(option);
                        });
                    }

                    if (seleccionada) {
                        categoriaSelect.value = seleccionada;
                    }
                }

                moduloSelect.addEventListener('change', function() {
                    categoriaSelect.dataset.selected = '';
                    filtrarCategoriasModal();
                });

                if (moduloSelect.value) {
                    filtrarCategoriasModal();
                }
            });
        });
    </script>
</x-app-module-layout>
