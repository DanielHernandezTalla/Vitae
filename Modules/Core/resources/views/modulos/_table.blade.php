<div class="dsh-table-wrap rounded-xl">
    <table class="dsh-table">
        <thead>
            <tr>
                <th>Id</th>
                <th>Módulo</th>
                <th>Ruta</th>
                <th>Orden</th>
                <th>Icono</th>
                <th>Color / código</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($modulosCat as $item)
                <tr class="transition-colors hover:bg-indigo-50/50">
                    <td class="text-sm font-medium text-gray-500">{{ $item->id }} </td>
                    <td>
                        <div class="flex items-center gap-2">
                            <x-modulo-sello :de="$item" class="h-8 w-8" />
                            <span class="font-semibold text-gray-800">{{ $item->name }}</span>
                        </div>
                    </td>
                    <td>
                        <span
                            class="font-mono text-xs text-gray-600"
                            title="{{ $item->route_name }}"
                        >
                            {{ $item->route_name ?: 'Sin ruta' }}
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
                        @if (!empty($item->icono))
                            <span class="dsh-badge dsh-badge-indigo">
                                <i class="bi {{ $item->icono }}"></i>
                                {{ $item->icono }}
                            </span>
                        @else
                            <span class="dsh-badge dsh-badge-gray">Sin icono</span>
                        @endif
                    </td>
                    <td>
                        <div class="flex items-center gap-2">
                            <span
                                class="inline-block h-5 w-5 rounded-full border border-white shadow-sm ring-1 ring-gray-200"
                                style="background: {{ $item->color_hex }}"
                            ></span>
                            <span class="dsh-badge dsh-badge-gray font-mono">{{ $item->color_hex }}</span>
                            <span class="dsh-badge dsh-badge-indigo font-mono">{{ $item->codigo_sello }}</span>
                        </div>
                    </td>
                    <td>
                        <div class="dsh-flex dsh-gap-2">
                            @if (in_array('datos.modulos.update', $userPermissions->toArray()))
                                <button
                                    type="button"
                                    class="dsh-btn dsh-btn-edit"
                                    data-id="{{ $item->id }}"
                                    data-name="{{ $item->name }}"
                                    data-route-name="{{ $item->route_name }}"
                                    data-orden="{{ $item->orden }}"
                                    data-icono="{{ $item->icono }}"
                                    data-color="{{ $item->color }}"
                                    data-open-modal="modalEditarModulo"
                                    data-action="/core/modulos/{{ $item->id }}"
                                    data-payload='@json($item)'
                                    title="Editar módulo"
                                >
                                    <i class="bi bi-pencil"></i>
                                    <span>Editar</span>
                                </button>
                            @endif

                            <x-tablas.delete-row
                                id="{{ $item->id }}"
                                route='datos.modulos.destroy'
                                :label="'Módulo: ' . $item->name"
                            />
                        </div>
                    </td>
                </tr>
            @empty
                <x-tablas.empty-data
                    :colspan="7"
                    icon="box"
                    title="No hay módulos"
                    message="No se encontraron módulos registrados"
                />
            @endforelse
        </tbody>
    </table>
    <x-tablas.paginate :data="$modulosCat" />
</div>
