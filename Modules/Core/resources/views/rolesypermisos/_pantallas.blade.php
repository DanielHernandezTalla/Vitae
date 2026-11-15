{{-- ====================================================== --}}
{{-- COLUMNA 2: PANTALLAS --}}
{{-- ====================================================== --}}
<div class="dsh-card flex h-full flex-col">
    <div class="mb-3 flex shrink-0 items-center justify-between border-b border-gray-100 pb-2">
        <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-700">
            <i class="bi bi-window-stack text-blue-500"></i>
            Pantallas
        </h2>
        <div class="flex gap-2 align-top">
            <button
                type="button"
                class="dsh-btn dsh-btn-primary"
                data-modal-toggle="modalCrearPantalla"
                {{ $categoria_id == '' ? 'disabled' : '' }}
            >
                <i class="bi bi-plus-lg"></i>
                Nuevo
            </button>
            <a
                href="{{ route('datos.typepermissions.index') }}"
                class="dsh-btn dsh-btn-secondary"
                target="_blank"
                title="Ver todas las pantallas"
            >
                <i class="bi bi-box-arrow-up-right"></i>
            </a>
        </div>
    </div>

    <div
        class="flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto"
        id="contenedor-pantallas"
    >
        @forelse ($pantallas as $pantallasitem)
            <form
                action="{{ route('datos.rolesypermisos.index') }}"
                class="pantalla-item-form shrink-0 p-0"
            >
                <input
                    type="hidden"
                    name="rol"
                    value="{{ $rol }}"
                >
                <input
                    type="hidden"
                    name="modulo_id"
                    value="{{ $modulo_id }}"
                >
                <input
                    type="hidden"
                    name="categoria"
                    value="{{ $categoria_id }}"
                >
                <input
                    type="hidden"
                    name="pantalla"
                    value="{{ $pantallasitem->id }}"
                >
                <button
                    class="{{ $pantalla == $pantallasitem->id ? 'bg-blue-50 border-blue-300 shadow-sm' : 'border-gray-200 hover:bg-gray-50 hover:border-gray-300' }} w-full rounded-lg border px-3 py-2 text-left transition-all duration-200"
                    data-pantalla-id="{{ $pantallasitem->id }}"
                    data-pantalla-name="{{ $pantallasitem->name }}"
                    data-pantalla-icon="{{ $pantallasitem->icon }}"
                    data-pantalla-color="{{ $pantallasitem->color }}"
                data-pantalla-route="{{ $pantallasitem->route_name }}"
                data-pantalla-orden="{{ $pantallasitem->orden }}"
                data-pantalla-description="{{ $pantallasitem->description }}"
                data-pantalla-target="{{ $pantallasitem->target ?? '_self' }}"
                data-pantalla-categoria-id="{{ $pantallasitem->category_type_permissions_id }}"
                    oncontextmenu="showContextMenuPantalla(event, this)"
                >
                    <div class="flex items-center gap-2">
                        @php
                            $coloresPantalla = [
                                'slate' => '#64748b', 'gray' => '#6b7280', 'zinc' => '#71717a', 'neutral' => '#737373',
                                'stone' => '#78716c', 'red' => '#ef4444', 'orange' => '#f97316', 'amber' => '#f59e0b',
                                'yellow' => '#eab308', 'lime' => '#84cc16', 'green' => '#22c55e', 'emerald' => '#10b981',
                                'teal' => '#14b8a6', 'cyan' => '#06b6d4', 'sky' => '#0ea5e9', 'blue' => '#3b82f6',
                                'indigo' => '#6366f1', 'violet' => '#8b5cf6', 'purple' => '#a855f7', 'fuchsia' => '#d946ef',
                                'pink' => '#ec4899', 'rose' => '#f43f5e', 'brown' => '#8d5524',
                            ];
                            $colorHex = $coloresPantalla[explode('-', $pantallasitem->color ?? 'indigo')[0]] ?? '#6366f1';
                        @endphp
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-white"
                            style="background-color: {{ $colorHex }};"
                        >
                            <i class="{{ $pantallasitem->icon ?? 'bi bi-window' }} text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p
                                class="m-0 truncate text-sm font-semibold text-gray-800"
                                title="{{ $pantallasitem->name }}"
                            >
                                {{ $pantallasitem->name }}
                            </p>
                            <p
                                class="m-0 truncate text-xs text-gray-600"
                                title="{{ $pantallasitem->route_name }}"
                            >
                                <i class="bi bi-link-45deg"></i>
                                {{ $pantallasitem->route_name }}
                            </p>
                        </div>
                        @if (isset($pantallasitem->orden))
                            <span
                                class="shrink-0 text-xs text-gray-400"
                                title="Orden"
                            >
                                #{{ $pantallasitem->orden }}
                            </span>
                        @endif
                    </div>
                </button>
            </form>
        @empty
            <div
                class="flex flex-col items-center pt-16 text-gray-400"
                id="empty-state-pantallas"
            >
                <i class="bi bi-ban text-4xl"></i>
                <span class="mt-2 text-lg font-semibold">Sin pantallas</span>
                <p class="mt-2 text-center text-sm">
                    No hay pantallas para mostrar,<br>
                    selecciona una categoría.
                </p>
            </div>
        @endforelse
    </div>
