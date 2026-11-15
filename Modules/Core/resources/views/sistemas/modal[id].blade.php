<x-modal-ajax
    id="modalEditarSistema{{ $sistema->id }}"
    title="Modificar Sistema"
    icon="bi bi-hdd-network"
    action="{{ route('datos.sistemas.update', $sistema->id) }}"
    method="PUT"
    headerGradient="from-mtiss-600 to-mtiss-700"
    submitText="Guardar cambios"
    submitIcon="bi bi-check-lg"
>
    <!-- Body -->
    <div class="bg-white">
        <!-- Nombre del sistema -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre del Sistema <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-hdd-network"></i>
                </span>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') ?? $sistema->name }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Nombre del sistema"
                    required
                >
            </div>
            @error('name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Base de datos -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Base de Datos <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-database"></i>
                </span>
                <input
                    type="text"
                    name="db_name"
                    value="{{ old('db_name') ?? $sistema->db_name }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la base de datos"
                    required
                >
            </div>
            @error('db_name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>
    </div>
</x-modal-ajax>
