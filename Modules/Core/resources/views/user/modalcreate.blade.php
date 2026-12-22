<x-modal-ajax
    id="modalCrearUsuario"
    title="Nuevo Usuario"
    icon="bi bi-person-plus"
    action="{{ route('datos.users.store') }}"
    method="POST"
>
    <!-- Body -->
    <div class="bg-white">
        <!-- Nombre de usuario -->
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
                    id="nomUsuario"
                    name="name"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre completo"
                    tabindex="1"
                    required
                >
            </div>
            @error('name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <div class="mb-3">
            <div>
                <!-- Número de Nómina -->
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
                        id="noNomina"
                        name="no_nomina"
                        class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        placeholder="123456"
                        tabindex="3"
                    >
                </div>
            </div>

        </div>

        <!-- Correo -->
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
                    id="correo"
                    name="email"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el correo"
                    tabindex="4"
                    required
                >
            </div>
            @error('email')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Roles con buscador -->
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
                        >
                        <span class="text-xs text-gray-700">{{ $rol->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>
</x-modal-ajax>

<!-- Script para el buscador de roles -->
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

        // Este modal ya no trae el buscador de roles: sin él, el listener fallaba en cada clic
        if (!rolesList) return;

        if (!rolesList.contains(event.target) && event.target !== input) {
            rolesList.classList.add('hidden');
        }
    });
</script>
