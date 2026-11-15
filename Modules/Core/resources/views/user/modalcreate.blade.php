<x-modal-ajax
    id="modalCrearUsuario"
    title="Nuevo Usuario"
    icon="bi bi-person-plus"
    action="{{ route('datos.users.store') }}"
    method="POST"
    :reload-on-success="true"
>
    <!-- Body -->
    <div class="bg-white">
        {{-- Buscar al empleado en Vacaciones (por nombre o nómina) y llenar el formulario --}}
        <div
            class="mb-4 rounded-xl border border-indigo-100 bg-indigo-50/60 p-3"
            x-data="buscadorEmpleado(@js(route('datos.users.buscarEmpleado')))"
            @click.outside="abierto = false"
        >
            <label for="buscarEmpleado" class="mb-1 block text-xs font-semibold text-indigo-700">
                Buscar empleado
            </label>
            <div class="relative">
                <div class="flex">
                    <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-white px-3 text-gray-500">
                        <i class="bi" :class="cargando ? 'bi-arrow-repeat animate-spin' : 'bi-search'"></i>
                    </span>
                    <input
                        type="text"
                        id="buscarEmpleado"
                        x-model="texto"
                        @input.debounce.300ms="buscar()"
                        @focus="abierto = resultados.length > 0"
                        @keydown.escape.stop="abierto = false"
                        autocomplete="off"
                        class="w-full rounded-e-md border border-l-0 border-gray-300 bg-white px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        placeholder="Nombre o número de nómina"
                    >
                </div>

                {{-- Resultados --}}
                <div
                    x-show="abierto"
                    x-cloak
                    class="absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-y-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg"
                >
                    <template x-for="e in resultados" :key="e.nomina">
                        <button
                            type="button"
                            @click="elegir(e)"
                            :disabled="!!e.usuario"
                            class="flex w-full items-start gap-2.5 px-3 py-2 text-left hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:bg-transparent"
                        >
                            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                                <i class="bi bi-person"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-xs font-semibold text-gray-800" x-text="e.nombre"></span>
                                <span class="block truncate text-[11px] text-gray-500" x-text="'Nómina ' + e.nomina + (e.puesto ? ' · ' + e.puesto : '')"></span>
                            </span>
                            <span x-show="e.usuario" class="dsh-badge dsh-badge-yellow shrink-0" :title="e.usuario ? 'Usuario: ' + e.usuario.nombre : ''">Ya tiene usuario</span>
                        </button>
                    </template>
                    <p x-show="!resultados.length" class="m-0 px-3 py-2 text-xs text-gray-500" x-text="mensaje"></p>
                </div>
            </div>
            <p x-show="elegido" x-cloak class="m-0 mt-2 flex items-center gap-1.5 text-[11px] text-indigo-700">
                <i class="bi bi-check-circle-fill"></i>
                <span x-text="elegido"></span>
            </p>
            <p x-show="!elegido" class="m-0 mt-2 text-[11px] text-gray-500">
                Llena nombre, nómina y correos con los datos de Vacaciones. Revísalos antes de guardar.
            </p>
        </div>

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

        <div class="mb-3 grid grid-cols-12 gap-3">
            <div class="col-span-6">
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
                        value="{{ old('extension') }}"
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

        <!-- Correos jefes -->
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
                    id="emailHeads"
                    name="email_heads"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Correos de tus jefes"
                    tabindex="5"
                >
            </div>
            @error('email_heads')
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

<script>
    // Buscador de empleados del alta de usuario: consulta Vacaciones y llena el formulario
    function buscadorEmpleado(url) {
        return {
            texto: '', resultados: [], abierto: false, cargando: false, mensaje: '', elegido: '', control: null,
            async buscar() {
                const q = this.texto.trim();
                this.control?.abort();
                if (q.length < 2) { this.resultados = []; this.abierto = false; return; }
                this.control = new AbortController();
                this.cargando = true;
                try {
                    const r = await fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, signal: this.control.signal });
                    const datos = await r.json();
                    this.resultados = r.ok ? datos.empleados : [];
                    this.mensaje = r.ok ? 'No se encontró ningún empleado con «' + q + '».' : (datos.message || 'No se pudo buscar.');
                    this.abierto = true;
                } catch (e) {
                    if (e.name !== 'AbortError') { this.resultados = []; this.mensaje = 'No se pudo buscar. Intenta de nuevo.'; this.abierto = true; }
                } finally {
                    this.cargando = false;
                }
            },
            elegir(e) {
                if (e.usuario) return;
                const poner = (id, valor) => {
                    const campo = document.getElementById(id);
                    if (!campo || valor == null) return;
                    campo.value = valor;
                    campo.dispatchEvent(new Event('input', { bubbles: true }));
                };
                poner('nomUsuario', e.nombre);
                poner('noNomina', e.nomina);
                poner('correo', e.correo);
                poner('emailHeads', e.correo_jefe);
                this.elegido = 'Datos de ' + e.nombre + (e.puesto ? ' · ' + e.puesto : '') + (e.correo ? '' : ' (sin correo en Vacaciones: captúralo)');
                this.texto = '';
                this.resultados = [];
                this.abierto = false;
            },
        };
    }
</script>
