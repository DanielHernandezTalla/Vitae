<x-modal
    id="modalEditarTipoUsuario{{ $type_user->id }}"
    title="Modificar tipo de usuario"
    icon="bi bi-person-badge"
    action="{{ route('datos.typeusers.update', $type_user->id) }}"
    method="PUT"
    headerGradient="from-indigo-600 to-blue-600"
    submitText="Guardar cambios"
    submitIcon="bi bi-check-lg"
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
                    value="{{ $type_user->name }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Nombre del tipo de usuario"
                    minlength="3"
                    required
                >
            </div>
        </div>
    </div>
</x-modal>
