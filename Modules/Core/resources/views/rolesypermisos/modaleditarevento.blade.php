<x-modal-ajax
    id="modalEditarEvento"
    title="Modificar Permiso"
    icon="bi bi-calendar-event"
    action="{{ route('datos.permissions.update', ['permission' => ':id']) }}"
    method="PUT"
    submitText="Guardar cambios"
    submitIcon="bi bi-check-lg"
    :callback="'actualizarEventoEnUI'"
>
    <!-- Body -->
    <div class="bg-white">
        <!-- Nombre evento -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre Evento <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-calendar-event"></i>
                </span>
                <input
                    type="text"
                    name="route_name"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre del evento..."
                    tabindex="1"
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
                    name="name"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la ruta"
                    tabindex="2"
                    required
                >
            </div>
        </div>

        <!-- Pantalla -->
        <input
            type="hidden"
            name="type_permissions_id"
            value="{{ $pantalla }}"
        >
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Pantalla <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-window-stack"></i>
                </span>
                <input
                    type="text"
                    class="w-full cursor-not-allowed rounded-e-md border border-l-0 border-gray-300 bg-gray-100 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    value="{{ $pantallas->firstWhere('id', $pantalla)?->name ?? 'Sin pantalla seleccionada' }}"
                    readonly
                    disabled
                    tabindex="3"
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
                    tabindex="4"
                >
            </div>
        </div>
    </div>
</x-modal-ajax>
