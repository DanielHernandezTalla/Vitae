<x-modal-ajax
    id="modalEditarUsuario{{ $user->id }}"
    title="Modificar Usuario"
    icon="bi bi-person-gear"
    action="{{ route('datos.users.update', $user->id) }}"
    method="PUT"
    submitText="Guardar cambios"
    :reload-on-success="true"
>
    <div class="bg-white">
        {{-- Campo oculto para el ID y página --}}
        <input
            type="hidden"
            name="page"
            value="{{ request()->page }}"
        >

        <input
            type="hidden"
            name="id"
            value="{{ $user->id }}"
        >

        {{-- Nombre de usuario --}}
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre de Usuario <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-person"></i>
                </span>
                <input
                    type="text"
                    name="name"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre completo"
                    value="{{ old('name', $user->name) }}"
                    required
                >
            </div>
            @error('name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <div class="mb-3 grid grid-cols-12 gap-3">
            <div class="col-span-6">
                {{-- Número de Nómina --}}
                <label class="mb-1 block text-xs font-medium text-gray-600">
                    Nómina
                </label>
                <div class="flex">
                    <span
                        class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500"
                    >
                        <i class="bi bi-hash"></i>
                    </span>
                    <input
                        type="text"
                        name="no_nomina"
                        class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        placeholder="123456"
                        value="{{ old('no_nomina', $user->no_nomina) }}"
                    >
                </div>
            </div>

            <div class="col-span-6">
                {{-- Extensión telefónica --}}
                <label class="mb-1 block text-xs font-medium text-gray-600">
                    Extensión
                </label>
                <div class="flex">
                    <span
                        class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500"
                    >
                        <i class="bi bi-telephone"></i>
                    </span>
                    <input
                        type="text"
                        name="extension"
                        inputmode="numeric"
                        maxlength="10"
                        class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        placeholder="1234"
                        value="{{ old('extension', $user->extension) }}"
                    >
                </div>
            </div>
        </div>

        {{-- Correo --}}
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Correo <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-envelope"></i>
                </span>
                <input
                    type="email"
                    name="email"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el correo"
                    value="{{ old('email', $user->email) }}"
                    required
                >
            </div>
            @error('email')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        {{-- Correos jefes --}}
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Correos jefes
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-envelope-plus"></i>
                </span>
                <input
                    type="text"
                    name="email_heads"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Correos de tus jefes"
                    value="{{ old('email_heads', $user->email_heads) }}"
                >
            </div>
            @error('email_heads')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        {{-- Roles con checkboxes --}}
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                <i class="bi bi-shield-lock mr-1"></i>
                Roles
            </label>
            <div
                class="grid max-h-40 grid-cols-1 gap-2 overflow-y-auto rounded-md border border-gray-300 bg-white p-3 sm:grid-cols-2">
                @foreach ($roles as $rol)
                    <label class="flex cursor-pointer items-center rounded p-1 hover:bg-gray-50">
                        <input
                            type="checkbox"
                            name="roles[]"
                            value="{{ $rol->id }}"
                            class="mr-2 rounded border-gray-300 text-indigo-500 focus:ring-indigo-500"
                            {{ $user->roles->contains($rol->id) ? 'checked' : '' }}
                        >
                        <span class="text-xs text-gray-700">{{ $rol->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>
</x-modal-ajax>
