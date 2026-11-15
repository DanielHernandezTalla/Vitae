@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();

    // Filtros aplicados, para mostrarlos como chips sobre la tabla
    $chips = [request('name') ? 'Búsqueda: ' . request('name') : null];
@endphp

<x-app-module-layout title="Catálogo Sistemas">
    <x-catalogo.pagina
        titulo="Catálogo de Sistemas"
        :boton="[
            'name' => 'Agregar sistema',
            'modal' => 'modalCrearSistema',
            'permission' => 'datos.sistemas.create',
            'color' => 'primary',
            'icon' => 'hdd-network',
        ]"
    >
        <x-catalogo.filtros action="{{ route('datos.sistemas.index') }}" subtitulo="Busca un sistema por nombre">
            <x-form.group>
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

        <x-catalogo.listado titulo="Sistemas" icono="bi-hdd-network" :chips="$chips">
            <div class="dsh-table-wrap rounded-xl">
                <table class="dsh-table">
                    <thead>
                        <tr>
                            <th>Id</th>
                            <th>Sistema</th>
                            <th>Base de datos</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sistemas as $item)
                            <tr>
                                <td class="text-sm font-medium text-gray-500">{{ $item->id }}</td>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                            <i class="bi bi-hdd-network"></i>
                                        </span>
                                        <span class="text-sm font-semibold text-gray-800">{{ $item->name }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-medium text-slate-700">{{ $item->db_name }}</span>
                                </td>
                                <td>
                                    <div class="dsh-flex dsh-gap-2">
                                        @if (in_array('datos.sistemas.update', $permissions->toArray()))
                                            <button
                                                type="button"
                                                class="dsh-btn dsh-btn-edit"
                                                data-abrir-modal="modalEditarSistema{{ $item->id }}"
                                                title="Editar"
                                            >
                                                <i class="bi bi-pencil"></i>
                                                <span>Editar</span>
                                            </button>
                                        @endif

                                        <x-tablas.delete-row
                                            id="{{ $item->id }}"
                                            route='datos.sistemas.destroy'
                                            :label="'Sistema: ' . $item->name . ' (' . $item->db_name . ')'"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-tablas.empty-data
                                :colspan="4"
                                icon="hdd-network"
                                title="No hay sistemas"
                                message="No se encontraron sistemas registrados"
                            />
                        @endforelse
                    </tbody>
                </table>
                <x-tablas.paginate :data="$sistemas" />
            </div>
        </x-catalogo.listado>
    </x-catalogo.pagina>

    @include('core::sistemas.modalcreate')
    {{-- Modales de las filas: se refrescan junto con la tabla (catalogo-ajax.js) --}}
    <x-catalogo.modales>
        @foreach ($sistemas as $sistema)
            @include('core::sistemas.modal[id]')
        @endforeach
    </x-catalogo.modales>
</x-app-module-layout>
