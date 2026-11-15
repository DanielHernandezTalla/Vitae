@php
    $categoriaActual = $categorias->firstWhere('id', $type_permission->category_type_permissions_id);
    $moduloActual = $categoriaActual->modulo_id ?? null;
@endphp

<x-modal-ajax
    id="modalEditarPantalla{{ $type_permission->id }}"
    title="Modificar Pantalla"
    icon="bi bi-window-stack"
    action="{{ route('datos.typepermissions.update', $type_permission->id) }}"
    method="PUT"
    submitText="Guardar cambios"
    submitIcon="bi bi-check-lg"
    :reload-on-success="true"
>
    <!-- Body -->
    <div class="bg-white">
        <!-- Nombre pantalla -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre Pantalla <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-window-stack"></i>
                </span>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') ?? $type_permission->name }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la pantalla"
                    tabindex="1"
                    required
                >
            </div>
            @error('name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Nombre ruta -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre Ruta <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-signpost"></i>
                </span>
                <input
                    type="text"
                    name="route_name"
                    value="{{ old('route_name') ?? $type_permission->route_name }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la ruta..."
                    tabindex="2"
                    required
                >
            </div>
            @error('route_name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Descripción -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Descripción
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-card-text"></i>
                </span>
                <input
                    type="text"
                    name="description"
                    value="{{ old('description') ?? $type_permission->description }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Describe brevemente la pantalla"
                    maxlength="255"
                    tabindex="3"
                >
            </div>
            @error('description')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Módulo -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Módulo
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-box"></i>
                </span>
                <select
                    name="modulo_id"
                    data-modal-modulo
                    data-target="categoria-editar-{{ $type_permission->id }}"
                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    tabindex="4"
                >
                    <option value="">Elige un módulo (opcional)</option>
                    @foreach ($modulos_loc as $modulo)
                        <option
                            value="{{ $modulo->id }}"
                            {{ old('modulo_id', $moduloActual) == $modulo->id ? 'selected' : '' }}
                        >
                            {{ $modulo->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Categoría -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Categoría <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-collection"></i>
                </span>
                <select
                    name="categoria_id"
                    id="categoria-editar-{{ $type_permission->id }}"
                    data-selected="{{ old('categoria_id', $type_permission->category_type_permissions_id) }}"
                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    tabindex="5"
                    required
                >
                    <option value="">Elige una categoría</option>
                    @foreach ($categorias as $item)
                        <option
                            value="{{ $item->id }}"
                            {{ $item->id == $type_permission->category_type_permissions_id ? 'selected' : '' }}
                        >
                            {{ $item->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @error('categoria_id')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Orden -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Orden
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-sort-numeric-down"></i>
                </span>
                <input
                    type="number"
                    name="orden"
                    value="{{ old('orden') ?? $type_permission->orden }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Número de orden"
                    min="0"
                    tabindex="6"
                >
            </div>
            @error('orden')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Icono -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Icono
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-emoji-smile"></i>
                </span>
                <input
                    type="text"
                    name="icon"
                    value="{{ old('icon') ?? $type_permission->icon }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Ej: bi-window-stack"
                    tabindex="7"
                >
            </div>
            @error('icon')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Color -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Color
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-palette"></i>
                </span>
                <input
                    type="text"
                    name="color"
                    value="{{ old('color') ?? $type_permission->color }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Ej: indigo, blue, emerald..."
                    tabindex="8"
                >
            </div>
            @error('color')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Target (destino del enlace) -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Destino del enlace
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-box-arrow-up-right"></i>
                </span>
                <select
                    name="target"
                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    tabindex="9"
                >
                    <option value="_self" {{ old('target', $type_permission->target ?? '_self') == '_self' ? 'selected' : '' }}>
                        Misma pestaña (por defecto)
                    </option>
                    <option value="_blank" {{ old('target', $type_permission->target ?? '_self') == '_blank' ? 'selected' : '' }}>
                        Nueva pestaña
                    </option>
                </select>
            </div>
            @error('target')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>
    </div>
</x-modal-ajax>
