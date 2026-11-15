<x-modal-ajax
    id="modalEditarCategoria{{ $type_permission->id }}"
    title="Modificar Categoría"
    icon="bi bi-collection"
    action="{{ route('datos.categorytypepermissions.update', $type_permission->id) }}"
    method="PUT"
    submitText="Guardar cambios"
    submitIcon="bi bi-check-lg"
    :reload-on-success="true"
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
                    value="{{ old('name') ?? $type_permission->name }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la categoría"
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
                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    tabindex="3"
                >
                    <option value="">Selecciona un módulo</option>
                    @foreach ($modulos_loc as $modulo)
                        <option
                            value="{{ $modulo->id }}"
                            {{ $type_permission->modulo_id == $modulo->id ? 'selected' : '' }}
                        >
                            {{ $modulo->name }}
                        </option>
                    @endforeach
                </select>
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
                    value="{{ old('orden') ?? $type_permission->orden }}"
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
                    value="{{ old('icono') ?? $type_permission->icono }}"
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
                    tabindex="6"
                >
            </div>
            @error('color')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>
    </div>
</x-modal-ajax>
