{{--
    Confirmación de eliminación del explorador de Roles y permisos (módulos, categorías, pantallas, permisos).
    Lo abren y cierran los scripts de cada _step-* (crean su propio fondo bg-gray-900/75).
    Mismo estilo que el modal global de x-tablas.delete-row: tarjeta blanca centrada con toques rojos.
--}}
@props([
    'id' => 'modalConfirmarEliminar',
    'itemName' => 'elemento',
    'nombreId' => 'nombreElementoEliminar',
    'confirmarFunction' => 'confirmarEliminacion(event)',
    'cerrarFunction' => 'cerrarModalEliminar()',
])

<div
    id="{{ $id }}"
    tabindex="-1"
    aria-hidden="true"
    class="fixed left-0 right-0 top-0 z-[99999] hidden h-screen w-full overflow-y-auto overflow-x-hidden p-4 md:inset-0"
>
    <div class="flex min-h-full items-center justify-center">
        <div class="relative w-full max-w-md overflow-hidden rounded-[20px] bg-white shadow-2xl">

            <div class="relative p-6 text-center">
                <!-- Icono -->
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-red-50">
                    <i class="bi bi-exclamation-triangle text-2xl text-red-600"></i>
                </div>

                <!-- Título -->
                <h3 class="mb-2 text-lg font-bold text-gray-800">Eliminar {{ $itemName }}</h3>

                <p class="mb-6 text-sm font-light text-gray-500">
                    ¿Estás seguro de eliminar {{ strtolower($itemName) }}
                    <strong id="{{ $nombreId }}" class="font-semibold text-red-700"></strong>?
                    Esta acción no se puede deshacer.
                </p>

                <!-- Botones -->
                <div class="flex justify-center gap-2">
                    <button
                        type="button"
                        class="flex-1 rounded-full bg-gray-100 px-6 py-2.5 text-sm font-medium text-gray-900 transition-colors hover:bg-gray-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-300"
                        onclick="{{ $cerrarFunction }}"
                    >
                        <i class="bi bi-x-circle me-1"></i> Cancelar
                    </button>
                    <button
                        type="button"
                        class="flex-1 rounded-full bg-[#B8352D] px-6 py-2.5 text-sm font-medium text-white transition-colors hover:brightness-110"
                        onclick="{{ $confirmarFunction }}"
                    >
                        <i class="bi bi-trash me-1"></i> Eliminar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