</div>

<!-- Menú contextual para pantallas -->
@include('core::rolesypermisos._context-menu', [
    'id' => 'context-menu-pantalla',
    'editarFunction' => 'editarPantallaFromContext()',
    'eliminarFunction' => 'eliminarPantallaFromContext()',
    'verTodosRoute' => route('datos.typepermissions.index'),
    'itemName' => 'pantalla',
])

<!-- Modal de confirmación para eliminar -->
@include('core::rolesypermisos._modal-confirmar-eliminar', [
    'id' => 'modalConfirmarEliminarPantalla',
    'itemName' => 'Pantalla',
    'nombreId' => 'nombrePantallaEliminar',
    'confirmarFunction' => 'confirmarEliminacionPantalla(event)',
    'cerrarFunction' => 'cerrarModalEliminarPantalla()',
])

@push('scripts')
<script>
    let pantallaSeleccionada = null;

    // Paleta de colores (nombre BD -> hex) para los íconos de pantalla
    const coloresPantalla = {
        slate: '#64748b', gray: '#6b7280', zinc: '#71717a', neutral: '#737373', stone: '#78716c',
        red: '#ef4444', orange: '#f97316', amber: '#f59e0b', yellow: '#eab308', lime: '#84cc16',
        green: '#22c55e', emerald: '#10b981', teal: '#14b8a6', cyan: '#06b6d4', sky: '#0ea5e9',
        blue: '#3b82f6', indigo: '#6366f1', violet: '#8b5cf6', purple: '#a855f7', fuchsia: '#d946ef',
        pink: '#ec4899', rose: '#f43f5e', brown: '#8d5524',
    };

    function pantallaColorBase(color) {
        return (color || 'indigo').split('-')[0];
    }

        function showContextMenuPantalla(e, button) {
            e.preventDefault();
            e.stopPropagation();

            // Obtener datos de la pantalla
            pantallaSeleccionada = {
                id: button.dataset.pantallaId,
                name: button.dataset.pantallaName,
                icon: button.dataset.pantallaIcon,
                color: button.dataset.pantallaColor,
                route: button.dataset.pantallaRoute,
                orden: button.dataset.pantallaOrden,
                description: button.dataset.pantallaDescription,
                target: button.dataset.pantallaTarget,
                categoria_id: button.dataset.pantallaCategoriaId,
            };

            const menu = document.getElementById('context-menu-pantalla');
            menu.style.display = 'block';
            menu.style.left = e.clientX + 'px';
            menu.style.top = e.clientY + 'px';

            // Ajustar si se sale por la derecha
            const menuRect = menu.getBoundingClientRect();
            if (menuRect.right > window.innerWidth) {
                menu.style.left = (e.clientX - menuRect.width) + 'px';
            }

            // Ajustar si se sale por abajo
            if (menuRect.bottom > window.innerHeight) {
                menu.style.top = (e.clientY - menuRect.height) + 'px';
            }
        }

        function hideContextMenuPantalla() {
            const menu = document.getElementById('context-menu-pantalla');
            if (menu) {
                menu.style.display = 'none';
            }
            pantallaSeleccionada = null;
        }

        function editarPantallaFromContext() {
            if (!pantallaSeleccionada) return;

            const pantallaData = {
                ...pantallaSeleccionada
            };
            hideContextMenuPantalla();

            // Obtener el formulario del modal
            const form = document.querySelector('#modalEditarPantalla form');

            if (form) {
                // Actualizar la acción del formulario
                form.action = `/core/typepermissions/${pantallaData.id}`;

                // Poblar campos
                const fields = {
                    'name': pantallaData.name,
                    'icon': pantallaData.icon,
                    'color': pantallaData.color,
                    'route_name': pantallaData.route,
                    'orden': pantallaData.orden,
                    'description': pantallaData.description,
                    'target': pantallaData.target || '_self',
                };

                Object.keys(fields).forEach(key => {
                    const input = form.querySelector(`[name="${key}"]`);
                    if (input) {
                        input.value = fields[key] ?? '';
                    }
                });

                // Actualizar select de categoría
                const categoriaSelect = form.querySelector('select[name="categoria_id"]');
                if (categoriaSelect) {
                    categoriaSelect.value = pantallaData.categoria_id || '';
                }
            }

            // Abrir modal
            const modalElement = document.getElementById('modalEditarPantalla');
            if (modalElement) {
                if (window.modalesAjaxInstancias && window.modalesAjaxInstancias['modalEditarPantalla']) {
                    window.modalesAjaxInstancias['modalEditarPantalla'].show();
                } else if (typeof Modal !== 'undefined') {
                    const modal = new Modal(modalElement);
                    modal.show();
                } else {
                    modalElement.classList.remove('hidden');
                    modalElement.setAttribute('aria-hidden', 'false');
                }
            }
        }

        function eliminarPantallaFromContext() {
            if (!pantallaSeleccionada) return;

            const pantallaData = {
                ...pantallaSeleccionada
            };
            hideContextMenuPantalla();

            // Mostrar modal de confirmación
            document.getElementById('nombrePantallaEliminar').textContent = pantallaData.name;

            const modal = document.getElementById('modalConfirmarEliminarPantalla');
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');

            // Agregar backdrop
            const backdrop = document.createElement('div');
            backdrop.className = 'bg-gray-900/75 fixed inset-0 z-[99998]';
            backdrop.id = 'backdrop-eliminar-pantalla';
            backdrop.addEventListener('click', cerrarModalEliminarPantalla);
            document.body.appendChild(backdrop);
            document.body.classList.add('overflow-hidden');

            // Guardar datos para la confirmación
            window.pantallaAEliminar = pantallaData;
        }

        function confirmarEliminacionPantalla(e) {
            e.preventDefault();
            e.stopPropagation();

            if (!window.pantallaAEliminar) return;

            const pantallaData = window.pantallaAEliminar;

            // Cerrar modal de confirmación
            cerrarModalEliminarPantalla();

            // Realizar petición AJAX
            fetch(`/core/typepermissions/${pantallaData.id}`, {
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
                        // Eliminar el botón de la pantalla del DOM
                        const pantallaBoton = document.querySelector(`[data-pantalla-id="${pantallaData.id}"]`);
                        if (pantallaBoton) {
                            const formContenedor = pantallaBoton.closest('form');
                            if (formContenedor) {
                                formContenedor.remove();
                            }
                        }

                        // Mostrar mensaje de éxito
                        showAlert('success', data.message || 'Pantalla eliminada correctamente.');

                        // Si no hay más pantallas, mostrar el empty state
                        const contenedorPantallas = document.querySelector('#contenedor-pantallas');
                        if (contenedorPantallas) {
                            const pantallasRestantes = contenedorPantallas.querySelectorAll('form');
                            if (pantallasRestantes.length === 0) {
                                contenedorPantallas.innerHTML = `
                                    <div class="flex flex-col items-center pt-16 text-gray-400">
                                        <i class="bi bi-ban text-4xl"></i>
                                        <span class="mt-2 text-lg font-semibold">Sin pantallas</span>
                                        <p class="mt-2 text-center text-sm">
                                            No hay pantallas para mostrar,<br>
                                            selecciona una categoría.
                                        </p>
                                    </div>
                                `;
                            }
                        }
                    } else {
                        showAlert('error', data.message || 'Error al eliminar la pantalla.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('error', 'Ocurrió un error al procesar la solicitud.');
                });

            return '';
        }

        function cerrarModalEliminarPantalla() {
            const modal = document.getElementById('modalConfirmarEliminarPantalla');
            if (modal) {
                modal.classList.add('hidden');
                modal.setAttribute('aria-hidden', 'true');
            }

            // Remover backdrop
            const backdrop = document.getElementById('backdrop-eliminar-pantalla');
            if (backdrop) backdrop.remove();
            document.body.classList.remove('overflow-hidden');

            window.pantallaAEliminar = null;
        }

        // Cerrar menú contextual al hacer clic en cualquier lugar
        document.addEventListener('click', hideContextMenuPantalla);

        // Cerrar menú contextual y modal al presionar Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideContextMenuPantalla();
                cerrarModalEliminarPantalla();
            }
        });

        // Cerrar menú contextual al hacer scroll
        document.addEventListener('scroll', hideContextMenuPantalla, true);

        // ====================================================================
        // Funcion que usamos para AGREGAR dinamicamente las pantallas
        // ====================================================================
        function agregarPantallaEnUI(data) {
            if (!data.success || !data.pantalla) return;

            const pantalla = data.pantalla;
            const contenedor = document.getElementById('contenedor-pantallas');

            if (!contenedor) return;

            // Si existe el empty state, removerlo
            const emptyState = document.getElementById('empty-state-pantallas');
            if (emptyState) {
                emptyState.remove();
            }

            // Crear el HTML de la nueva pantalla
            const nuevoForm = document.createElement('form');
            nuevoForm.action = '{{ route('datos.rolesypermisos.index') }}';
            nuevoForm.className = 'pantalla-item-form shrink-0 p-0';

            nuevoForm.innerHTML = `
                <input type="hidden" name="rol" value="{{ $rol }}">
                <input type="hidden" name="modulo_id" value="{{ $modulo_id }}">
                <input type="hidden" name="categoria" value="{{ $categoria_id }}">
                <input type="hidden" name="pantalla" value="${pantalla.id}">
                <button
                    class="border-gray-200 hover:bg-gray-50 hover:border-gray-300 w-full rounded-lg border px-3 py-2 text-left transition-all duration-200"
                    data-pantalla-id="${pantalla.id}"
                    data-pantalla-name="${pantalla.name}"
                    data-pantalla-icon="${pantalla.icon || ''}"
                    data-pantalla-color="${pantalla.color || 'blue'}"
                    data-pantalla-route="${pantalla.route_name || ''}"
                    data-pantalla-orden="${pantalla.orden || ''}"
                    data-pantalla-description="${pantalla.description || ''}"
                    data-pantalla-target="${pantalla.target || '_self'}"
                    data-pantalla-categoria-id="${pantalla.category_type_permissions_id || ''}"
                    oncontextmenu="showContextMenuPantalla(event, this)"
                >
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-white" style="background-color: ${coloresPantalla[pantallaColorBase(pantalla.color)] || '#6366f1'};">
                            <i class="${pantalla.icon || 'bi bi-window'} text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="m-0 truncate text-sm font-semibold text-gray-800" title="${pantalla.name}">
                                ${pantalla.name}
                            </p>
                            <p class="m-0 truncate text-xs text-gray-600" title="${pantalla.route_name || ''}">
                                <i class="bi bi-link-45deg"></i>
                                ${pantalla.route_name || ''}
                            </p>
                        </div>
                        ${pantalla.orden ? `<span class="shrink-0 text-xs text-gray-400" title="Orden">#${pantalla.orden}</span>` : ''}
                    </div>
                </button>
            `;

            // Insertar el nuevo form
            contenedor.appendChild(nuevoForm);

            // Reordenar según el campo orden
            reordenarPantallas();
        }

        // ====================================================================
        // Funcion que usamos para ACTUALIZAR dinamicamente las pantallas
        // ====================================================================
        function actualizarPantallaEnUI(data) {
            if (!data.success || !data.pantalla) return;

            const pantalla = data.pantalla;
            const boton = document.querySelector(`[data-pantalla-id="${pantalla.id}"]`);

            if (!boton) return;

            // Actualizar datasets
            boton.dataset.pantallaName = pantalla.name;
            boton.dataset.pantallaIcon = pantalla.icon || '';
            boton.dataset.pantallaColor = pantalla.color || 'blue';
            boton.dataset.pantallaRoute = pantalla.route_name || '';
            boton.dataset.pantallaOrden = pantalla.orden || '';
            boton.dataset.pantallaDescription = pantalla.description || '';
            boton.dataset.pantallaTarget = pantalla.target || '_self';
            boton.dataset.pantallaCategoriaId = pantalla.category_type_permissions_id || '';

            // Actualizar icono
            const icono = boton.querySelector('i');
            if (icono) {
                icono.className = `${pantalla.icon || 'bi bi-window'} text-sm`;
            }

            // Actualizar span del color (primer span dentro del contenedor del ícono)
            const spanIcono = boton.querySelector('div.flex.items-center.gap-2 > span');
            if (spanIcono) {
                spanIcono.className = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-white';
                spanIcono.style.backgroundColor = coloresPantalla[pantallaColorBase(pantalla.color)] || '#6366f1';
            }

            // Actualizar nombre
            const nombre = boton.querySelector('p[title]');
            if (nombre) {
                nombre.textContent = pantalla.name;
                nombre.title = pantalla.name;
            }

            // Actualizar ruta
            const ruta = boton.querySelectorAll('p[title]')[1];
            if (ruta) {
                ruta.textContent = pantalla.route_name || '';
                ruta.title = pantalla.route_name || '';
            }

            // Actualizar orden
            const ordenSpan = boton.querySelector('span[title="Orden"]');
            if (ordenSpan) {
                if (pantalla.orden) {
                    ordenSpan.textContent = `#${pantalla.orden}`;
                } else {
                    ordenSpan.remove();
                }
            }

            // Reordenar
            reordenarPantallas();
        }

        function reordenarPantallas() {
            reordenarElementos('contenedor-pantallas', 'pantalla-item-form', 'pantalla');
        }
    </script>
@endpush

@include('core::rolesypermisos.modalcreatepantalla')
@include('core::rolesypermisos.modaleditarpantalla')
