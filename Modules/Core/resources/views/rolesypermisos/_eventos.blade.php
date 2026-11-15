{{-- ====================================================== --}}
{{-- COLUMNA 3: EVENTOS (Asignados y Sin asignar) - Ocupa 2 columnas --}}
{{-- ====================================================== --}}
<div class="dsh-card lg:col-span-2">
    <div class="mb-3 flex shrink-0 items-center justify-between border-b border-gray-100 pb-2">
        <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-700">
            <i class="bi bi-calendar-event text-emerald-500"></i>
            Eventos
        </h2>
        <div class="flex gap-2 align-top">
            <button
                type="button"
                class="dsh-btn dsh-btn-primary"
                data-modal-toggle="modalCrearEvento"
                {{ $pantalla == '' ? 'disabled' : '' }}
            >
                <i class="bi bi-plus-lg"></i>
                Nuevo
            </button>
            <a
                href="{{ route('datos.permissions.index') }}"
                class="dsh-btn dsh-btn-secondary"
                target="_blank"
                title="Ver todos los eventos"
            >
                <i class="bi bi-box-arrow-up-right"></i>
            </a>
        </div>
    </div>

    <form
        action="{{ route('datos.rolesypermisos.store') }}"
        method="POST"
        class="flex min-h-0 flex-1 flex-col p-0"
    >
        @csrf
        <input
            type="hidden"
            name="rol"
            value="{{ $rol }}"
        >

        <!-- Sección Asignados -->
        <div class="mb-2 flex shrink-0 items-center justify-between">
            <h3 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-emerald-600">
                <i class="bi bi-check-circle"></i>
                Asignados
                <span class="dsh-badge dsh-badge-green" id="contador-asignados">{{ count($permisosAsignados) }}</span>
            </h3>
            @if (count($permisosAsignados) != 0)
                <div class="flex items-center">
                    <input
                        type="checkbox"
                        id="select-all-assigned"
                        class="h-4 w-4 rounded border-gray-300 bg-gray-100 text-indigo-600 focus:ring-indigo-500"
                        onchange="toggleAllCheckboxes(this, 'asignados')"
                    >
                    <label
                        for="select-all-assigned"
                        class="ml-2 text-xs text-gray-600"
                    >Todos</label>
                </div>
            @endif
        </div>

        <div
            class="mb-4 grid min-h-0 grid-cols-1 gap-3 overflow-y-auto md:grid-cols-2"
            id="contenedor-eventos-asignados"
        >
            @forelse ($permisosAsignados as $permiso)
                <div
                    class="evento-item evento-asignado flex shrink-0 items-center justify-between gap-3 rounded-lg border-2 border-emerald-200 bg-emerald-50/50 px-3 py-2 transition-all hover:border-emerald-300 hover:shadow-sm"
                    data-evento-id="{{ $permiso->id }}"
                    data-evento-name="{{ $permiso->name }}"
                    data-evento-route="{{ $permiso->route_name }}"
                    data-evento-orden="{{ $permiso->orden }}"
                    data-evento-type-permissions-id="{{ $permiso->type_permissions_id }}"
                    data-evento-asignado="true"
                >
                    <div class="flex min-w-0 flex-1 items-center gap-2">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-emerald-500 text-white">
                            <i class="bi bi-calendar-check text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="m-0 truncate text-sm font-semibold text-gray-800" title="{{ $permiso->name }}">
                                {{ $permiso->name }}
                            </p>
                            <p class="m-0 truncate text-xs text-gray-600" title="{{ $permiso->route_name }}">
                                <i class="bi bi-link-45deg"></i>
                                {{ $permiso->route_name }}
                            </p>
                        </div>
                        @if (isset($permiso->orden))
                            <span class="shrink-0 text-xs text-gray-400" title="Orden">#{{ $permiso->orden }}</span>
                        @endif
                    </div>
                    <div class="shrink-0">
                        <input
                            type="checkbox"
                            value="{{ $permiso->id }}"
                            name="permisos[asignados][]"
                            class="h-4 w-4 rounded border-gray-300 bg-gray-100 text-indigo-600 focus:ring-indigo-500"
                            onchange="toggleSubmitButton()"
                        >
                    </div>
                </div>
            @empty
                <div class="col-span-2 flex flex-col items-center p-8 text-gray-400" id="empty-asignados">
                    <i class="bi bi-ban text-4xl"></i>
                    <span class="mt-2 text-lg font-semibold">Sin eventos asignados</span>
                    <p class="mt-1 text-center text-sm">No hay eventos asignados para la pantalla seleccionada.</p>
                </div>
            @endforelse
        </div>

        <!-- Sección Sin asignar -->
        <div class="mb-2 flex shrink-0 items-center justify-between">
            <h3 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-gray-600">
                <i class="bi bi-dash-circle"></i>
                Sin asignar
                <span class="dsh-badge dsh-badge-indigo" id="contador-sinasignar">{{ count($permisosNoAsignados) }}</span>
            </h3>
            @if (count($permisosNoAsignados) != 0)
                <div class="flex items-center">
                    <input
                        type="checkbox"
                        id="select-all-unassigned"
                        class="h-4 w-4 rounded border-gray-300 bg-gray-100 text-indigo-600 focus:ring-indigo-500"
                        onchange="toggleAllCheckboxes(this, 'sinasignar')"
                    >
                    <label
                        for="select-all-unassigned"
                        class="ml-2 text-xs text-gray-600"
                    >Todos</label>
                </div>
            @endif
        </div>

        <div
            class="mb-4 grid min-h-0 grid-cols-1 gap-3 overflow-y-auto md:grid-cols-2"
            id="contenedor-eventos-sinasignar"
        >
            @forelse ($permisosNoAsignados as $permiso)
                <div
                    class="evento-item evento-sinasignar flex shrink-0 items-center justify-between gap-3 rounded-lg border-2 border-gray-200 bg-white px-3 py-2 transition-all hover:border-indigo-200 hover:bg-indigo-50/50"
                    data-evento-id="{{ $permiso->id }}"
                    data-evento-name="{{ $permiso->name }}"
                    data-evento-route="{{ $permiso->route_name }}"
                    data-evento-orden="{{ $permiso->orden }}"
                    data-evento-type-permissions-id="{{ $permiso->type_permissions_id }}"
                    data-evento-asignado="false"
                    oncontextmenu="showContextMenuEvento(event, this)"
                >
                    <div class="flex min-w-0 flex-1 items-center gap-2">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-gray-400 text-white">
                            <i class="bi bi-calendar text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="m-0 truncate text-sm font-semibold text-gray-800" title="{{ $permiso->name }}">
                                {{ $permiso->name }}
                            </p>
                            <p class="m-0 truncate text-xs text-gray-600" title="{{ $permiso->route_name }}">
                                <i class="bi bi-link-45deg"></i>
                                {{ $permiso->route_name }}
                            </p>
                        </div>
                        @if (isset($permiso->orden))
                            <span class="shrink-0 text-xs text-gray-400" title="Orden">#{{ $permiso->orden }}</span>
                        @endif
                    </div>
                    <div class="shrink-0">
                        <input
                            type="checkbox"
                            value="{{ $permiso->id }}"
                            name="permisos[sinasignar][]"
                            class="h-4 w-4 rounded border-gray-300 bg-gray-100 text-indigo-600 focus:ring-indigo-500"
                            onchange="toggleSubmitButton()"
                        >
                    </div>
                </div>
            @empty
                <div class="col-span-2 flex flex-col items-center p-8 text-gray-400" id="empty-sinasignar">
                    <i class="bi bi-ban text-4xl"></i>
                    <span class="mt-2 text-lg font-semibold">Sin eventos</span>
                    <p class="mt-1 text-center text-sm">No hay eventos sin asignar en la pantalla seleccionada.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-auto flex shrink-0 items-center justify-end pt-2">
            <button
                id="save-button"
                type="submit"
                class="dsh-btn dsh-btn-primary"
                disabled
            >
                <i class="bi bi-check-lg"></i>
                Guardar cambios
            </button>
        </div>
    </form>
