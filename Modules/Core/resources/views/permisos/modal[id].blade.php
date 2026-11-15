@php
    // Buscar el módulo por nombre
    $moduloSeleccionado = $modulos_loc->firstWhere('name', $permission->modulo);
    $moduloId = $moduloSeleccionado ? $moduloSeleccionado->id : '';

    // Buscar la categoría por nombre
    $categoriaSeleccionada = $categorias->firstWhere('name', $permission->categoria);
    $categoriaId = $categoriaSeleccionada ? $categoriaSeleccionada->id : '';

    // Buscar la pantalla por nombre
    $pantallaSeleccionada = $pantallas->firstWhere('name', $permission->type);
    $pantallaId = $pantallaSeleccionada ? $pantallaSeleccionada->id : '';
@endphp

<x-modal-ajax
    id="modalEditarEvento{{ $permission->id }}"
    title="Modificar Evento"
    icon="bi bi-calendar-event"
    action="{{ route('datos.permissions.update', $permission->id) }}"
    method="PUT"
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
                    value="{{ old('route_name') ?? $permission->route_name }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre del evento..."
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
                    value="{{ old('name') ?? $permission->name }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Escribe el nombre de la ruta"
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
                    id="selectModuloEdit{{ $permission->id }}"
                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    data-selected="{{ $moduloId }}"
                >
                    <option value="">Elige un módulo</option>
                    @foreach ($modulos_loc as $modulo)
                        <option
                            value="{{ $modulo->id }}"
                            {{ $modulo->id == $moduloId ? 'selected' : '' }}
                        >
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
                    id="selectCategoriaEdit{{ $permission->id }}"
                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    data-selected="{{ $categoriaId }}"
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
                    id="selectPantallaEdit{{ $permission->id }}"
                    name="type_permissions_id"
                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    data-selected="{{ $pantallaId }}"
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
                    value="{{ old('orden') ?? $permission->orden }}"
                    class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    placeholder="Número de orden"
                    min="0"
                >
            </div>
        </div>
    </div>
</x-modal-ajax>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modalId = '{{ $permission->id }}';
        const selectModulo = document.getElementById(`selectModuloEdit${modalId}`);
        const selectCategoria = document.getElementById(`selectCategoriaEdit${modalId}`);
        const selectPantalla = document.getElementById(`selectPantallaEdit${modalId}`);

        if (!selectModulo || !selectCategoria || !selectPantalla) return;

        const categoriasPorModulo = @json($categorias->groupBy('modulo_id'));
        const pantallasPorCategoria = @json($pantallas->groupBy('category_type_permissions_id'));

        function cargarCategorias() {
            const moduloId = selectModulo.value;
            const categoriaSeleccionada = selectCategoria.dataset.selected;

            selectCategoria.innerHTML = '<option value="">Elige una categoría</option>';

            if (moduloId) {
                const categoriasFiltradas = categoriasPorModulo[moduloId] || [];

                categoriasFiltradas.forEach(categoria => {
                    const option = document.createElement('option');
                    option.value = categoria.id;
                    option.textContent = categoria.name;
                    if (categoria.id == categoriaSeleccionada) {
                        option.selected = true;
                    }
                    selectCategoria.appendChild(option);
                });

                selectCategoria.disabled = false;
            } else {
                selectCategoria.disabled = true;
                selectCategoria.innerHTML = '<option value="">Primero elige un módulo</option>';
            }

            cargarPantallas();
        }

        function cargarPantallas() {
            const categoriaId = selectCategoria.value;
            const pantallaSeleccionada = selectPantalla.dataset.selected;

            selectPantalla.innerHTML = '<option value="">Elige una pantalla</option>';

            if (categoriaId) {
                const pantallasFiltradas = pantallasPorCategoria[categoriaId] || [];

                pantallasFiltradas.forEach(pantalla => {
                    const option = document.createElement('option');
                    option.value = pantalla.id;
                    option.textContent = pantalla.name;
                    if (pantalla.id == pantallaSeleccionada) {
                        option.selected = true;
                    }
                    selectPantalla.appendChild(option);
                });

                selectPantalla.disabled = false;
            } else {
                selectPantalla.disabled = true;
                selectPantalla.innerHTML = '<option value="">Primero elige una categoría</option>';
            }
        }

        selectModulo.addEventListener('change', cargarCategorias);
        selectCategoria.addEventListener('change', cargarPantallas);

        // Cargar al abrir el modal
        cargarCategorias();
    });
</script>
