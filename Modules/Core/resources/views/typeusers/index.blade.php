@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();

    // Filtros aplicados, para mostrarlos como chips sobre la tabla
    $chips = [request('name') ? 'Búsqueda: ' . request('name') : null];
@endphp

<x-app-module-layout title="Catálogo Tipos de usuario">
    <x-catalogo.pagina
        titulo="Catálogo de Tipos de usuario"
        :boton="[
            'name' => 'Agregar tipo de usuario',
            'modal' => 'modalCrearTipoUsuario',
            'permission' => 'datos.typeusers.store',
            'color' => 'primary',
            'icon' => 'person-badge',
        ]"
    >
        <x-catalogo.filtros action="{{ route('datos.typeusers.index') }}" subtitulo="Busca un tipo de usuario por nombre">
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

        <x-catalogo.listado titulo="Tipos de usuario" icono="bi-person-badge" :chips="$chips">
            <div class="dsh-table-wrap rounded-xl">
                <table class="dsh-table">
                    <thead>
                        <tr>
                            <th>Id</th>
                            <th>Tipo de usuario</th>
                            <th>Usuarios</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($type_users as $item)
                            <tr>
                                <td class="text-sm font-medium text-gray-500">{{ $item->id }}</td>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                            <i class="bi bi-person-badge"></i>
                                        </span>
                                        <span class="text-sm font-semibold text-gray-800">{{ $item->name }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="dsh-badge {{ $item->users_count > 0 ? 'dsh-badge-indigo' : 'dsh-badge-gray' }}">
                                        {{ $item->users_count }} {{ $item->users_count === 1 ? 'usuario' : 'usuarios' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="dsh-flex dsh-gap-2">
                                        @if (in_array('datos.typeusers.update', $permissions->toArray()))
                                            <button
                                                type="button"
                                                class="dsh-btn dsh-btn-edit"
                                                data-modal-toggle="modalEditarTipoUsuario{{ $item->id }}"
                                                title="Editar"
                                            >
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        @endif

                                        <x-tablas.delete-row
                                            id="{{ $item->id }}"
                                            route='datos.typeusers.destroy'
                                            :label="'Tipo de usuario: ' . $item->name"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-tablas.empty-data
                                :colspan="4"
                                icon="person-badge"
                                title="No hay tipos de usuario"
                                message="No se encontraron tipos de usuario registrados"
                            />
                        @endforelse
                    </tbody>
                </table>
                <x-tablas.paginate :data="$type_users" />
            </div>
        </x-catalogo.listado>
    </x-catalogo.pagina>

    @include('core::typeusers.modalcreate')
    @foreach ($type_users as $type_user)
        @include('core::typeusers.modal[id]')
    @endforeach
</x-app-module-layout>
