<!-- resources/views/components/modal.blade.php -->
{{--
    Modal con formulario normal (sin AJAX). Mismo estilo que x-modal-ajax.
    Crea su propia instancia de Flowbite (fondo bg-gray-900/75, igual que los demás modales):
    el botón que lo abre solo necesita data-modal-toggle="{id}" (sin data-modal-target).
--}}
@props([
    'id' => 'modal',
    'title' => 'Modal',
    'icon' => 'bi bi-file-earmark',
    'action' => '',
    'method' => 'POST',
    'maxWidth' => 'max-w-lg',
    'submitText' => 'Guardar',
    'submitIcon' => 'bi bi-check-lg',
    // Clase del botón de enviar (p. ej. dsh-btn-danger para confirmar un borrado)
    'submitClass' => 'dsh-btn-primary',
    'cancelText' => 'Cancelar',
    'cancelIcon' => 'bi bi-x-lg',
    // multipart/form-data para formularios con archivos
    'enctype' => null,
])

<div
    id="{{ $id }}"
    tabindex="-1"
    aria-hidden="true"
    class="modal-formulario fixed left-0 right-0 top-0 z-50 hidden h-screen w-full overflow-y-auto overflow-x-hidden p-4 md:inset-0"
>
    <div class="{{ $maxWidth }} relative mx-auto mt-[1vh] w-full">
        <div class="relative overflow-hidden rounded-[20px] bg-white shadow-2xl">
            <!-- Header -->
            <div class="relative border-b border-gray-100 bg-white px-5 pb-3 pt-4">
                <h5 class="m-0 flex items-center gap-3 pr-8 text-lg font-semibold text-gray-900">
                    <i class="{{ $icon }} text-indigo-600"></i>
                    <span>{{ $title }}</span>
                </h5>
            </div>

            <!-- Form -->
            <form
                action="{{ $action }}"
                method="POST"
                autocomplete="off"
                @if ($enctype) enctype="{{ $enctype }}" @endif
            >
                @csrf

                @if ($method !== 'POST')
                    @method($method)
                @endif

                <!-- Contenido del modal -->
                <div class="bg-white p-4">
                    {{ $slot }}
                </div>

                <!-- Footer -->
                <div class="border-t border-gray-100 bg-white px-4 py-3">
                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            class="dsh-btn dsh-btn-secondary"
                            data-modal-hide="{{ $id }}"
                        >
                            <i class="{{ $cancelIcon }}"></i>
                            {{ $cancelText }}
                        </button>
                        <button
                            type="submit"
                            class="dsh-btn {{ $submitClass }}"
                        >
                            <i class="{{ $submitIcon }}"></i>
                            {{ $submitText }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            // Instancias propias (antes de que Flowbite conecte data-modal-toggle / data-modal-hide en 'load')
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.modal-formulario').forEach(function(modalEl) {
                    if (typeof Modal === 'undefined') return;
                    new Modal(modalEl, {
                        placement: 'center',
                        backdrop: 'dynamic',
                        backdropClasses: 'bg-gray-900/75 fixed inset-0 z-40',
                        closable: true,
                    });
                });
            });
        </script>
    @endpush
@endonce
