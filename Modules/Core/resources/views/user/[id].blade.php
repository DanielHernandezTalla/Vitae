<x-app title="Modificar Usuario">
    <x-header title="Modificar Usuario" />

    <div class="section-content-no-overflow">
        <!-- Componente para habilitar la edición -->
        <x-atoms.button-edition-hability route="datos.users.update" />

        <form method="POST" action="{{ route('datos.users.update', $user->id) }}">
            @csrf
            @method('PUT')

            <!-- Campo oculto para el ID del usuario -->
            <input type="hidden" name="page" value="{{ request()->page }}">
            <input type="hidden" name="id" value="{{ $user->id }}">

            <div class="flex flex-col md:flex-row gap-3 mb-3">
                <div class="xs:col-3">
                    <label for="id" class="form-label">Id usuario</label>
                    <input type="text" class="form-control" id="id" value="{{ $user->id }}" disabled>
                </div>
                <div class="col">
                    <label for="name" class="form-label">Nombre completo</label>
                    <input type="text" class="form-control" id="name" name="name"
                        value="{{ old('name') ?? $user->name }}" disabled data-undisabled>
                    @foreach ($errors->get('name') as $error)
                        <div class="form-text text-danger">{{ $error }}</div>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col md:flex-row gap-3 mb-3">
                <div class="col">
                    <label for="type_user_id" class="form-label">Tipo usuario</label>
                    <select class="form-select" name="type_user_id" disabled data-undisabled required>
                        <option value="">Elige un tipo de usuario</option>
                        @foreach ($type_users as $item)
                            <option value="{{ $item->id }}"
                                {{ $item->id == $user->type_user_id ? 'selected' : '' }}>
                                {{ $item->name }}</option>
                        @endforeach
                    </select>
                    @error('type_user_id')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div class="xs:col-3">
                    <label for="no_nomina" class="form-label">Numero nomina</label>
                    <input type="text" class="form-control" id="no_nomina" name="no_nomina"
                        value="{{ old('no_nomina') ?? $user->no_nomina }}" disabled data-undisabled
                        placeholder="123456">
                    @foreach ($errors->get('no_nomina') as $error)
                        <div class="form-text text-danger">{{ $error }}</div>
                    @endforeach
                </div>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Correo</label>
                <input type="email" class="form-control" id="email" name="email" value="{{ $user->email }}"
                    disabled data-undisabled>
                @foreach ($errors->get('email') as $error)
                    <div class="form-text text-danger">{{ $error }}</div>
                @endforeach
            </div>

            <div class="mb-3">
                <label for="email_heads" class="form-label"
                    title="El correo de los jefes es utilizado para notificar a más personas cuando solicites vacaciones">
                    Correos jefes</label>
                <input type="email_heads" class="form-control" id="email_heads" name="email_heads"
                    placeholder="Escribe el correo o correos de tus jefes..." value="{{ $user->email_heads }}" disabled
                    data-undisabled>
                @foreach ($errors->get('email_heads') as $error)
                    <div class="form-text text-danger">{{ $error }}</div>
                @endforeach
            </div>

            <div class="mb-3">
                <label class="form-label">Roles</label>
                <div class="relative">
                    <input type="text" id="searchRoles" class="form-control" placeholder="Buscar roles..."
                        oninput="filterRoles()" onfocus="showAllRoles()" disabled data-undisabled />
                    <input id="searchRolesHidden" type="hidden" name="idRols">
                    <div id="rolesList"
                        class="absolute z-10 mt-1 w-full bg-white border border-gray-300 rounded shadow-lg hidden">
                        @foreach ($roles as $rol)
                            <div class="flex items-center cursor-pointer role-option py-2 pl-3 pr-9"
                                data-value="{{ $rol->id }}">
                                <input type="checkbox" id="role-{{ $rol->id }}" class="mr-2"
                                    onclick="toggleRole('{{ $rol->id }}')"
                                    @if ($user->roles->pluck('id')->contains($rol->id)) checked @endif />
                                <label for="role-{{ $rol->id }}"
                                    class="block truncate">{{ $rol->name }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-2 selected-roles">
                    <!-- Mostrar roles seleccionados del usuario -->
                    @foreach ($user->roles as $userRole)
                        <span
                            class="inline-block bg-blue-100 text-blue-800 text-xs font-semibold mr-2 px-2.5 py-0.5 rounded">
                            {{ $userRole->name }}
                        </span>
                    @endforeach
                </div>

                @foreach ($errors->get('idRols') as $error)
                    <div class="form-text text-danger">{{ $error }}</div>
                @endforeach
            </div>

            <script>
                // Inicializar con los roles existentes
                const selectedRoles = new Set(@json($user->roles->pluck('id')));
                const searchRolesInput = document.getElementById('searchRolesHidden');
                searchRolesInput.value = Array.from(selectedRoles).join(', '); // Guardar los IDs en el input oculto

                function filterRoles() {
                    const query = document.getElementById('searchRoles').value.toLowerCase();
                    const options = document.querySelectorAll('.role-option');
                    const rolesList = document.getElementById('rolesList');

                    // Filtrar roles según la búsqueda
                    options.forEach(option => {
                        const text = option.innerText.toLowerCase();
                        option.style.display = text.includes(query) ? 'flex' : 'none';
                    });

                    // Mostrar la lista si hay texto en el input
                    rolesList.classList.toggle('hidden', query.length === 0);
                }

                function showAllRoles() {
                    const rolesList = document.getElementById('rolesList');
                    rolesList.classList.remove('hidden'); // Mostrar lista al enfocar
                }

                function toggleRole(roleId) {
                    const checkboxes = document.querySelectorAll('.role-option input[type="checkbox"]:checked');
                    selectedRoles.clear();
                    checkboxes.forEach(checkbox => {
                        selectedRoles.add(checkbox.id.split('-')[1]);
                    });
                    updateSelectedRoles(); // Actualizar roles seleccionados
                }

                function updateSelectedRoles() {
                    const selectedRolesContainer = document.querySelector('.selected-roles');
                    const searchRolesInput = document.getElementById('searchRolesHidden');
                    selectedRolesContainer.innerHTML = '';

                    // Crear una lista de roles seleccionados
                    const selectedRoleNames = [];

                    selectedRoles.forEach(roleId => {
                        const roleName = [...document.querySelectorAll('.role-option')].find(option => option.dataset
                            .value == roleId).innerText;
                        selectedRoleNames.push(roleName); // Usar el nombre en lugar del ID

                        const span = document.createElement('span');
                        span.className =
                            'inline-block bg-blue-100 text-blue-800 text-xs font-semibold mr-2 px-2.5 py-0.5 rounded';
                        span.innerText = roleName;
                        selectedRolesContainer.appendChild(span);
                    });

                    // Guardar los IDs en el input oculto
                    searchRolesInput.value = Array.from(selectedRoles).join(',');
                }

                // Cerrar la lista al hacer clic fuera
                document.addEventListener('click', (event) => {
                    const rolesList = document.getElementById('rolesList');
                    const input = document.getElementById('searchRoles');

                    if (!rolesList.contains(event.target) && event.target !== input) {
                        rolesList.classList.add('hidden');
                    }
                });
            </script>

            <div class="flex flex-col gap-0 mb-3">
                {{-- <div> --}}
                <div class="flex-1 flex items-center justify-between mb-2">
                    <label class="form-label">Afiliaciones</label>
                    <button
                        class="rounded-full bg-yellow-500 text-white text-sm py-1 px-2 hover:bg-yellow-600 disabled:opacity-50 disabled:bg-yellow-400"
                        disabled data-undisabled data-bs-toggle="modal" data-bs-target="#modalagregarafiliacion"
                        type="button">
                        {{ __('Agregar afiliación') }}<i class="ml-2 bi bi-plus-circle-dotted"></i>
                    </button>
                </div>
                <div class="flex gap-2 flex-wrap">
                    @foreach ($afiliaciones as $item)
                        <span id="badge-dismiss-default"
                            class="inline-flex items-center px-2 py-1 mb-2 text-sm font-bold text-blue-800 bg-blue-100 rounded"
                            disabled data-undisabled>
                            <div>
                                {{ $item->name }}
                                <small class="font-medium">{{ $item->serie_filial }}</small>
                            </div>
                            <button type="button"
                                class="button-delete items-center p-1 ms-2 text-sm text-blue-400 bg-transparent rounded-xs hover:bg-blue-200 hover:text-blue-900"
                                aria-label="Remove" data-afiliacion={{ $item->id }} data-bs-toggle="modal"
                                data-bs-target="#modaleliminarfiliacion">
                                <svg class="w-2 h-2" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                    fill="none" viewBox="0 0 14 14">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                        stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                                </svg>
                                <span class="sr-only">Remove badge</span>
                            </button>
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="row g-3">
                <div class="flex justify-end flex-wrap gap-4">
                    <button type="button" class="btn btn-form-cancel">Cancelar</button>
                    <button type="submit" class="btn btn-form-success" disabled data-undisabled>Enviar</button>
                </div>
            </div>
        </form>

        @include('core::user.modalagregarafiliacion')
        @include('core::user.modaleliminarfiliacion')
    </div>

    <script>
        document.addEventListener('click', e => {
            if (e.target.matches('.button-delete') || e.target.matches('.button-delete *')) {

                let IdAfiliacion = e.target.dataset.afiliacion || e.target.parentNode.dataset.afiliacion;
                console.log(IdAfiliacion);
                let form = document.getElementById('form-delete');
                form.IdAfiliacion.value = IdAfiliacion;
            }
        });
    </script>
</x-app>
