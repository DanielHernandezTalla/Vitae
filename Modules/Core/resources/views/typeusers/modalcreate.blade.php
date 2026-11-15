<x-modal-ajax
    id="modalCrearTipoUsuario"
    title="Nuevo tipo de usuario"
    icon="bi bi-person-badge"
    action="{{ route('datos.typeusers.store') }}"
    method="POST"
    :reload-on-success="true"
>
    <div class="bg-white">
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-person-badge"></i>
                </span>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Ej. Correo empresarial"
                    minlength="3"
                    required
                >
            </div>
            @error('name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>
    </div>
</x-modal-ajax>
