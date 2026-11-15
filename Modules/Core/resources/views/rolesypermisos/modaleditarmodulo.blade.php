<x-modal-ajax
    id="modalEditarModulo"
    title="Editar Módulo"
    icon="bi bi-pencil-square"
    action="{{ route('datos.modulos.update', ['modulo' => ':id']) }}"
    method="PUT"
    :callback="'actualizarModuloEnUI'"
>
    <!-- Body -->
    <div class="bg-white">
        <!-- Nombre del módulo -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre del Módulo <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-box"></i>
                </span>
                <input
                    type="text"
                    name="name"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Nombre del módulo"
                    required
                >
            </div>
        </div>

        <!-- Ruta -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Ruta <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-signpost"></i>
                </span>
                <input
                    type="text"
                    name="route_name"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la ruta..."
                    required
                >
            </div>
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
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Número de orden"
                    min="0"
                >
            </div>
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
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Ej: bi-box"
                >
            </div>
        </div>

        <!-- Color -->
        <x-form.color-modulo />
    </div>
</x-modal-ajax>
