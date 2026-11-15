<!-- Definición del Modal con tus campos personalizados -->

@push('modals')
    <x-modal-editar
        id="modalEditarModulo"
        title="Modificar Módulo"
        icon="bi bi-box"
        formId="formEditarModulo"
        targetContainer="contenedor-tabla-modulos"
    >
        <!-- Nombre del módulo -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre del Módulo <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-box"></i>
                </span>
                <input
                    type="text"
                    name="name"
                    id="editModuloName"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Nombre del módulo"
                    required
                >
            </div>
            <span
                data-error="name"
                class="mt-1 hidden text-xs text-red-600"
            ></span>
        </div>
        <!-- Ruta -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Ruta <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-signpost"></i>
                </span>
                <input
                    type="text"
                    name="route_name"
                    id="editModuloRouteName"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la ruta..."
                    required
                >
            </div>
            <span
                data-error="route_name"
                class="mt-1 hidden text-xs text-red-600"
            ></span>
        </div>

        <!-- Orden -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">Orden</label>
            <div class="flex">
                <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-sort-numeric-down"></i>
                </span>
                <input
                    type="number"
                    name="orden"
                    id="editModuloOrden"
                    min="0"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Número de orden"
                >
            </div>
            <span
                data-error="orden"
                class="mt-1 hidden text-xs text-red-600"
            ></span>
        </div>

        <!-- Icono -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">Icono</label>
            <div class="flex">
                <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-emoji-smile"></i>
                </span>
                <input
                    type="text"
                    name="icono"
                    id="editModuloIcono"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Ej: bi-box"
                >
            </div>
            <span
                data-error="icono"
                class="mt-1 hidden text-xs text-red-600"
            ></span>
        </div>

        <!-- Color -->
        <x-form.color-modulo />
        {{-- <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">Color</label>
            <div class="flex">
                <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-palette"></i>
                </span>
                <input
                    type="text"
                    name="color"
                    id="editModuloColor"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Ej: indigo, blue, emerald..."
                >
            </div>
            <span
                data-error="color"
                class="mt-1 hidden text-xs text-red-600"
            ></span>
        </div> --}}
    </x-modal-editar>
@endpush
