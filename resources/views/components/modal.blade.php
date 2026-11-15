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
    'headerGradient' => 'from-mtiss-600 to-mtiss-700',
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
        <div class="relative overflow-hidden rounded-2xl bg-transparent shadow-2xl ring-1 ring-black/5">
            <!-- Header -->
            <div class="{{ $headerGradient }} relative overflow-hidden bg-gradient-to-r px-4 pb-4 pt-3">
                {{-- Toques sutiles: círculos decorativos y línea de acento índigo → Kowi (como x-modal-ajax) --}}
                <span class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-white/10" aria-hidden="true"></span>
                <span class="pointer-events-none absolute -bottom-12 right-20 h-20 w-20 rounded-full bg-white/10" aria-hidden="true"></span>
                <span class="absolute inset-x-0 bottom-0 h-1 bg-gradient-to-r from-indigo-300/70 via-blue-200/60 to-kowi-400" aria-hidden="true"></span>

                <h5 class="relative mb-0 text-lg font-semibold text-white">
                    <div class="flex items-center gap-3 pb-1">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-white/20 shadow-sm ring-1 ring-white/30">
                            <i class="{{ $icon }}"></i>
                        </div>
                        <span>{{ $title }}</span>
                    </div>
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
                <div class="border-t border-slate-100 bg-slate-50 px-4 py-3">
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
