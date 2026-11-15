<!-- Modal Crear Pantalla -->
<div
    id="modalagregarpantalla"
    tabindex="-1"
    aria-hidden="true"
    class="fixed left-0 right-0 top-0 z-50 hidden h-screen w-full overflow-y-auto overflow-x-hidden p-4 md:inset-0"
>
    <div class="relative mx-auto mt-[1vh] w-full max-w-lg">
        <!-- Contenido del modal -->
        <div class="relative rounded-2xl bg-white shadow-2xl"> {{-- Quitar overflow-hidden --}}
            <!-- Header con gradiente -->
            <div class="rounded-t-2xl bg-gradient-to-r from-indigo-600 to-purple-600 px-4 pb-3 pt-3">
                <div class="flex items-center justify-between">
                    <h5 class="mb-0 text-lg font-semibold text-white">
                        <div class="flex items-center gap-3 pb-1">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white/20">
                                <i class="bi bi-window-stack"></i>
                            </div>
                            <span>Nueva Pantalla</span>
                        </div>
                    </h5>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-sm text-white/70 transition-colors hover:bg-white/10 hover:text-white"
                        data-modal-hide="modalagregarpantalla"
                    >
                        <i class="bi bi-x-lg"></i>
                        <span class="sr-only">Cerrar</span>
                    </button>
                </div>
            </div>

            <!-- Body -->
            <div class="rounded-b-2xl bg-white p-4">
                <form
                    action="{{ route('datos.typepermissions.store') }}"
                    method="POST"
                    autocomplete="off"
                >
                    @csrf

                    <!-- Grid de 2 columnas para optimizar espacio -->
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <!-- Nombre pantalla -->
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                Nombre Pantalla <span class="text-red-500">*</span>
                            </label>
                            <div class="flex">
                                <span
                                    class="inline-flex items-center rounded-l-lg border border-gray-300 bg-gray-50 px-3 text-gray-500"
                                >
                                    <i class="bi bi-window-stack"></i>
                                </span>
                                <input
                                    type="text"
                                    name="name"
                                    value="{{ old('name') }}"
                                    class="w-full rounded-r-lg border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                                    placeholder="Nombre de la pantalla"
                                    autofocus
                                    tabindex="1"
                                    required
                                >
                            </div>
                            @error('name')
                                <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Nombre ruta -->
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                Nombre Ruta <span class="text-red-500">*</span>
                            </label>
                            <div class="flex">
                                <span
                                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500"
                                >
                                    <i class="bi bi-signpost"></i>
                                </span>
                                <input
                                    type="text"
                                    name="route_name"
                                    value="{{ old('route_name') }}"
                                    class="w-full rounded-r-lg border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                                    placeholder="nombre.de.la.ruta"
                                    tabindex="2"
                                    required
                                >
                            </div>
                            @error('route_name')
                                <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Categoría -->
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                Categoría <span class="text-red-500">*</span>
                            </label>
                            <div class="flex">
                                <span
                                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500"
                                >
                                    <i class="bi bi-collection"></i>
                                </span>
                                <select
                                    name="categoria_id"
                                    class="w-full cursor-pointer rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                                    tabindex="3"
                                    required
                                >
                                    <option value="">Elige una categoría</option>
                                    @foreach ($categorias as $item)
                                        <option
                                            value="{{ $item->id }}"
                                            {{ (old('categoria_id') ?? ($categoria ?? '')) == $item->id ? 'selected' : '' }}
                                        >
                                            {{ $item->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('categoria_id')
                                <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Orden -->
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                Orden
                            </label>
                            <div class="flex">
                                <span
                                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500"
                                >
                                    <i class="bi bi-sort-numeric-down"></i>
                                </span>
                                <input
                                    type="number"
                                    name="orden"
                                    value="{{ old('orden') }}"
                                    class="w-full rounded-r-lg border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                                    placeholder="0"
                                    min="0"
                                    tabindex="4"
                                >
                            </div>
                            @error('orden')
                                <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                            @enderror
                        </div>
                        <x-form.icon-picker
                            name="icon"
                            :value="old('icon')"
                        />
                        <!-- Icono -->
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                Icono
                            </label>
                            <div class="flex">
                                <span
                                    class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500"
                                >
                                    <i class="bi bi-emoji-smile"></i>
                                </span>
                                <input
                                    type="text"
                                    name="icon"
                                    value="{{ old('icon') }}"
                                    class="w-full rounded-r-lg border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                                    placeholder="bi-window-stack"
                                    tabindex="5"
                                >
                            </div>
                            @error('icon')
                                <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Color -->
                        <x-form.color-picker
                            name="color"
                            :value="old('color')"
                        />
                    </div>
                    <!-- Footer -->
                    <div class="mt-4 flex justify-end gap-2 border-t border-gray-100 pt-3">
                        <button
                            type="button"
                            class="dsh-btn dsh-btn-secondary"
                            data-modal-hide="modalCrearPantalla"
                        >
                            <i class="bi bi-x-lg"></i>
                            Cancelar
                        </button>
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
        </div>
    </div>
</div>
