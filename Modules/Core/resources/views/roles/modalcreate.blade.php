<x-modal-ajax
    id="modalCrearRol"
    title="Nuevo Rol"
    icon="bi bi-person-badge"
    action="{{ route('datos.roles.store') }}"
    method="POST"
    :reload-on-success="true"
>
    <!-- Body -->
    <div class="bg-white">
        <!-- Nombre del rol -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre del Rol <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-person-badge"></i>
                </span>
                <input
                    type="text"
                    id="nombreRol"
                    name="name"
                    value="{{ old('name') }}"
                    class="w-full rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Nombre del rol"
                    tabindex="1"
                    required
                >
            </div>
            @error('name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Módulo del rol -->
        <div class="mb-1">
            <label class="mb-1 block text-xs font-medium text-gray-600">Módulo</label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-grid"></i>
                </span>
                <select
                    name="modulo_id"
                    class="w-full rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    tabindex="2"
                >
                    <option value="">Sin módulo (general)</option>
                    @foreach ($modulos as $moduloOpcion)
                        <option value="{{ $moduloOpcion->id }}">{{ $moduloOpcion->name }}</option>
                    @endforeach
                </select>
            </div>
            <p class="mt-1 text-[11px] text-gray-400">En Roles y permisos, el rol solo aparece dentro de su módulo. Sin módulo aparece en todos.</p>
        </div>
    </div>
</x-modal-ajax>
