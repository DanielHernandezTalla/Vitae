{{-- ====================================================== --}}
{{-- ÁRBOL DE PERMISOS DEL ROL (columna lateral) --}}
{{-- Recibe: $todosLosPermisos, $rol --}}
{{-- Empieza oculto (x-cloak). Escritorio: columna lateral. Celular/tablet: panel encima del contenido. --}}
{{-- ====================================================== --}}
<aside
    x-show="arbolVisible"
    x-cloak
    x-transition:enter="transform transition ease-out duration-200"
    x-transition:enter-start="translate-x-4 opacity-0"
    x-transition:enter-end="translate-x-0 opacity-100"
    class="w-80 shrink-0 border-l border-gray-100 bg-gray-50/40 max-lg:absolute max-lg:inset-y-0 max-lg:right-0 max-lg:z-20 max-lg:w-[85%] max-lg:max-w-xs max-lg:bg-white max-lg:shadow-2xl"
>
    <div class="flex h-full flex-col" x-data="{ abiertos: {} }">
        <div class="flex shrink-0 items-center justify-between gap-2 border-b border-gray-100 px-4 py-3">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-700">
                <i class="bi bi-diagram-3 text-purple-500"></i>
                Permisos del rol
            </h2>
            <div class="flex items-center gap-1.5">
                <span class="rounded-full bg-purple-100 px-2 py-0.5 text-[10px] font-semibold text-purple-700">
                    {{ $todosLosPermisos->count() }}
                </span>
                {{-- Cerrar (solo como panel en celular/tablet; en escritorio se usa el botón del árbol) --}}
                <button
                    type="button"
                    @click="cerrarArbol()"
                    class="inline-flex h-7 w-7 items-center justify-center rounded-full text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-600 lg:hidden"
                    title="Cerrar"
                >
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto p-2">
            @if (!$rol)
                <div class="flex flex-col items-center px-4 py-10 text-center text-gray-400">
                    <i class="bi bi-person-gear text-3xl"></i>
                    <p class="mt-2 text-sm font-medium">Selecciona un rol</p>
                    <p class="mt-1 text-xs text-gray-400">Para ver el árbol de permisos asignados.</p>
                </div>
            @elseif ($todosLosPermisos->isEmpty())
                <div class="flex flex-col items-center px-4 py-10 text-center text-gray-400">
                    <i class="bi bi-folder2-open text-3xl"></i>
                    <p class="mt-2 text-sm font-medium">Sin permisos asignados</p>
                    <p class="mt-1 text-xs text-gray-400">Este rol no tiene permisos todavía.</p>
                </div>
            @else
                @php
                    $modulos = $todosLosPermisos->groupBy(fn($p) => trim($p->modulo_name ?: '') !== '' ? $p->modulo_name : 'Generales');
                    $mIndex = 0;
                @endphp
                @foreach ($modulos as $moduloName => $moduloPermisos)
                    @php
                        $categorias = $moduloPermisos->groupBy(fn($p) => trim($p->category_type_permissions_name ?: '') !== '' ? $p->category_type_permissions_name : 'Sin categoría');
                        $mKey = 'm' . $mIndex;
                        $cIndex = 0;
                    @endphp
                    <div class="mb-0.5">
                        <button
                            type="button"
                            @click="abiertos['{{ $mKey }}'] = !abiertos['{{ $mKey }}']"
                            class="flex w-full items-center gap-1.5 rounded-md px-2 py-1.5 text-left transition-colors hover:bg-indigo-100/60"
                        >
                            <i
                                class="bi bi-chevron-right text-[10px] text-gray-400 transition-transform duration-150"
                                :class="abiertos['{{ $mKey }}'] ? 'rotate-90' : ''"
                            ></i>
                            <i class="bi bi-collection-fill text-indigo-500"></i>
                            <span class="min-w-0 flex-1 truncate text-sm font-bold text-gray-800">{{ $moduloName }}</span>
                            <span class="shrink-0 text-[10px] text-gray-400">{{ $moduloPermisos->count() }}</span>
                        </button>

                        <div x-show="abiertos['{{ $mKey }}']" class="ml-2 border-l border-gray-200 pl-2">
                            @foreach ($categorias as $catName => $catPermisos)
                                @php
                                    $tipos = $catPermisos->groupBy(fn($p) => trim($p->type_permissions_name ?: '') !== '' ? $p->type_permissions_name : 'Generales');
                                    $cKey = $mKey . '_c' . $cIndex;
                                    $tIndex = 0;
                                    $cIndex++;
                                @endphp
                                <div class="mb-0.5">
                                    <button
                                        type="button"
                                        @click="abiertos['{{ $cKey }}'] = !abiertos['{{ $cKey }}']"
                                        class="flex w-full items-center gap-1.5 rounded-md px-2 py-1.5 text-left transition-colors hover:bg-amber-100/60"
                                    >
                                        <i
                                            class="bi bi-chevron-right text-[10px] text-gray-400 transition-transform duration-150"
                                            :class="abiertos['{{ $cKey }}'] ? 'rotate-90' : ''"
                                        ></i>
                                        <i class="bi bi-folder2-fill text-amber-400"></i>
                                        <span class="min-w-0 flex-1 truncate text-sm font-semibold text-gray-700">{{ $catName }}</span>
                                        <span class="shrink-0 text-[10px] text-gray-400">{{ $catPermisos->count() }}</span>
                                    </button>

                                    <div x-show="abiertos['{{ $cKey }}']" class="ml-2 border-l border-gray-200 pl-2">
                                        @foreach ($tipos as $tipoName => $tipoPermisos)
                                            @php
                                                $tKey = $cKey . '_t' . $tIndex;
                                                $tIndex++;
                                            @endphp
                                            <div>
                                                <button
                                                    type="button"
                                                    @click="abiertos['{{ $tKey }}'] = !abiertos['{{ $tKey }}']"
                                                    class="flex w-full items-center gap-1.5 rounded-md px-2 py-1 text-left transition-colors hover:bg-sky-100/60"
                                                >
                                                    <i
                                                        class="bi bi-chevron-right text-[10px] text-gray-400 transition-transform duration-150"
                                                        :class="abiertos['{{ $tKey }}'] ? 'rotate-90' : ''"
                                                    ></i>
                                                    <i class="bi bi-window-stack text-sky-500"></i>
                                                    <span class="min-w-0 flex-1 truncate text-sm text-gray-600">{{ $tipoName }}</span>
                                                    <span class="shrink-0 text-[10px] text-gray-400">{{ $tipoPermisos->count() }}</span>
                                                </button>

                                                <div x-show="abiertos['{{ $tKey }}']" class="ml-2 border-l border-gray-100 pl-2">
                                                    @foreach ($tipoPermisos as $permisoItem)
                                                        <a
                                                            href="{{ route('datos.permissions.index', ['type_permissions_id' => $permisoItem->type_permissions_id]) }}"
                                                            target="_blank"
                                                            class="group flex items-center gap-2 rounded-md px-2 py-1.5 text-left transition-colors hover:bg-purple-50"
                                                        >
                                                            <i class="bi bi-shield-check text-sm text-purple-400"></i>
                                                            <span class="min-w-0 flex-1 truncate text-sm text-gray-600 group-hover:text-purple-700">
                                                                {{ $permisoItem->name }}
                                                            </span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @php $mIndex++; @endphp
                @endforeach
            @endif
        </div>
    </div>
</aside>
