<!-- Modal Agregar Categoría -->
<div
    id="modalagregarcategoria"
    tabindex="-1"
    aria-hidden="true"
    class="fixed left-0 right-0 top-0 z-50 hidden h-screen w-full overflow-y-auto overflow-x-hidden p-4 md:inset-0"
>
    <div class="relative mx-auto mt-[5vh] w-full max-w-md">
        <div class="relative overflow-hidden rounded-2xl bg-transparent shadow-2xl">
            <div class="bg-gradient-to-r from-indigo-600 to-blue-600 px-4 pb-3 pt-3">
                <div class="flex items-center justify-between">
                    <h5 class="mb-0 text-lg font-semibold text-white">
                        <div class="flex items-center gap-3 pb-1">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white/20">
                                <i class="bi bi-collection"></i>
                            </div>
                            <span>Nueva Categoría</span>
                        </div>
                    </h5>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-sm text-white/70 transition-colors hover:bg-white/10 hover:text-white"
                        data-modal-hide="modalagregarcategoria"
                    >
                        <i class="bi bi-x-lg"></i>
                        <span class="sr-only">Cerrar</span>
                    </button>
                </div>
            </div>

            <!-- Body -->
            <div class="bg-white p-4">
                <form
                    action="{{ route('datos.categorytypepermissions.store') }}"
                    method="POST"
                    autocomplete="off"
                >
                    @csrf
                    <input
                        type="hidden"
                        name="type"
                        value="modal"
                    >

                    <!-- Nombre categoría -->
                    <div class="mb-3">
                        <label class="mb-1 block text-xs font-medium text-gray-600">
                            Nombre Categoría <span class="text-red-500">*</span>
                        </label>
                        <div class="flex">
                            <span
                                class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500"
                            >
                                <i class="bi bi-tag"></i>
                            </span>
                            <input
                                type="text"
                                name="name"
                                id="name"
                                value="{{ old('name') }}"
                                class="w-full rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                                placeholder="Escribe el nombre de la categoría"
                                autofocus
                                required
                            >
                        </div>
                        @error('name')
                            <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Nombre ruta -->
                    <div class="mb-3">
                        <label class="mb-1 block text-xs font-medium text-gray-600">
                            Nombre Ruta
                        </label>
                        <div class="flex">
                            <span
                                class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500"
                            >
                                <i class="bi bi-link-45deg"></i>
                            </span>
                            <input
                                type="text"
                                id="route_name"
                                name="route_name"
                                value="{{ old('route_name') }}"
                                class="w-full rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                                placeholder="Escribe el nombre de la ruta..."
                            >
                        </div>
                        @error('route_name')
                            <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Footer -->
                    <div class="flex justify-end gap-2 border-t border-gray-100 pt-3">
                        <button
                            type="button"
                            class="dsh-btn dsh-btn-secondary"
                            data-modal-hide="modalagregarcategoria"
                        >
                            <i class="bi bi-x-lg"></i>
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="dsh-btn dsh-btn-primary"
                        >
                            <i class="bi bi-check-lg"></i>
                            Agregar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
