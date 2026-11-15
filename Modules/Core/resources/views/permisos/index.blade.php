@php
    use App\Helpers\PermissionHelper;
    $userPermissions = PermissionHelper::getUserPermissions();

    // Filtros aplicados, para mostrarlos como chips sobre la tabla
    $chips = [
        request('modulo_id') ? 'Módulo: ' . ($modulos_loc->firstWhere('id', request('modulo_id'))->name ?? request('modulo_id')) : null,
        request('categoria_id') ? 'Categoría: ' . ($categorias->firstWhere('id', request('categoria_id'))->name ?? request('categoria_id')) : null,
        request('type') ? 'Pantalla: ' . ($pantallas->firstWhere('id', request('type'))->name ?? request('type')) : null,
        request('name') ? 'Búsqueda: ' . request('name') : null,
    ];
@endphp

<x-app-module-layout title="Permisos">
    <x-catalogo.pagina
        titulo="Permisos"
        :boton="[
            'name' => 'Agregar permiso',
            'modal' => 'modalCrearEvento',
            'permission' => 'datos.permissions.create',
            'color' => 'primary',
            'icon' => 'calendar-event',
        ]"
    >
        <x-catalogo.filtros action="{{ route('datos.permissions.index') }}" subtitulo="Filtra los permisos por módulo, categoría, pantalla o nombre">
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
                <x-form.select
                    name="type"
                    label="Pantalla"
                    icon="window-stack"
                    placeholder="Elige una pantalla"
                    :options="$pantallas->pluck('name', 'id')->toArray()"
                    id="selectPantalla"
                />
                <x-form.text
                    name="name"
                    label="Buscar"
                    icon="search"
                    placeholder="Buscar..."
                    autofocus
                />
                <x-form.submit
                    text="Buscar"
                    icon="funnel"
                />
                <x-form.clear />
            </x-form.group>
        </x-catalogo.filtros>

        <x-catalogo.listado titulo="Permisos" icono="bi-calendar-event" :chips="$chips">
            <div class="dsh-table-wrap rounded-xl">
                <table class="dsh-table">
                    <thead>
                        <tr>
                            <th>Id</th>
                            <th>Módulo</th>
                            <th>Categoría</th>
                            <th>Pantalla</th>
                            <th>Nombre permiso</th>
                            <th>Ruta</th>
                            <th>Orden</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($permissions as $item)
                            <tr class="transition-colors hover:bg-indigo-50/50">
                                <td>
                                    <span class="text-sm font-medium text-gray-500">{{ $item->id }}</span>
                                </td>
                                <td>
                                    @if ($item->modulo)
                                        <span class="dsh-badge dsh-badge-indigo">{{ $item->modulo }}</span>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin módulo</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($item->categoria)
                                        <span class="dsh-badge dsh-badge-blue">{{ $item->categoria }}</span>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin categoría</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($item->type)
                                        <span class="dsh-badge dsh-badge-blue">{{ $item->type }}</span>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin pantalla</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                            <i class="bi bi-calendar-event"></i>
                                        </span>
                                        <span class="text-sm font-semibold text-gray-800">{{ $item->route_name }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="font-mono text-xs text-gray-600" title="{{ $item->name }}">
                                        {{ $item->name ?: 'Sin ruta' }}
                                    </span>
                                </td>
                                <td>
                                    @if (!empty($item->orden))
                                        <span class="dsh-badge dsh-badge-blue">{{ $item->orden }}</span>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin definir</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="dsh-flex dsh-gap-2">
                                        @if (in_array('datos.permissions.update', $userPermissions->toArray()))
                                            <button
                                                type="button"
                                                class="dsh-btn dsh-btn-edit"
                                                data-abrir-modal="modalEditarEvento{{ $item->id }}"
                                                title="Editar permiso"
                                            >
                                                <i class="bi bi-pencil"></i>
                                                <span>Editar</span>
                                            </button>
                                        @endif

                                        <x-tablas.delete-row
                                            id="{{ $item->id }}"
                                            route='datos.permissions.destroy'
                                            :label="'Permiso: ' . ($item->route_name ?: 'Sin nombre') . ' (' . $item->name . ')'"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-tablas.empty-data
                                :colspan="8"
                                icon="calendar-event"
                                title="No hay permisos"
                                message="No se encontraron permisos registrados"
                            />
                        @endforelse
                    </tbody>
                </table>
                <x-tablas.paginate :data="$permissions" />
            </div>
        </x-catalogo.listado>
    </x-catalogo.pagina>

    @include('core::permisos.modalcreate')
    {{-- Modales de las filas: se refrescan junto con la tabla (catalogo-ajax.js) --}}
    <x-catalogo.modales>
        @foreach ($permissions as $permission)
            @include('core::permisos.modal[id]')
        @endforeach
    </x-catalogo.modales>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectModulo = document.getElementById('selectModulo');
        const selectCategoria = document.getElementById('selectCategoria');
        const selectPantalla = document.getElementById('selectPantalla');

        const categoriasOriginales = selectCategoria.innerHTML;
        const pantallasOriginales = selectPantalla.innerHTML;

        const categoriasPorModulo = @json($categorias->groupBy('modulo_id'));
        const pantallasPorCategoria = @json($pantallas->groupBy('category_type_permissions_id'));

        function filtrarCategorias() {
            const moduloId = selectModulo.value;

            selectCategoria.innerHTML = categoriasOriginales;

            if (moduloId) {
                const categoriasFiltradas = categoriasPorModulo[moduloId] || [];

                while (selectCategoria.options.length > 1) {
                    selectCategoria.remove(1);
                }

                categoriasFiltradas.forEach(categoria => {
                    const option = document.createElement('option');
                    option.value = categoria.id;
                    option.textContent = categoria.name;
                    selectCategoria.appendChild(option);
                });
            }

            const categoriaSeleccionada = '{{ request('categoria_id') }}';
            if (categoriaSeleccionada) {
                selectCategoria.value = categoriaSeleccionada;
            }

            filtrarPantallas();
        }

        function filtrarPantallas() {
            const categoriaId = selectCategoria.value;

            selectPantalla.innerHTML = pantallasOriginales;

            if (categoriaId) {
                const pantallasFiltradas = pantallasPorCategoria[categoriaId] || [];

                while (selectPantalla.options.length > 1) {
                    selectPantalla.remove(1);
                }

                pantallasFiltradas.forEach(pantalla => {
                    const option = document.createElement('option');
                    option.value = pantalla.id;
                    option.textContent = pantalla.name;
                    selectPantalla.appendChild(option);
                });
            }

            const pantallaSeleccionada = '{{ request('type') }}';
            if (pantallaSeleccionada) {
                selectPantalla.value = pantallaSeleccionada;
            }
        }

        selectModulo?.addEventListener('change', filtrarCategorias);
        selectCategoria?.addEventListener('change', filtrarPantallas);

        filtrarCategorias();
    });
    </script>
</x-app-module-layout>
