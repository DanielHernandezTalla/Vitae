@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();

    // Filtros aplicados, para mostrarlos como chips sobre la tabla
    $chips = [
        request('modulo_id') ? 'Módulo: ' . ($modulos_loc->firstWhere('id', request('modulo_id'))->name ?? request('modulo_id')) : null,
        request('name') ? 'Búsqueda: ' . request('name') : null,
    ];
@endphp

<x-app-module-layout title="Categorías">
    <x-catalogo.pagina
        titulo="Categorías"
        :boton="[
            'name' => 'Agregar categoría',
            'modal' => 'modalCrearCategoria',
            'permission' => 'datos.categorytypepermissions.create',
            'color' => 'primary',
            'icon' => 'collection',
        ]"
    >
        <x-catalogo.filtros action="{{ route('datos.categorytypepermissions.index') }}" subtitulo="Filtra las categorías por módulo o nombre">
            <x-form.group>
                <x-form.select
                    name="modulo_id"
                    label="Módulo"
                    icon="box"
                    placeholder="Todos"
                    :options="$modulos_loc->pluck('name', 'id')->toArray()"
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

        <x-catalogo.listado titulo="Categorías" icono="bi-collection" :chips="$chips">
            <div class="dsh-table-wrap rounded-xl">
                <table class="dsh-table">
                    <thead>
                        <tr>
                            <th>Id</th>
                            <th>Categoría</th>
                            <th>Módulo</th>
                            <th>Ruta</th>
                            <th>Orden</th>
                            <th>Icono</th>
                            <th>Color</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($type_permissions as $type)
                            <tr class="transition-colors hover:bg-indigo-50/50">
                                <td>
                                    <span class="text-sm font-medium text-gray-500">{{ $type->id }}</span>
                                </td>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                            <i class="bi {{ $type->icono ?: 'bi-collection' }}"></i>
                                        </span>
                                        <span class="text-sm font-semibold text-gray-800">{{ $type->name }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if ($type->modulo_name)
                                        <span class="dsh-badge dsh-badge-indigo">{{ $type->modulo_name }}</span>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin módulo</span>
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
                                    @if (!empty($type->icono))
                                        <span class="dsh-badge dsh-badge-indigo">
                                            <i class="bi {{ $type->icono }}"></i>
                                            {{ $type->icono }}
                                        </span>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin icono</span>
                                    @endif
                                </td>
                                <td>
                                    @if (!empty($type->color))
                                        <div class="flex items-center gap-2">
                                            <span class="inline-block h-5 w-5 rounded-full border border-white shadow-sm ring-1 ring-gray-200 {{ str_starts_with($type->color, '#') ? '' : 'bg-' . $type->color . '-500' }}" @if (str_starts_with($type->color, '#')) style="background: {{ $type->color }}" @endif></span>
                                            <span class="dsh-badge dsh-badge-gray">{{ $type->color }}</span>
                                        </div>
                                    @else
                                        <span class="dsh-badge dsh-badge-gray">Sin color</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="dsh-flex dsh-gap-2">
                                        @if (in_array('datos.categorytypepermissions.update', $permissions->toArray()))
                                            <button
                                                type="button"
                                                class="dsh-btn dsh-btn-edit"
                                                data-abrir-modal="modalEditarCategoria{{ $type->id }}"
                                                title="Editar categoría"
                                            >
                                                <i class="bi bi-pencil"></i>
                                                <span>Editar</span>
                                            </button>
                                        @endif

                                        <x-tablas.delete-row
                                            id="{{ $type->id }}"
                                            route='datos.categorytypepermissions.destroy'
                                            :label="'Categoría: ' . $type->name . ($type->modulo_name ? ' (' . $type->modulo_name . ')' : '')"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-tablas.empty-data
                                :colspan="8"
                                icon="collection"
                                title="No hay categorías"
                                message="No se encontraron categorías registradas"
                            />
                        @endforelse
                    </tbody>
                </table>
                <x-tablas.paginate :data="$type_permissions" />
            </div>
        </x-catalogo.listado>
    </x-catalogo.pagina>

    @include('core::categorytypepermisos.modalcreate')
    {{-- Modales de las filas: se refrescan junto con la tabla (catalogo-ajax.js) --}}
    <x-catalogo.modales>
        @foreach ($type_permissions as $type_permission)
            @include('core::categorytypepermisos.modal[id]')
        @endforeach
    </x-catalogo.modales>
</x-app-module-layout>
