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
        <div class="relative w-full max-w-md overflow-hidden rounded-2xl bg-gradient-to-b from-red-50 via-white to-white shadow-2xl ring-1 ring-red-100">
            {{-- Barra superior (rojo → Kowi) y círculos decorativos --}}
            <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-red-500 via-rose-500 to-kowi-500" aria-hidden="true"></span>
            <span class="pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-red-100/50" aria-hidden="true"></span>
            <span class="pointer-events-none absolute -left-10 top-16 h-24 w-24 rounded-full bg-rose-100/40" aria-hidden="true"></span>

            <div class="relative p-6 text-center">
                <!-- Icono -->
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-red-100 to-rose-50 shadow-sm ring-4 ring-red-50">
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
                        class="flex-1 rounded-lg border border-gray-200 bg-white px-6 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-300"
                        onclick="{{ $cerrarFunction }}"
                    >
                        <i class="bi bi-x-circle me-1"></i> Cancelar
                    </button>
                    <button
                        type="button"
                        class="flex-1 rounded-lg bg-gradient-to-r from-red-600 to-rose-600 px-6 py-2.5 text-sm font-medium text-white shadow-md shadow-red-200 transition-all hover:from-red-700 hover:to-rose-700 hover:shadow-lg"
                        onclick="{{ $confirmarFunction }}"
                    >
                        <i class="bi bi-trash me-1"></i> Eliminar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
