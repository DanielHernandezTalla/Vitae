<!-- resources/views/components/modal-ajax.blade.php -->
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
    'submitClass' => 'dsh-btn-primary',
    'cancelText' => 'Cancelar',
    'cancelIcon' => 'bi bi-x-lg',
    'showCloseButton' => false,
    'hasFooter' => true,
    'formId' => null,
    'ajax' => true,
    'resetOnSuccess' => true,
    'closeOnSuccess' => true,
    'reloadOnSuccess' => false,
    'redirectOnSuccess' => null,
    'callback' => null,
])

<div
    id="{{ $id }}"
    tabindex="-1"
    aria-hidden="true"
    class="modal-ajax-generico fixed left-0 right-0 top-0 z-50 hidden h-screen w-full overflow-y-auto overflow-x-hidden p-4 md:inset-0"
>
    <div class="{{ $maxWidth }} relative mx-auto mt-[1vh] w-full">
        <div class="relative overflow-hidden rounded-2xl bg-transparent shadow-2xl ring-1 ring-black/5">
            <!-- Header -->
            <div class="{{ $headerGradient }} relative overflow-hidden bg-gradient-to-r px-4 pb-4 pt-3">
                {{-- Toques sutiles: círculos decorativos y línea de acento --}}
                <span class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-white/10" aria-hidden="true"></span>
                <span class="pointer-events-none absolute -bottom-12 right-20 h-20 w-20 rounded-full bg-white/10" aria-hidden="true"></span>
                <span class="absolute inset-x-0 bottom-0 h-1 bg-gradient-to-r from-white/40 via-white/20 to-mtiss-300" aria-hidden="true"></span>

                <h5 class="relative mb-0 text-lg font-semibold text-white">
                    <div class="flex items-center gap-3 pb-1">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-white/20 shadow-sm ring-1 ring-white/30">
                            <i class="{{ $icon }}"></i>
                        </div>
                        <span>{{ $title }}</span>
                    </div>
                </h5>

                @if ($showCloseButton)
                    <button
                        type="button"
                        class="absolute right-3 top-3 rounded-full p-1.5 text-white/70 transition-all hover:bg-white/20 hover:text-white"
                        onclick="cerrarModalId('{{ $id }}')"
                    >
                        <i class="bi bi-x-lg"></i>
                    </button>
                @endif
            </div>

            <!-- Form -->
            <form
                id="{{ $formId ?? $id . '-form' }}"
                action="{{ $action }}"
                method="POST"
                autocomplete="off"
                class="ajax-form"
                data-ajax="true"
                data-modal-id="{{ $id }}"
                @if ($callback) data-callback="{{ $callback }}" @endif
                @if ($resetOnSuccess) data-reset-on-success="true" @endif
                @if ($closeOnSuccess) data-close-on-success="true" @endif
                @if ($reloadOnSuccess) data-reload-on-success="true" @endif
                @if ($redirectOnSuccess) data-redirect="{{ $redirectOnSuccess }}" @endif
            >
                @csrf

                @if ($method !== 'POST')
                    @method($method)
                @endif

                <!-- Contenido del modal -->
                <div class="bg-white p-4">
                    {{ $slot }}
                </div>

                @if ($hasFooter)
                    <!-- Footer -->
                    <div class="border-t border-slate-200 bg-slate-100 px-4 py-3">
                        <div class="flex justify-end gap-2">
                            <button
                                type="button"
                                class="dsh-btn dsh-btn-secondary"
                                onclick="cerrarModalId('{{ $id }}')"
                            >
                                <i class="{{ $cancelIcon }}"></i>
                                {{ $cancelText }}
                            </button>
                            <button
                                type="submit"
                                class="dsh-btn {{ $submitClass }} submit-btn"
                            >
                                <i class="{{ $submitIcon }}"></i>
                                <span class="btn-text">{{ $submitText }}</span>
                                <span class="btn-spinner hidden">
                                    <i class="bi bi-arrow-repeat animate-spin"></i>
                                </span>
                            </button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            // Se declara la variable fuera para mantener el scope accesible
            window.modalesAjaxInstancias = window.modalesAjaxInstancias || {};

            // Crea la instancia de Flowbite de cada modal AJAX dentro de raiz (también los que llegan al refrescar
            // un catálogo: catalogo-ajax.js la llama con cada región nueva). override: reemplaza la del mismo id.
            window.inicializarModalesAjax = function(raiz = document) {
                if (typeof Modal === 'undefined') return;
                raiz.querySelectorAll('.modal-ajax-generico').forEach(modalEl => {
                    window.modalesAjaxInstancias[modalEl.id] = new Modal(modalEl, {
                        placement: 'center',
                        backdrop: 'dynamic',
                        backdropClasses: 'bg-gray-900/75 fixed inset-0 z-40',
                        closable: true,
                        onHide: () => {
                            if (document.activeElement) document.activeElement.blur();
                        }
                    }, { id: modalEl.id, override: true });
                });
            };

            document.addEventListener('DOMContentLoaded', function() {
                window.inicializarModalesAjax(document);

                // Delegación de eventos para formularios AJAX
                document.addEventListener('submit', function(e) {
                    const form = e.target;

                    if (!form || !form.matches || !form.matches('form[data-ajax="true"]')) return;

                    e.preventDefault();

                    const formData = new FormData(form);
                    const action = form.getAttribute('action');
                    const method = form.getAttribute('method') || 'POST';
                    const modalId = form.getAttribute('data-modal-id');
                    const submitBtn = form.querySelector('.submit-btn');
                    const btnText = submitBtn ? submitBtn.querySelector('.btn-text') : null;
                    const btnSpinner = submitBtn ? submitBtn.querySelector('.btn-spinner') : null;

                    if (submitBtn && btnText && btnSpinner) {
                        btnText.textContent = 'Procesando...';
                        btnSpinner.classList.remove('hidden');
                        submitBtn.disabled = true;
                    }

                    clearFieldErrors(form);

                    let hasFiles = false;
                    for (let pair of formData.entries()) {
                        if (pair[1] instanceof File) {
                            hasFiles = true;
                            break;
                        }
                    }

                    let requestData;
                    let headers = {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    };

                    if (hasFiles) {
                        requestData = formData;
                    } else {
                        const jsonData = {};
                        formData.forEach((value, key) => {
                            if (key.endsWith('[]')) {
                                const field = key.slice(0, -2);
                                if (!Array.isArray(jsonData[field])) {
                                    jsonData[field] = [];
                                }
                                jsonData[field].push(value);
                            } else {
                                jsonData[key] = value;
                            }
                        });
                        requestData = JSON.stringify(jsonData);
                        headers['Content-Type'] = 'application/json';
                    }

                    fetch(action, {
                            method: method,
                            headers: headers,
                            body: requestData,
                            credentials: 'same-origin'
                        })
                        .then(async response => {
                            const contentType = response.headers.get('content-type');
                            let data;

                            if (contentType && contentType.includes('application/json')) {
                                data = await response.json();
                            } else {
                                data = await response.text();
                            }

                            // Algunos controladores responden 200 con success: false (p. ej. "tiene registros asignados")
                            return {
                                ok: response.ok && data?.success !== false,
                                status: response.status,
                                data
                            };
                        })
                        .then(result => {
                            if (result.ok) {
                                if (form.getAttribute('data-reset-on-success') === 'true') {
                                    form.reset();
                                }

                                if (form.getAttribute('data-close-on-success') === 'true') {
                                    cerrarModalId(modalId);
                                }

                                // La respuesta puede pedir otro tipo de aviso (p. ej. 'warning' si se guardó con detalles)
                                showAlert(result.data?.tipo || 'success', result.data?.message ||
                                    'El registro se ha guardado correctamente.');

                                const redirectUrl = form.getAttribute('data-redirect');
                                if (form.getAttribute('data-reload-on-success') === 'true') {
                                    setTimeout(() => window.location.reload(), 1500);
                                } else if (redirectUrl) {
                                    setTimeout(() => window.location.href = redirectUrl, 1000);
                                } else if (window.hayCatalogoAjax?.()) {
                                    // Catálogo: solo se refrescan la tabla, el paginado y los modales de las filas
                                    window.refrescarCatalogo();
                                }

                                // Ejecutar callback si existe
                                const callbackName = form.getAttribute('data-callback');
                                if (callbackName && typeof window[callbackName] === 'function') {
                                    window[callbackName](result.data);
                                }
                            } else {
                                if (result.data?.errors && Object.keys(result.data.errors).length) {
                                    showFieldErrors(form, result.data.errors);
                                    if (result.status !== 422 || result.data?.message) {
                                        showAlert('error', result.data.message || 'Revisa los campos marcados.');
                                    }
                                } else {
                                    showAlert('error', result.data?.message ||
                                        'Ocurrió un error al guardar.');
                                }
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showAlert('error', 'Ocurrió un problema al procesar la solicitud.');
                        })
                        .finally(() => {
                            if (submitBtn && btnText && btnSpinner) {
                                btnText.textContent = '{{ $submitText }}';
                                btnSpinner.classList.add('hidden');
                                submitBtn.disabled = false;
                            }
                        });
                });

                function clearFieldErrors(form) {
                    form.querySelectorAll('.field-error').forEach(el => el.remove());
                    form.querySelectorAll('.border-red-500').forEach(el => el.classList.remove('border-red-500'));
                }

                function showFieldErrors(form, errors) {
                    Object.keys(errors).forEach(fieldName => {
                        const input = form.querySelector(`[name="${fieldName}"]`);
                        if (!input) return;

                        input.classList.add('border-red-500');

                        const flexContainer = input.closest('.flex');
                        const errorContainer = document.createElement('div');
                        errorContainer.className = 'field-error text-xs text-red-500 mt-1';
                        errorContainer.textContent = errors[fieldName][0];

                        if (flexContainer) {
                            flexContainer.after(errorContainer);
                        } else {
                            input.after(errorContainer);
                        }
                    });
                }
            });

            // Definición explícita en window para el scope global
            window.abrirModalAjaxId = function(modalId) {
                if (window.modalesAjaxInstancias && window.modalesAjaxInstancias[modalId]) {
                    window.modalesAjaxInstancias[modalId].show();
                }
            };

            window.cerrarModalId = function(modalId) {
                if (window.modalesAjaxInstancias && window.modalesAjaxInstancias[modalId]) {
                    window.modalesAjaxInstancias[modalId].hide();
                } else {
                    // Fallback directo por DOM si no se inicializó la clase Modal de Flowbite
                    const modalEl = document.getElementById(modalId);
                    if (modalEl) {
                        modalEl.classList.add('hidden');
                    }
                    document.querySelectorAll('[modal-backdrop]').forEach(el => el.remove());
                    document.body.classList.remove('overflow-hidden');
                }
            };
        </script>
    @endpush
@endonce
