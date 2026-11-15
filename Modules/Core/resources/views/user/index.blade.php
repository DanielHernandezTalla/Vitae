@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();

    // Filtros aplicados, para mostrarlos como chips sobre la tabla
    $chips = array_filter([
        request('name') ? 'Búsqueda: ' . request('name') : null,
        request('role') ? 'Rol: ' . ($roles->firstWhere('id', request('role'))->name ?? request('role')) : null,
        request('estado') === 'inactivos' ? 'Estado: Dados de baja' : (request('estado') === 'todos' ? 'Estado: Todos' : null),
    ]);

    // Iniciales para el avatar (máx. 2)
    $iniciales = fn($nombre) => collect(preg_split('/\s+/', trim((string) $nombre)))
        ->filter()
        ->take(2)
        ->map(fn($p) => mb_strtoupper(mb_substr($p, 0, 1)))
        ->implode('');
@endphp

<x-app-module-layout title="Catálogo Usuarios">
    <x-catalogo.pagina
        titulo="Catálogo de Usuarios"
        :boton="[
            'name' => 'Agregar usuario',
            'modal' => 'modalCrearUsuario',
            'permission' => 'datos.users.create',
            'color' => 'primary',
        ]"
    >
        <x-catalogo.filtros action="{{ route('datos.users.index') }}" subtitulo="Busca por nombre, correo o número de nómina">
            <x-form.group>
                <x-form.text
                    name="name"
                    label="Nombre"
                    icon="search"
                    placeholder="Nombre, correo, nómina o extensión..."
                    autofocus
                />
                <x-form.select
                    name="role"
                    label="Rol"
                    icon="shield-lock"
                    placeholder="Todos"
                    :options="$roles->pluck('name', 'id')->toArray()"
                />
                <x-form.select
                    name="estado"
                    label="Estado"
                    icon="toggle-on"
                    placeholder="Activos"
                    :options="['inactivos' => 'Dados de baja', 'todos' => 'Todos']"
                />
                <x-form.submit
                    text="Buscar"
                    icon="funnel"
                />
                <x-form.clear />
            </x-form.group>
        </x-catalogo.filtros>

        <x-catalogo.listado titulo="Usuarios" icono="bi-people" :chips="$chips">
            <div class="dsh-table-wrap rounded-xl">
                <table class="dsh-table">
                    <thead>
                        <tr>
                            @php
                                $sortableColumns = [
                                    'id' => 'Id',
                                    'name' => 'Nombre y correo',
                                    'no_nomina' => 'Nómina',
                                    'extension' => 'Extensión',
                                ];
                            @endphp
                            @foreach ($sortableColumns as $column => $label)
                                @php
                                    $nextDirection =
                                        $sortBy === $column && $direction === 'asc' ? 'desc' : 'asc';
                                @endphp
                                <th>
                                    <a
                                        href="{{ request()->fullUrlWithQuery(['sort_by' => $column, 'direction' => $nextDirection]) }}"
                                        class="group inline-flex items-center gap-1.5 text-white transition-colors hover:opacity-80"
                                    >
                                        {{ $label }}
                                        @if ($sortBy === $column)
                                            <i
                                                class="bi bi-{{ $direction === 'desc' ? 'arrow-down' : 'arrow-up' }} text-xs"></i>
                                        @else
                                            <i
                                                class="bi bi-arrow-down-up text-xs opacity-40 transition-opacity group-hover:opacity-100"></i>
                                        @endif
                                    </a>
                                </th>
                            @endforeach
                            <th>Verificado</th>
                            <th>Rol</th>
                            <th>Correo jefes</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td class="text-sm font-medium text-gray-500">{{ $user->id }}</td>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-mtiss-500 to-mtiss-600 text-[11px] font-bold text-white"
                                        >
                                            {{ $iniciales($user->name) }}
                                        </span>
                                        <div class="min-w-0 leading-tight">
                                            <p class="m-0 text-sm font-semibold text-gray-800">
                                                {{ $user->name }}
                                                @unless ($user->activo)
                                                    <span
                                                        class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 align-middle text-[10px] font-semibold text-gray-500 ring-1 ring-gray-200"
                                                        @if ($user->desactivado_at) title="Dado de baja el {{ $user->desactivado_at->format('d/m/Y H:i') }}" @endif
                                                    >Dado de baja</span>
                                                @endunless
                                            </p>
                                            <p class="m-0 mt-0.5 text-xs text-gray-500">{{ $user->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-sm text-gray-600">{{ $user->no_nomina }}</td>
                                <td class="text-sm tabular-nums text-gray-600">{{ $user->extension ?: '—' }}</td>
                                <td>
                                    @if ($user->email_verified_at)
                                        <span
                                            class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200"
                                            title="Verificado el {{ \Carbon\Carbon::parse($user->email_verified_at)->format('d/m/Y H:i') }}"
                                        >
                                            <i class="bi bi-check-circle-fill"></i>
                                            {{ \Carbon\Carbon::parse($user->email_verified_at)->format('d/m/Y') }}
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-200"
                                        >
                                            <i class="bi bi-hourglass-split"></i>
                                            Pendiente
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex flex-wrap items-center gap-1">
                                        @foreach ($user->roles->take(2) as $role)
                                            <span
                                                class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-600"
                                            >{{ $role->name }}</span>
                                        @endforeach
                                        @if ($user->roles->count() > 2)
                                            <span
                                                class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-500"
                                                title="{{ $user->roles->skip(2)->pluck('name')->implode(', ') }}"
                                            >+{{ $user->roles->count() - 2 }} más</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-sm text-gray-600">{{ $user->email_heads }}</td>
                                <td>
                                    <div class="dsh-flex dsh-gap-2">
                                        @if (in_array('datos.users.show', $permissions->toArray()))
                                            <button
                                                type="button"
                                                class="dsh-btn dsh-btn-edit"
                                                {{-- data-modal-target="modalEditarUsuario{{ $user->id }}" --}}
                                                data-abrir-modal="modalEditarUsuario{{ $user->id }}"
                                                title="Editar"
                                            >
                                                <i class="bi bi-pencil"></i>
                                                <span>Editar</span>
                                            </button>
                                        @endif
                                        @if (in_array('datos.users.password', $permissions->toArray()))
                                            <button
                                                class="dsh-btn dsh-btn-amber solo-icono"
                                                data-abrir-modal="modalcambiarcontraseña{{ $user->id }}"
                                                title="Cambiar contraseña"
                                            >
                                                <i class="bi bi-person-lock"></i>
                                            </button>
                                        @endif
                                        @if (in_array('datos.users.update', $permissions->toArray()))
                                            {{-- El contador sale del store del modal, así se actualiza al agregar/eliminar --}}
                                            <button
                                                type="button"
                                                x-data
                                                class="dsh-btn dsh-btn-view solo-icono relative"
                                                title="Afiliaciones"
                                                @click="$dispatch('abrir-afiliaciones', { id: {{ $user->id }}, nombre: @js($user->name) })"
                                            >
                                                <i class="bi bi-diagram-3"></i>
                                                <span
                                                    x-show="$store.afiliaciones.de({{ $user->id }}).length"
                                                    x-text="$store.afiliaciones.de({{ $user->id }}).length"
                                                    x-cloak
                                                    class="absolute -right-1.5 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-emerald-600 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white"
                                                ></span>
                                            </button>
                                        @endif
                                        @if (in_array('datos.users.destroy', $permissions->toArray()))
                                            @if ($user->activo)
                                                <button
                                                    type="button"
                                                    class="dsh-btn dsh-btn-danger solo-icono"
                                                    data-abrir-modal="modalEstadoUsuario{{ $user->id }}"
                                                    title="Dar de baja"
                                                >
                                                    <i class="bi bi-person-x"></i>
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    class="dsh-btn dsh-btn-view solo-icono"
                                                    data-abrir-modal="modalEstadoUsuario{{ $user->id }}"
                                                    title="Reactivar"
                                                >
                                                    <i class="bi bi-person-check"></i>
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-tablas.empty-data
                                :colspan="8"
                                icon="people"
                                title="No hay usuarios"
                                message="No se encontraron usuarios con los filtros aplicados"
                            />
                        @endforelse
                    </tbody>
                </table>
                <x-tablas.paginate :data="$users" />
            </div>
        </x-catalogo.listado>
    </x-catalogo.pagina>

    @include('core::user.modalcreate')
    @if (in_array('datos.users.update', $permissions->toArray()))
        @include('core::user.modalafiliaciones')
    @endif
    {{-- Modales de las filas: se refrescan junto con la tabla (catalogo-ajax.js) --}}
    <x-catalogo.modales>
        @foreach ($users as $user)
            @include('core::user.modal[id]')
            @include('core::user.modalcambiarcontraseña')
            @if (in_array('datos.users.destroy', $permissions->toArray()))
                @include('core::user.modalestado')
            @endif
        @endforeach
    </x-catalogo.modales>
</x-app-module-layout>
