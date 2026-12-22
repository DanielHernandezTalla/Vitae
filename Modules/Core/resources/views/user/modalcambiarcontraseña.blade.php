<x-modal-ajax
    id="modalcambiarcontraseña{{ $user->id }}"
    :title="'Cambiar contraseña de ' . $user->name"
    icon="bi bi-person-lock"
    action="{{ route('datos.users.password', $user->id) }}"
    method="PUT"
>
    <div class="bg-white">
        <!-- Contraseña -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Contraseña nueva <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-lock"></i>
                </span>
                <input
                    type="password"
                    autocomplete="new-password"
                    name="password"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Mayúscula, minúscula, número y símbolo"
                >
            </div>
            @error('password')
                <div class="mt-1 text-xs text-red-500">{{ $message }}</div>
            @enderror
            <div class="password-error{{ $user->id }} mt-1 text-xs text-red-500"></div>
        </div>

        <!-- Confirmar contraseña -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Confirmar contraseña <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-lock-fill"></i>
                </span>
                <input
                    type="password"
                    autocomplete="new-password"
                    name="password_confirmation"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escríbela otra vez"
                >
            </div>
            @error('password_confirmation')
                <div class="mt-1 text-xs text-red-500">{{ $message }}</div>
            @enderror
            <div class="password-confirmation-error{{ $user->id }} mt-1 text-xs text-red-500"></div>
        </div>
    </div>
</x-modal-ajax>
