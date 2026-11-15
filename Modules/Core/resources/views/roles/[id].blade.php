@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();
    $puedeEditar = in_array('datos.roles.update', $permissions->toArray());

    // Filtros aplicados a la tabla de permisos, para mostrarlos como chips
    $chips = [
        request('type') ? 'Pantalla: ' . ($type_permissions->firstWhere('id', request('type'))->name ?? request('type')) : null,
        request('name') ? 'Búsqueda: ' . request('name') : null,
    ];
@endphp

<x-app-module-layout title="Modificar Rol">
    <x-catalogo.pagina
        :titulo="'Rol: ' . $role->name"
        subtitulo="Edita el nombre del rol, sus afiliaciones y los permisos que tiene asignados"
        :regresar="route('datos.roles.index')"
    >
        <div class="grid items-start gap-4 lg:grid-cols-3">
            {{-- ===================== COLUMNA IZQUIERDA ===================== --}}
            <div class="flex min-w-0 flex-col gap-4">
                {{-- Información del rol --}}
                <div class="rounded-2xl border border-slate-300/70 bg-white shadow-sm">
                    <div class="flex items-center justify-between gap-3 rounded-t-2xl border-b border-indigo-100 bg-gradient-to-r from-indigo-50 to-blue-50 px-4 py-3">
                        <h2 class="m-0 flex items-center gap-2.5 text-sm font-bold text-gray-800">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                                <i class="bi bi-person-badge"></i>
                            </span>
                            Información del rol
                        </h2>
                        <x-atoms.button-edition-hability route="datos.roles.update" />
                    </div>

                    <form
                        action="{{ route('datos.roles.update', $role->id) }}"
                        method="POST"
                        autocomplete="off"
                        class="m-0 p-4"
                    >
                        @csrf
                        @method('PUT')

                        <input
                            type="hidden"
                            name="updateName"
                            value="1"
                        >

                        <x-form.text
                            name="name"
                            label="Nombre Rol"
                            icon="person-badge"
                            :value="$role->name"
                            :full="true"
                        />
                        @error('name')
                            <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                        @enderror

                        {{-- Módulo: en Roles y permisos el rol solo aparece dentro de ese módulo; vacío = en todos --}}
                        <div class="mt-3">
                            <x-form.select
                                name="modulo_id"
                                label="Módulo"
                                icon="grid"
                                placeholder="Sin módulo (general)"
                                :options="$modulos->pluck('name', 'id')"
                                :selected="$role->modulo_id"
                                :full="true"
                            />
                            <p class="m-0 mt-1 text-[11px] text-gray-400">Sin módulo, el rol aparece en todos los módulos de Roles y permisos.</p>
                            @error('modulo_id')
                                <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex justify-end gap-2 pt-3">
                            <button
                                type="submit"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-all hover:bg-indigo-700 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                                disabled
                                data-undisabled
                            >
                                <i class="bi bi-check-lg"></i>
                                Guardar cambios
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Afiliaciones --}}
                <div class="rounded-2xl border border-slate-300/70 bg-white shadow-sm">
                    <div class="flex items-center justify-between gap-3 rounded-t-2xl border-b border-teal-100 bg-gradient-to-r from-teal-50 to-emerald-50 px-4 py-3">
                        <h2 class="m-0 flex items-center gap-2.5 text-sm font-bold text-gray-800">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm">
                                <i class="bi bi-hdd-network"></i>
                            </span>
                            Afiliaciones
                            <span class="rounded-full bg-teal-100 px-2 py-0.5 text-[11px] font-bold text-teal-700">{{ $afiliaciones->count() }}</span>
                        </h2>
                        @if ($puedeEditar)
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-teal-600 px-3 py-1.5 text-sm font-medium text-white shadow-sm transition-all hover:bg-teal-700 hover:shadow-md"
                                data-modal-toggle="modalAgregarAfiliacion"
                            >
                                <i class="bi bi-plus-lg"></i> Agregar
                            </button>
                        @endif
                    </div>

                    <div class="p-4">
                        @forelse ($afiliaciones as $afiliacion)
                            <div class="mb-2 flex items-start gap-3 rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 transition-colors last:mb-0 hover:border-teal-300 hover:bg-teal-50/60">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-teal-100 text-teal-600">
                                    <i class="bi bi-database text-sm"></i>
                                </span>
                                <div class="min-w-0 flex-1 leading-tight">
                                    <p class="m-0 truncate text-sm font-semibold text-gray-800">
                                        {{ $afiliacion->name }}
                                        <span class="ml-1 text-[11px] font-normal text-gray-400">{{ $afiliacion->db_name }}</span>
                                    </p>
                                    {{-- La referencia puede ser una lista: se muestra completa --}}
                                    <p class="m-0 mt-1 inline-block max-w-full break-words rounded-md border border-kowi-200 bg-kowi-50 px-2 py-0.5 font-mono text-xs font-semibold text-kowi-700">
                                        {{ $afiliacion->serie_filial }}
                                    </p>
                                </div>
                                <x-tablas.delete-row
                                    route="datos.destroyAfiliacion"
                                    :url="route('datos.destroyAfiliacion', ['role_id' => $role->id, 'system_id' => $afiliacion->system_id])"
                                    permiso="datos.roles.update"
                                    :label="'Afiliación: ' . $afiliacion->name . ' (' . $afiliacion->serie_filial . ')'"
                                />
                            </div>
                        @empty
                            <div class="flex flex-col items-center gap-1.5 rounded-xl border border-dashed border-gray-300 px-4 py-6 text-center">
                                <i class="bi bi-hdd-network text-2xl text-gray-300"></i>
                                <p class="m-0 text-sm font-medium text-gray-600">Sin afiliaciones</p>
                                <p class="m-0 text-xs text-gray-400">Este rol no está relacionado con otros sistemas.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- ===================== COLUMNA DERECHA: PERMISOS ===================== --}}
            <x-catalogo.listado titulo="Eventos y permisos" icono="bi-shield-lock" :chips="$chips" class="lg:col-span-2">
                <x-slot:acciones>
                    @if ($puedeEditar)
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-medium text-white shadow-sm transition-all hover:bg-blue-700 hover:shadow-md"
                            data-modal-toggle="modalAgregarEventos"
                        >
                            <i class="bi bi-plus-lg"></i> Agregar evento
                        </button>
                    @endif
                </x-slot:acciones>

                {{-- Filtros de la tabla --}}
                <form
                    action="{{ route('datos.roles.show', $role->id) }}"
                    method="GET"
                    class="m-0 mb-4 rounded-xl border border-gray-200 bg-gray-50/60 p-3"
                >
                    <x-form.group>
                        <x-form.select
                            name="type"
                            label="Pantalla"
                            icon="window-stack"
                            placeholder="Elige una pantalla"
                            :options="$type_permissions->pluck('name', 'id')->toArray()"
                        />
                        <x-form.text
                            name="name"
                            label="Buscar"
                            icon="search"
                            placeholder="Buscar..."
                        />
                        <x-form.submit
                            text="Buscar"
                            icon="funnel"
                        />
                        <x-form.clear />
                    </x-form.group>
                </form>

                <div class="dsh-table-wrap rounded-xl">
                    <table class="dsh-table">
                        <thead>
                            <tr>
                                <th>Id</th>
                                <th>Permiso</th>
                                <th>Pantalla</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rolespermisos as $permission)
                                <tr>
                                    <td class="text-sm font-medium text-gray-500">{{ $permission->id }}</td>
                                    <td>
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                                <i class="bi bi-shield-check"></i>
                                            </span>
                                            <span class="font-mono text-xs font-semibold text-gray-800">{{ $permission->name }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($permission->type)
                                            <span class="rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-600">{{ $permission->type }}</span>
                                        @else
                                            <span class="text-xs text-gray-400">Sin pantalla</span>
                                        @endif
                                    </td>
                                    <td>
                                        <x-tablas.delete-row
                                            id="{{ $permission->id }}"
                                            idDetalle="{{ $role->id }}"
                                            route='datos.destroyPermissions'
                                            :values="[['permission' => $permission->id]]"
                                            :label="'Permiso: ' . $permission->name"
                                        />
                                    </td>
                                </tr>
                            @empty
                                <x-tablas.empty-data
                                    :colspan="4"
                                    icon="shield-lock"
                                    title="No hay permisos"
                                    message="No se encontraron permisos asignados a este rol"
                                />
                            @endforelse
                        </tbody>
                    </table>
                    <x-tablas.paginate :data="$rolespermisos" />
                </div>
            </x-catalogo.listado>
        </div>
    </x-catalogo.pagina>

    @include('core::roles.modalagregarafiliacion')
    @include('core::roles.modalagregareventos')
</x-app-module-layout>
