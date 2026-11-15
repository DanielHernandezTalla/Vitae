{{-- Modal Agregar Afiliación (RolesController@update con updateName = 2) --}}
<x-modal
    id="modalAgregarAfiliacion"
    title="Agregar Afiliación"
    icon="bi bi-hdd-network"
    action="{{ route('datos.roles.update', $role->id) }}"
    method="PUT"
    maxWidth="max-w-md"
    headerGradient="from-teal-700 to-emerald-600"
    submitText="Agregar"
    submitIcon="bi bi-plus-lg"
>
    <input
        type="hidden"
        name="updateName"
        value="2"
    >

    {{-- Serie filial --}}
    <div class="mb-3">
        <label class="mb-1 block text-xs font-medium text-gray-600">
            Serie filial <span class="text-red-500">*</span>
        </label>
        <div class="flex">
            <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                <i class="bi bi-hash"></i>
            </span>
            <input
                type="text"
                id="serieFilial"
                name="serie_filial"
                class="w-full rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                placeholder="Escribe la serie filial"
                required
            >
        </div>
        @error('serie_filial')
            <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
        @enderror
    </div>

    {{-- Sistema --}}
    <div class="mb-1">
        <label class="mb-1 block text-xs font-medium text-gray-600">
            Sistema <span class="text-red-500">*</span>
        </label>
        <div class="flex">
            <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                <i class="bi bi-hdd-network"></i>
            </span>
            <select
                id="sistemaId"
                name="sitema_id"
                class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                required
            >
                <option value="">Seleccione un sistema</option>
                @foreach ($sistemas as $sistema)
                    <option value="{{ $sistema->id }}">
                        {{ $sistema->name }} / {{ $sistema->db_name }}
                    </option>
                @endforeach
            </select>
        </div>
        @error('sitema_id')
            <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
        @enderror
    </div>
</x-modal>
