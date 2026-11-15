{{-- ====================================================== --}}
{{-- COLUMNA 4: EVENTOS ASIGNADOS (Resumen) --}}
{{-- ====================================================== --}}
<div class="dsh-card hidden overflow-y-auto lg:col-span-1 lg:block">
    <div class="mb-3 flex shrink-0 items-center justify-between border-b border-gray-100 pb-2">
        <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-700">
            <i class="bi bi-list-check text-purple-500"></i>
            Eventos asignados
        </h2>
    </div>

    <div class="flex min-h-0 flex-1 flex-col overflow-y-auto">
        @php
            $oldcategory = '';
            $oldtype = '';
        @endphp

        @forelse ($todosLosPermisos as $permisoItem)
            @if ($oldcategory != $permisoItem->category_type_permissions_name)
                @php
                    $oldcategory = $permisoItem->category_type_permissions_name;
                @endphp
                <div class="mb-1 mt-2 shrink-0">
                    <span class="dsh-badge dsh-badge-purple">
                        <i class="bi bi-folder"></i>
                        {{ $permisoItem->category_type_permissions_name }}
                    </span>
                </div>
            @endif

            @if ($oldtype != $permisoItem->type_permissions_name)
                @php
                    $oldtype = $permisoItem->type_permissions_name;
                @endphp
                <div class="mb-1 shrink-0 ps-3">
                    <span class="text-xs font-semibold text-blue-600">
                        <i class="bi bi-window"></i>
                        {{ $permisoItem->type_permissions_name }}
                    </span>
                </div>
            @endif

            <div
                class="flex shrink-0 items-center gap-2 rounded py-0.5 ps-5 text-sm text-gray-700 transition-colors hover:bg-gray-50">
                <i class="bi bi-dot text-gray-400"></i>
                <span class="truncate">{{ $permisoItem->route_name }}</span>
            </div>
        @empty
            <div class="flex flex-col items-center pt-16 text-gray-400">
                <i class="bi bi-ban text-4xl"></i>
                <span class="mt-2 text-lg font-semibold">Sin eventos</span>
                <p class="mt-2 text-center text-sm">No hay eventos asignados para mostrar.</p>
            </div>
        @endforelse
    </div>
</div>
