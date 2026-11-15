@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();

    // Filtros aplicados, para mostrarlos como chips sobre la tabla
    $chips = [request('name') ? 'Búsqueda: ' . request('name') : null];
@endphp

<x-app-module-layout title="Catálogo Roles">
    <x-catalogo.pagina
        titulo="Catálogo de Roles"
        :boton="[
            'name' => 'Agregar rol',
            'modal' => 'modalCrearRol',
            'permission' => 'datos.roles.create',
            'color' => 'primary',
            'icon' => 'person-plus',
        ]"
    >
        <x-catalogo.filtros action="{{ route('datos.roles.index') }}" subtitulo="Busca un rol por nombre">
            <x-form.group>
                <x-form.text
                    name="name"
                    label="Nombre"
                    icon="search"
                    placeholder="Buscar por nombre..."
                    autofocus
                    class="!pl-11"
                />
                <x-form.submit
                    text="Buscar"
                    icon="funnel"
                />
                <x-form.clear />
            </x-form.group>
        </x-catalogo.filtros>

        <x-catalogo.listado titulo="Roles" icono="bi-person-badge" :chips="$chips">
            <div class="dsh-table-wrap rounded-xl">
                <table class="dsh-table">
                    <thead>
                        <tr>
                            <th>Id</th>
                            <th>Rol</th>
                            <th class="hidden lg:table-cell">Módulo</th>
                            <th class="hidden lg:table-cell">Afiliaciones</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $rol)
                            @php $moduloRol = $rol->modulo_id ? $modulos->firstWhere('id', $rol->modulo_id) : null; @endphp
                            <tr>
                                <td class="text-sm font-medium text-gray-500">{{ $rol->id }}</td>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                            <i class="bi bi-person-badge"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <span class="text-sm font-semibold text-gray-800">{{ $rol->name }}</span>
                                            <p class="m-0 text-xs text-gray-500 lg:hidden">{{ $moduloRol->name ?? 'General' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden lg:table-cell">
                                    @if ($moduloRol)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            style="background: {{ $moduloRol->color_hex }}1A; color: {{ $moduloRol->color_hex }}"
                                        >
                                            <i class="{{ $moduloRol->icono ?? 'bi bi-box' }}"></i>
                                            {{ $moduloRol->name }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">General</span>
                                    @endif
                                </td>
                                <td class="hidden lg:table-cell">
                                    <div class="flex flex-wrap items-center gap-1">
                                        @forelse ($rol->systems as $system)
                                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-600">
                                                {{ $system->name }} / {{ $system->db_name }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-gray-400">Sin afiliaciones</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    <div class="dsh-flex dsh-gap-2">
                                        @if (in_array('datos.roles.show', $permissions->toArray()))
                                            <a
                                                href="{{ route('datos.roles.show', $rol->id) }}"
                                                class="dsh-btn dsh-btn-edit"
                                                title="Editar"
                                            >
                                                <i class="bi bi-pencil"></i>
                                                <span>Editar</span>
                                            </a>
                                        @endif

                                        <x-tablas.delete-row
                                            id="{{ $rol->id }}"
                                            route='datos.roles.destroy'
                                            :label="'Rol: ' . $rol->name"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-tablas.empty-data
                                :colspan="5"
                                icon="person-badge"
                                title="No hay roles"
                                message="No se encontraron roles registrados"
                            />
                        @endforelse
                    </tbody>
                </table>
                <x-tablas.paginate :data="$roles" />
            </div>
        </x-catalogo.listado>
    </x-catalogo.pagina>

    @include('core::roles.modalcreate')
</x-app-module-layout>
