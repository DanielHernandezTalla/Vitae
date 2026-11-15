@props([
    'id' => 'modalEditar',
    'title' => 'Modificar Registro',
    'icon' => 'bi-pencil-square',
    'formId' => 'formEditar',
    'targetContainer' => '',
])

<div
    id="{{ $id }}"
    tabindex="-1"
    aria-hidden="true"
    class="modal-editar-generico fixed left-0 right-0 top-0 z-50 hidden h-screen w-full overflow-y-auto overflow-x-hidden p-4 md:inset-0"
>
    <div class="relative mx-auto mt-[1vh] w-full max-w-lg">
        <div class="bg-gradient relative overflow-hidden rounded-2xl shadow-2xl">
            {{-- Header --}}
            <div class="bg-gradient-to-r from-mtiss-600 to-mtiss-700 px-4 pb-3 pt-3">
                <h5 class="mb-0 text-lg font-semibold text-white">
                    <div class="flex items-center gap-3 pb-1">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white/20">
                            <i class="{{ $icon }}"></i>
                        </div>
                        <span>{{ $title }}</span>
                    </div>
                </h5>
            </div>

            {{-- Body --}}
            <div class="bg-white p-4">
                <form
                    id="{{ $formId }}"
                    method="POST"
                    autocomplete="off"
                    data-container-target="{{ $targetContainer }}"
                    data-modal-id="{{ $id }}"
                >
                    @csrf
                    @method('PUT')

                    {{-- Aquí se inyectan los inputs que pongas dentro del componente --}}
                    {{ $slot }}

                    {{-- Footer --}}
                    <div class="mt-4 flex justify-end gap-2 border-t border-gray-100 pt-3">
                        <button
                            type="button"
                            class="dsh-btn dsh-btn-secondary"
                            onclick="cerrarModalEditarId('{{ $id }}')"
                        >
                            <i class="bi bi-x-lg"></i>
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="dsh-btn dsh-btn-primary submit-btn"
                        >
                            <i class="bi bi-check-lg"></i>
                            <span class="btn-text">Guardar cambios</span>
                            <span class="btn-spinner hidden">
                                <i class="bi bi-arrow-repeat animate-spin"></i>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            // Namespace separado para evitar conflictos con el Modal 1
            window.modalesEditarInstancias = window.modalesEditarInstancias || {};

            document.addEventListener('DOMContentLoaded', function() {
                // Inicializar solo los modales de edición
                document.querySelectorAll('.modal-editar-generico').forEach(modalEl => {
                    const modalId = modalEl.id;

                    if (typeof Modal !== 'undefined') {
                        // Destruir instancia anterior si existe
                        if (window.modalesEditarInstancias[modalId]) {
                            window.modalesEditarInstancias[modalId].destroy();
                        }

                        window.modalesEditarInstancias[modalId] = new Modal(modalEl, {
                            placement: 'center',
                            backdrop: 'dynamic',
                            backdropClasses: 'bg-gray-900/75 fixed inset-0 z-40',
                            closable: true,
                            onHide: () => {
                                if (document.activeElement) document.activeElement.blur();
                                // Limpiar backdrops huérfanos
                                limpiarBackdrops();
                            },
                            onShow: () => {
                                // Asegurar que solo este modal esté abierto
                                cerrarOtrosModalesEditar(modalId);
                            }
                        });
                    }

                    // Evento Submit con estado de carga
                    const form = modalEl.querySelector('form');
                    if (form) {
                        form.addEventListener('submit', function(e) {
                            e.preventDefault();

                            const submitBtn = this.querySelector('.submit-btn');
                            const btnText = submitBtn?.querySelector('.btn-text');
                            const btnSpinner = submitBtn?.querySelector('.btn-spinner');

                            if (submitBtn && btnText && btnSpinner) {
                                btnText.textContent = 'Guardando...';
                                btnSpinner.classList.remove('hidden');
                                submitBtn.disabled = true;
                            }

                            const formData = new FormData(this);
                            const url = this.action;
                            const containerTarget = this.dataset.containerTarget;
                            const parentModalId = this.dataset.modalId;

                            fetch(url, {
                                    method: 'POST',
                                    body: formData,
                                    headers: {
                                        'X-CSRF-TOKEN': document.querySelector(
                                            'meta[name="csrf-token"]').content,
                                        'Accept': 'application/json'
                                    }
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        if (data.html && containerTarget && document
                                            .getElementById(containerTarget)) {
                                            document.getElementById(containerTarget)
                                                .innerHTML = data.html;
                                        }
                                        cerrarModalEditarId(parentModalId);
                                        showAlert('success', data.message ||
                                            'El registro se ha guardado correctamente.');
                                        // Catálogo con regiones: refrescar solo la tabla
                                        if (!(data.html && containerTarget)) window.refrescarCatalogo?.();
                                    } else {
                                        // Manejar errores de validación
                                        if (data.errors) {
                                            mostrarErroresValidacion(this, data.errors);
                                        }
                                        showAlert('error', data.message ||
                                            'Ocurrió un error al guardar.');
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    showAlert('error',
                                        'Ocurrió un problema al procesar la solicitud.');
                                })
                                .finally(() => {
                                    if (submitBtn && btnText && btnSpinner) {
                                        btnText.textContent = 'Guardar cambios';
                                        btnSpinner.classList.add('hidden');
                                        submitBtn.disabled = false;
                                    }
                                });
                        });
                    }
                });

                // Delegación para abrir el modal y poblar sus campos
                document.addEventListener('click', function(e) {
                    const btn = e.target.closest('[data-open-modal]');
                    if (!btn) return;

                    const targetModalId = btn.dataset.openModal;
                    const form = document.querySelector(`#${targetModalId} form`);

                    if (form) {
                        // Limpiar errores anteriores
                        limpiarErrores(form);

                        // Limpiar el formulario antes de poblar
                        form.reset();

                        // Actualizar la acción del formulario
                        if (btn.dataset.action) {
                            form.action = btn.dataset.action;
                        }

                        // Poblar inputs dinámicamente
                        if (btn.dataset.payload) {
                            try {
                                const data = JSON.parse(btn.dataset.payload);
                                Object.keys(data).forEach(key => {
                                    const input = form.querySelector(
                                        `[name="${key}"]`);
                                    if (input) {
                                        if (input.type === 'checkbox' || input
                                            .type === 'radio') {
                                            input.checked = Boolean(data[key]);
                                        } else if (input.tagName ===
                                            'SELECT') {
                                            input.value = data[key] ?? '';
                                            // Disparar evento change para selects dependientes
                                            input.dispatchEvent(new Event(
                                                'change'));
                                        } else {
                                            input.value = data[key] ?? '';
                                        }
                                    }
                                });
                            } catch (err) {
                                console.error('Error parseando payload JSON:', err);
                            }
                        }
                    }

                    abrirModalEditarId(targetModalId);
                });
            });

            // Funciones específicas para modales de edición (sin conflicto con Modal 1)
            function abrirModalEditarId(modalId) {
                if (window.modalesEditarInstancias && window.modalesEditarInstancias[modalId]) {
                    window.modalesEditarInstancias[modalId].show();
                }
            }

            function cerrarModalEditarId(modalId) {
                if (window.modalesEditarInstancias && window.modalesEditarInstancias[modalId]) {
                    window.modalesEditarInstancias[modalId].hide();
                }
                limpiarBackdrops();
            }

            function cerrarOtrosModalesEditar(exceptoModalId) {
                Object.keys(window.modalesEditarInstancias || {}).forEach(id => {
                    if (id !== exceptoModalId && window.modalesEditarInstancias[id]) {
                        window.modalesEditarInstancias[id].hide();
                    }
                });
            }

            function limpiarBackdrops() {
                // Eliminar backdrops huérfanos
                document.querySelectorAll('[modal-backdrop]').forEach(el => el.remove());
                document.body.classList.remove('overflow-hidden');
            }

            function limpiarErrores(form) {
                form.querySelectorAll('.field-error').forEach(el => el.remove());
                form.querySelectorAll('.border-red-500').forEach(el => el.classList.remove('border-red-500'));
            }

            function mostrarErroresValidacion(form, errors) {
                limpiarErrores(form);
                Object.keys(errors).forEach(fieldName => {
                    const input = form.querySelector(`[name="${fieldName}"]`);
                    if (input) {
                        input.classList.add('border-red-500');
                        const errorContainer = document.createElement('div');
                        errorContainer.className = 'field-error text-xs text-red-500 mt-1';
                        errorContainer.textContent = errors[fieldName][0];
                        input.after(errorContainer);
                    }
                });
            }

            // Exponer solo las funciones necesarias globalmente
            window.abrirModalEditarId = abrirModalEditarId;
            window.cerrarModalEditarId = cerrarModalEditarId;
        </script>
    @endpush
@endonce
