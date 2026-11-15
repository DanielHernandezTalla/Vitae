<x-modal-ajax
    id="modalCrearPantalla"
    title="Nueva Pantalla"
    icon="bi bi-window-stack"
    action="{{ route('datos.typepermissions.store') }}"
    method="POST"
    :callback="'agregarPantallaEnUI'"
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
                    value="{{ old('name') }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la pantalla"
                    autofocus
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
                    value="{{ old('route_name') }}"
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
                    value="{{ old('description') }}"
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

        <!-- Categoría -->
        <input
            type="hidden"
            name="categoria_id"
            value="{{ isset($categoria_id) ? $categoria_id : old('categoria_id') ?? '' }}"
        >
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Categoría <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-collection"></i>
                </span>
                <input
                    type="text"
                    class="w-full cursor-not-allowed rounded-e-md border border-l-0 border-gray-300 bg-gray-100 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    value="@php $catValue = '';
                        if (isset($categoria_id)) {
                            $cat = $categorias->firstWhere('id', $categoria_id);
                            $catValue = $cat ? $cat->name : '';
                        } elseif (old('categoria_id')) {
                            $cat = $categorias->firstWhere('id', old('categoria_id'));
                            $catValue = $cat ? $cat->name : '';
                        }
                        echo $catValue; @endphp"
                    readonly
                    disabled
                    tabindex="4"
                >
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
                    value="{{ old('orden') }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Número de orden"
                    min="0"
                    tabindex="5"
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
                    value="{{ old('icon') }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Ej: bi-window-stack"
                    tabindex="6"
                >
            </div>
            @error('icon')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Color -->
        <div class="mb-3">
            <x-form.color-picker
                name="color"
                label="Color"
                icon="bi-palette"
                prefix="crear-pantalla"
            />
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
                    tabindex="8"
                >
                    <option value="_self" {{ old('target', '_self') == '_self' ? 'selected' : '' }}>
                        Misma pestaña (por defecto)
                    </option>
                    <option value="_blank" {{ old('target') == '_blank' ? 'selected' : '' }}>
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