</div>

<!-- Menú contextual para eventos -->
@include('core::rolesypermisos._context-menu', [
    'id' => 'context-menu-evento',
    'editarFunction' => 'editarEventoFromContext()',
    'eliminarFunction' => 'eliminarEventoFromContext()',
    'verTodosRoute' => route('datos.permissions.index'),
    'itemName' => 'evento',
])

<!-- Modal de confirmación para eliminar -->
@include('core::rolesypermisos._modal-confirmar-eliminar', [
    'id' => 'modalConfirmarEliminarEvento',
    'itemName' => 'Evento',
    'nombreId' => 'nombreEventoEliminar',
    'confirmarFunction' => 'confirmarEliminacionEvento(event)',
    'cerrarFunction' => 'cerrarModalEliminarEvento()',
])

@push('scripts')
    <script>
        let eventoSeleccionado = null;

        function toggleSubmitButton() {
            const checkboxes = document.querySelectorAll('input[type="checkbox"]');
            const button = document.getElementById('save-button');
            button.disabled = !Array.from(checkboxes).some(checkbox => checkbox.checked);
        }

        function toggleAllCheckboxes(masterCheckbox, type) {
            const checkboxes = document.querySelectorAll(`input[name="permisos[${type}][]"]`);
            checkboxes.forEach(checkbox => {
                checkbox.checked = masterCheckbox.checked;
                toggleSubmitButton();
            });
        }

        // ====================================================================
        // Menú contextual para eventos
        // ====================================================================
        function showContextMenuEvento(e, button) {
            e.preventDefault();
            e.stopPropagation();

            eventoSeleccionado = {
                id: button.dataset.eventoId,
                name: button.dataset.eventoName,
                route: button.dataset.eventoRoute,
                orden: button.dataset.eventoOrden,
                type_permissions_id: button.dataset.eventoTypePermissionsId,
                asignado: button.dataset.eventoAsignado === 'true',
            };

            const menu = document.getElementById('context-menu-evento');
            menu.style.display = 'block';
            menu.style.left = e.clientX + 'px';
            menu.style.top = e.clientY + 'px';

            const menuRect = menu.getBoundingClientRect();
            if (menuRect.right > window.innerWidth) {
                menu.style.left = (e.clientX - menuRect.width) + 'px';
            }
            if (menuRect.bottom > window.innerHeight) {
                menu.style.top = (e.clientY - menuRect.height) + 'px';
            }
        }

        function hideContextMenuEvento() {
            const menu = document.getElementById('context-menu-evento');
            if (menu) {
                menu.style.display = 'none';
            }
            eventoSeleccionado = null;
        }

        function editarEventoFromContext() {
            if (!eventoSeleccionado) return;

            const eventoData = { ...eventoSeleccionado };
            hideContextMenuEvento();

            const form = document.querySelector('#modalEditarEvento form');

            if (form) {
                form.action = `/core/permissions/${eventoData.id}`;

                const fields = {
                    'name': eventoData.name,
                    'route_name': eventoData.route,
                    'orden': eventoData.orden,
                };

                Object.keys(fields).forEach(key => {
                    const input = form.querySelector(`[name="${key}"]`);
                    if (input) {
                        input.value = fields[key] ?? '';
                    }
                });

                const typePermissionsInput = form.querySelector('input[name="type_permissions_id"]');
                if (typePermissionsInput) {
                    typePermissionsInput.value = eventoData.type_permissions_id || '';
                }
            }

            const modalElement = document.getElementById('modalEditarEvento');
            if (modalElement) {
                if (window.modalesAjaxInstancias && window.modalesAjaxInstancias['modalEditarEvento']) {
                    window.modalesAjaxInstancias['modalEditarEvento'].show();
                } else if (typeof Modal !== 'undefined') {
                    const modal = new Modal(modalElement);
                    modal.show();
                } else {
                    modalElement.classList.remove('hidden');
                    modalElement.setAttribute('aria-hidden', 'false');
                }
            }
        }

        function eliminarEventoFromContext() {
            if (!eventoSeleccionado) return;

            const eventoData = { ...eventoSeleccionado };
            hideContextMenuEvento();

            document.getElementById('nombreEventoEliminar').textContent = eventoData.name;

            const modal = document.getElementById('modalConfirmarEliminarEvento');
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');

            const backdrop = document.createElement('div');
            backdrop.className = 'bg-gray-900/75 fixed inset-0 z-[99998]';
            backdrop.id = 'backdrop-eliminar-evento';
            backdrop.addEventListener('click', cerrarModalEliminarEvento);
            document.body.appendChild(backdrop);
            document.body.classList.add('overflow-hidden');

            window.eventoAEliminar = eventoData;
        }

        function confirmarEliminacionEvento(e) {
            e.preventDefault();
            e.stopPropagation();

            if (!window.eventoAEliminar) return;

            const eventoData = window.eventoAEliminar;
            cerrarModalEliminarEvento();

            fetch(`/core/permissions/${eventoData.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        eliminarEventoEnUI(eventoData.id);
                        showAlert('success', data.message || 'Evento eliminado correctamente.');
                    } else {
                        showAlert('error', data.message || 'Error al eliminar el evento.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('error', 'Ocurrió un error al procesar la solicitud.');
                });

            return '';
        }

        function cerrarModalEliminarEvento() {
            const modal = document.getElementById('modalConfirmarEliminarEvento');
            if (modal) {
                modal.classList.add('hidden');
                modal.setAttribute('aria-hidden', 'true');
            }

            const backdrop = document.getElementById('backdrop-eliminar-evento');
            if (backdrop) backdrop.remove();
            document.body.classList.remove('overflow-hidden');

            window.eventoAEliminar = null;
        }

        // ====================================================================
        // Funciones para AGREGAR, ACTUALIZAR y ELIMINAR dinámicamente
        // ====================================================================
        function agregarEventoEnUI(data) {
            console.log('llegamos');
            console.log(data);

            if (!data.success || !data.evento) return;

            const evento = data.evento;
            const contenedor = document.getElementById('contenedor-eventos-sinasignar');

            if (!contenedor) return;

            const emptyState = document.getElementById('empty-sinasignar');
            if (emptyState) emptyState.remove();

            const nuevoItem = document.createElement('div');
            nuevoItem.className = 'evento-item evento-sinasignar flex shrink-0 items-center justify-between gap-3 rounded-lg border-2 border-gray-200 bg-white px-3 py-2 transition-all hover:border-indigo-200 hover:bg-indigo-50/50';
            nuevoItem.dataset.eventoId = evento.id;
            nuevoItem.dataset.eventoName = evento.name;
            nuevoItem.dataset.eventoRoute = evento.route_name || '';
            nuevoItem.dataset.eventoOrden = evento.orden || '';
            nuevoItem.dataset.eventoTypePermissionsId = evento.type_permissions_id || '';
            nuevoItem.dataset.eventoAsignado = 'false';
            nuevoItem.setAttribute('oncontextmenu', 'showContextMenuEvento(event, this)');

            nuevoItem.innerHTML = `
                <div class="flex min-w-0 flex-1 items-center gap-2">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-gray-400 text-white">
                        <i class="bi bi-calendar text-sm"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="m-0 truncate text-sm font-semibold text-gray-800" title="${evento.name}">
                            ${evento.name}
                        </p>
                        <p class="m-0 truncate text-xs text-gray-600" title="${evento.route_name || ''}">
                            <i class="bi bi-link-45deg"></i>
                            ${evento.route_name || ''}
                        </p>
                    </div>
                    ${evento.orden ? `<span class="shrink-0 text-xs text-gray-400" title="Orden">#${evento.orden}</span>` : ''}
                </div>
                <div class="shrink-0">
                    <input
                        type="checkbox"
                        value="${evento.id}"
                        name="permisos[sinasignar][]"
                        class="h-4 w-4 rounded border-gray-300 bg-gray-100 text-indigo-600 focus:ring-indigo-500"
                        onchange="toggleSubmitButton()"
                    >
                </div>
            `;

            contenedor.appendChild(nuevoItem);
            actualizarContadores();
        }

        function actualizarEventoEnUI(data) {
            if (!data.success || !data.evento) return;

            const evento = data.evento;
            const item = document.querySelector(`[data-evento-id="${evento.id}"]`);

            if (!item) return;

            item.dataset.eventoName = evento.name;
            item.dataset.eventoRoute = evento.route_name || '';
            item.dataset.eventoOrden = evento.orden || '';

            const nombre = item.querySelector('p[title]');
            if (nombre) {
                nombre.textContent = evento.name;
                nombre.title = evento.name;
            }

            const ruta = item.querySelectorAll('p[title]')[1];
            if (ruta) {
                ruta.textContent = evento.route_name || '';
                ruta.title = evento.route_name || '';
            }

            const ordenSpan = item.querySelector('span[title="Orden"]');
            if (ordenSpan) {
                if (evento.orden) {
                    ordenSpan.textContent = `#${evento.orden}`;
                } else {
                    ordenSpan.remove();
                }
            }
        }

        function eliminarEventoEnUI(eventoId) {
            const item = document.querySelector(`[data-evento-id="${eventoId}"]`);
            if (item) {
                item.remove();
            }
            actualizarContadores();
            verificarEmptyStates();
        }

        function actualizarContadores() {
            const contadorAsignados = document.getElementById('contador-asignados');
            const contadorSinAsignar = document.getElementById('contador-sinasignar');

            if (contadorAsignados) {
                const asignados = document.querySelectorAll('#contenedor-eventos-asignados .evento-item');
                contadorAsignados.textContent = asignados.length;
            }

            if (contadorSinAsignar) {
                const sinAsignar = document.querySelectorAll('#contenedor-eventos-sinasignar .evento-item');
                contadorSinAsignar.textContent = sinAsignar.length;
            }
        }

        function verificarEmptyStates() {
            const contenedorAsignados = document.getElementById('contenedor-eventos-asignados');
            const contenedorSinAsignar = document.getElementById('contenedor-eventos-sinasignar');

            if (contenedorAsignados && contenedorAsignados.querySelectorAll('.evento-item').length === 0) {
                contenedorAsignados.innerHTML = `
                    <div class="col-span-2 flex flex-col items-center p-8 text-gray-400" id="empty-asignados">
                        <i class="bi bi-ban text-4xl"></i>
                        <span class="mt-2 text-lg font-semibold">Sin eventos asignados</span>
                        <p class="mt-1 text-center text-sm">No hay eventos asignados para la pantalla seleccionada.</p>
                    </div>
                `;
            }

            if (contenedorSinAsignar && contenedorSinAsignar.querySelectorAll('.evento-item').length === 0) {
                contenedorSinAsignar.innerHTML = `
                    <div class="col-span-2 flex flex-col items-center p-8 text-gray-400" id="empty-sinasignar">
                        <i class="bi bi-ban text-4xl"></i>
                        <span class="mt-2 text-lg font-semibold">Sin eventos</span>
                        <p class="mt-1 text-center text-sm">No hay eventos sin asignar en la pantalla seleccionada.</p>
                    </div>
                `;
            }
        }

        // Cerrar menú contextual al hacer clic
        document.addEventListener('click', hideContextMenuEvento);

        // Cerrar al presionar Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideContextMenuEvento();
                cerrarModalEliminarEvento();
            }
        });

        // Cerrar al hacer scroll
        document.addEventListener('scroll', hideContextMenuEvento, true);
    </script>
@endpush

@include('core::rolesypermisos.modalcreateevento')
@include('core::rolesypermisos.modaleditarevento')
