<x-modal-ajax
    id="modalCrearCategoria"
    title="Nueva Categoría"
    icon="bi bi-collection"
    action="{{ route('datos.categorytypepermissions.store') }}"
    method="POST"
    :callback="'agregarCategoriaEnUI'"
>
    <!-- Body -->
    <div class="bg-white">
        <!-- Nombre categoría -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre Categoría <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-collection"></i>
                </span>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la categoría"
                    autofocus
                    tabindex="1"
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
                >
            </div>
            @error('route_name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Módulo -->
        <input
            type="hidden"
            name="modulo_id"
            value="{{ isset($modulo_id) ? $modulo_id : (old('modulo_id') ?? '') }}"
        >
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Módulo
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-box"></i>
                </span>
                <input
                    type="text"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 bg-gray-100 cursor-not-allowed focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    value="@php
                        $modValue = '';
                        if (isset($modulo_id)) {
                            $mod = $modulos_loc->firstWhere('id', $modulo_id);
                            $modValue = $mod ? $mod->name : '';
                        } elseif (old('modulo_id')) {
                            $mod = $modulos_loc->firstWhere('id', old('modulo_id'));
                            $modValue = $mod ? $mod->name : '';
                        }
                        echo $modValue;
                    @endphp"
                    readonly
                    disabled
                    tabindex="3"
                >
            </div>
            @error('modulo_id')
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
                    tabindex="4"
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
                    name="icono"
                    value="{{ old('icono') }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Ej: bi-collection"
                    tabindex="5"
                >
            </div>
            @error('icono')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Color -->
        <div class="mb-3">
            <x-form.color-picker
                name="color"
                label="Color"
                icon="bi-palette"
                prefix="crear-categoria"
            />
        </div>
    </div>
</x-modal-ajax>
