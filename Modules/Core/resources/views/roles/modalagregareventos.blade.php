{{-- Modal Agregar Evento (permiso) al rol: RolesController@update --}}
<x-modal
    id="modalAgregarEventos"
    title="Agregar Evento"
    icon="bi bi-calendar-event"
    action="{{ route('datos.roles.update', $role->id) }}"
    method="PUT"
    maxWidth="max-w-md"
    headerGradient="from-indigo-600 to-purple-600"
    submitText="Agregar"
    submitIcon="bi bi-plus-lg"
>
    {{-- Evento --}}
    <div class="mb-1">
        <label class="mb-1 block text-xs font-medium text-gray-600">
            Evento <span class="text-red-500">*</span>
        </label>
        <div class="flex">
            <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                <i class="bi bi-calendar-event"></i>
            </span>
            <input
                class="w-full rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                list="permisosList"
                name="permiso"
                id="permiso"
                placeholder="Selecciona el evento a agregar"
                autocomplete="off"
                onkeypress="return event.keyCode != 13;"
                required
            >
        </div>
        <datalist id="permisosList">
            @foreach ($permisos as $permiso)
                <option value="{{ $permiso->id }}">
                    {{ $permiso->name }}
                </option>
            @endforeach
        </datalist>
    </div>
</x-modal>
