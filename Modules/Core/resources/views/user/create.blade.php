@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();
@endphp

<x-app-module-layout title="Nuevo Usuario">
    <div class="dsh-card m-4">
        <x-page-header
            title="Nuevo Usuario"
            :button="['name' => 'Volver', 'url' => 'datos.users.index', 'color' => 'secondary', 'icon' => 'arrow-left']"
        />

        <form
            action="{{ route('datos.users.store') }}"
            method="POST"
        >
            @csrf

            {{-- Nombre completo --}}
            <x-form.group>
                <x-form.text
                    name="name"
                    label="Nombre completo"
                    icon="person"
                    placeholder="Escribe el nombre completo"
                    :value="old('name')"
                    autofocus
                />
            </x-form.group>

            {{-- Tipo usuario y Nómina --}}
            <x-form.group>
                <x-form.select
                    name="type_user_id"
                    label="Tipo usuario"
                    icon="person-gear"
                    placeholder="Elige un tipo de usuario"
                    :options="$type_users->pluck('name', 'id')->toArray()"
                    :selected="old('type_user_id')"
                />
                <x-form.text
                    name="no_nomina"
                    label="Número nómina"
                    icon="hash"
                    placeholder="123456"
                    :value="old('no_nomina')"
                />
            </x-form.group>

            {{-- Roles con buscador --}}
            <div class="mb-3">
                <label class="mb-0.5 block text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <i class="bi bi-shield-lock mr-1"></i>
                    Roles
                </label>
                <div class="relative">
                    <i
                        class="bi bi-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                    <input
                        type="text"
                        id="searchRoles"
                        class="w-full rounded-md border border-gray-300 py-1.5 pl-11 pr-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        placeholder="Buscar roles..."
                        oninput="filterRoles()"
                        onfocus="showAllRoles()"
                    >
                    <input
                        id="searchRolesHidden"
                        type="hidden"
                        name="idRols"
                    >
                    <div
                        id="rolesList"
                        class="absolute z-10 mt-1 hidden max-h-40 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                    >
                        @foreach ($roles as $rol)
                            <div
                                class="role-option flex cursor-pointer items-center px-3 py-1.5 hover:bg-gray-50"
                                data-value="{{ $rol->id }}"
                            >
                                <input
                                    type="checkbox"
                                    id="role-{{ $rol->id }}"
                                    class="mr-2"
                                    onclick="toggleRole('{{ $rol->id }}')"
                                />
                                <label
                                    for="role-{{ $rol->id }}"
                                    class="block truncate text-xs text-gray-700"
                                >{{ $rol->name }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="selected-roles mt-2 flex flex-wrap gap-1"></div>

                @foreach ($errors->get('idRols') as $error)
                    <div class="mt-1 text-xs text-red-600">{{ $error }}</div>
                @endforeach
            </div>

            {{-- Correo y Correos jefes --}}
            <x-form.group>
                <x-form.text
                    name="email"
                    label="Correo"
                    icon="envelope"
                    placeholder="Escribe tu correo"
                    :value="old('email')"
                />
                <x-form.text
                    name="email_heads"
                    label="Correos jefes"
                    icon="envelope-plus"
                    placeholder="Escribe el o los correos de tus jefes"
                    :value="old('email_heads')"
                />
            </x-form.group>

            {{-- Botones --}}
            <div class="mt-4 flex justify-end gap-2">
                <a
                    href="{{ route('datos.users.index') }}"
                    class="dsh-btn dsh-btn-secondary"
                >
                    <i class="bi bi-x-lg"></i>
                    Cancelar
                </a>
                <button
                    type="submit"
                    class="dsh-btn dsh-btn-primary"
                >
                    <i class="bi bi-check-lg"></i>
                    Guardar
                </button>
            </div>
        </form>
    </div>
</x-app-module-layout>

<script>
    // Inicializar un conjunto vacío para el registro de nuevos usuarios
    const selectedRoles = new Set();

    // Filtrar roles según la entrada del usuario
    function filterRoles() {
        const query = document.getElementById('searchRoles').value.toLowerCase();
        const options = document.querySelectorAll('.role-option');
        const rolesList = document.getElementById('rolesList');

        options.forEach(option => {
            const text = option.innerText.toLowerCase();
            option.style.display = text.includes(query) ? 'flex' : 'none';
        });

        // Mostrar la lista si hay texto en el campo de búsqueda
        rolesList.classList.toggle('hidden', query.length === 0);
    }

    // Mostrar todos los roles al hacer foco en el campo de búsqueda
    function showAllRoles() {
        const rolesList = document.getElementById('rolesList');
        rolesList.classList.remove('hidden');
    }

    // Alternar la selección de un rol
    function toggleRole(roleId) {
        const checkbox = document.getElementById(`role-${roleId}`);
        if (checkbox.checked) {
            selectedRoles.add(roleId);
        } else {
            selectedRoles.delete(roleId);
        }
        updateSelectedRoles();
    }

    // Actualizar la visualización de roles seleccionados
    function updateSelectedRoles() {
        const selectedRolesContainer = document.querySelector('.selected-roles');
        const searchRolesInput = document.getElementById('searchRolesHidden');
        selectedRolesContainer.innerHTML = '';

        selectedRoles.forEach(roleId => {
            const roleName = [...document.querySelectorAll('.role-option')].find(option => option.dataset
                .value == roleId).innerText.trim();

            const span = document.createElement('span');
            span.className = 'dsh-badge dsh-badge-indigo';
            span.innerText = roleName;
            selectedRolesContainer.appendChild(span);
        });

        searchRolesInput.value = Array.from(selectedRoles).join(',');
    }

    // Cerrar la lista al hacer clic fuera de ella
    document.addEventListener('click', (event) => {
        const rolesList = document.getElementById('rolesList');
        const input = document.getElementById('searchRoles');

        if (!rolesList.contains(event.target) && event.target !== input) {
            rolesList.classList.add('hidden');
        }
    });
</script>
