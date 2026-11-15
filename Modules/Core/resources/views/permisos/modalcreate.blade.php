<x-modal-ajax
    id="modalCrearEvento"
    title="Nuevo Evento"
    icon="bi bi-calendar-event"
    action="{{ route('datos.permissions.store') }}"
    method="POST"
    :reload-on-success="true"
>
    <!-- Body -->
    <div class="bg-white">
        <!-- Nombre evento -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Nombre Evento <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-calendar-event"></i>
                </span>
                <input
                    type="text"
                    name="route_name"
                    value="{{ old('route_name') }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre del evento..."
                    autofocus
                    tabindex="1"
                    required
                >
            </div>
            @error('route_name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Ruta -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Ruta <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-signpost"></i>
                </span>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la ruta"
                    tabindex="2"
                    required
                >
            </div>
            @error('name')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Módulo -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Módulo <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-box"></i>
                </span>
                <select
                    id="selectModuloEvento"
                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    tabindex="3"
                >
                    <option value="">Elige un módulo</option>
                    @foreach ($modulos_loc as $modulo)
                        <option value="{{ $modulo->id }}">
                            {{ $modulo->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Categoría -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Categoría <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-collection"></i>
                </span>
                <select
                    id="selectCategoriaEvento"
                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    tabindex="4"
                    disabled
                >
                    <option value="">Primero elige un módulo</option>
                </select>
            </div>
        </div>

        <!-- Pantalla -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Pantalla <span class="text-red-500">*</span>
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-window-stack"></i>
                </span>
                <select
                    id="selectPantallaEvento"
                    name="type_permissions_id"
                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    tabindex="5"
                    disabled
                    required
                >
                    <option value="">Primero elige una categoría</option>
                </select>
            </div>
            @error('type_permissions_id')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <!-- Orden -->
        <div class="mb-3">
            <label class="mb-1 block text-xs font-medium text-gray-600">
                Orden
            </label>
            <div class="flex">
                <span
                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                    <i class="bi bi-sort-numeric-down"></i>
                </span>
                <input
                    type="number"
                    name="orden"
                    value="{{ old('orden') }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Número de orden"
                    min="0"
                    tabindex="6"
                >
            </div>
            @error('orden')
                <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>
    </div>
</x-modal-ajax>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectModulo = document.getElementById('selectModuloEvento');
        const selectCategoria = document.getElementById('selectCategoriaEvento');
        const selectPantalla = document.getElementById('selectPantallaEvento');

        // Datos pasados desde PHP
        const categoriasPorModulo = @json($categorias->groupBy('modulo_id'));
        const pantallasPorCategoria = @json($pantallas->groupBy('category_type_permissions_id'));

        selectModulo?.addEventListener('change', function() {
            const moduloId = this.value;

            // Reset categorías y pantallas
            selectCategoria.innerHTML = '<option value="">Elige una categoría</option>';
            selectPantalla.innerHTML = '<option value="">Primero elige una categoría</option>';
            selectPantalla.disabled = true;

            if (moduloId) {
                const categoriasFiltradas = categoriasPorModulo[moduloId] || [];

                categoriasFiltradas.forEach(categoria => {
                    const option = document.createElement('option');
                    option.value = categoria.id;
                    option.textContent = categoria.name;
                    selectCategoria.appendChild(option);
                });

                selectCategoria.disabled = false;
            } else {
                selectCategoria.disabled = true;
                selectCategoria.innerHTML = '<option value="">Primero elige un módulo</option>';
            }
        });

        selectCategoria?.addEventListener('change', function() {
            const categoriaId = this.value;

            // Reset pantallas
            selectPantalla.innerHTML = '<option value="">Elige una pantalla</option>';

            if (categoriaId) {
                const pantallasFiltradas = pantallasPorCategoria[categoriaId] || [];

                pantallasFiltradas.forEach(pantalla => {
                    const option = document.createElement('option');
                    option.value = pantalla.id;
                    option.textContent = pantalla.name;
                    selectPantalla.appendChild(option);
                });

                selectPantalla.disabled = false;
            } else {
                selectPantalla.disabled = true;
            }
        });
    });
</script>
