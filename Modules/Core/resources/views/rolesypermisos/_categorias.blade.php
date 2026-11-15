{{-- ====================================================== --}}
{{-- COLUMNA 1: CATEGORIAS --}}
{{-- ====================================================== --}}
<div class="dsh-card flex h-full flex-col">
    <div class="mb-3 flex shrink-0 items-center justify-between border-b border-gray-100 pb-2">
        <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-700">
            <i class="bi bi-collection text-indigo-500"></i>
            Categorías
        </h2>
        <div class="flex gap-2 align-top">
            <button
                type="button"
                class="dsh-btn dsh-btn-primary"
                data-modal-toggle="modalCrearCategoria"
                {{ $modulo_id == null ? 'disabled' : '' }}
            >
                <i class="bi bi-plus-lg"></i>
                Nuevo
            </button>
            <a
                href="{{ route('datos.categorytypepermissions.index') }}"
                class="dsh-btn dsh-btn-secondary"
                target="_blank"
                title="Ver todas las categorías"
            >
                <i class="bi bi-box-arrow-up-right"></i>
            </a>
        </div>
    </div>

    <div
        class="flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto"
        id="contenedor-categorias"
    >
        @forelse ($categorias as $categoriaitem)
            <form
                action="{{ route('datos.rolesypermisos.index') }}"
                class="categoria-item-form shrink-0 p-0"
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
                    value="{{ $categoriaitem->id }}"
                >
                <button
                    class="{{ $categoria_id == $categoriaitem->id ? 'bg-indigo-50 border-indigo-300 shadow-sm' : 'border-gray-200 hover:bg-gray-50 hover:border-gray-300' }} w-full rounded-lg border px-3 py-2 text-left transition-all duration-200"
                    data-categoria-id="{{ $categoriaitem->id }}"
                    data-categoria-name="{{ $categoriaitem->name }}"
                    data-categoria-icono="{{ $categoriaitem->icono }}"
                    data-categoria-color="{{ $categoriaitem->color }}"
                    data-categoria-route="{{ $categoriaitem->route_name }}"
                    data-categoria-orden="{{ $categoriaitem->orden }}"
                    data-categoria-modulo-id="{{ $categoriaitem->modulo_id }}"
                    oncontextmenu="showContextMenuCategoria(event, this)"
                >
                    <div class="flex items-center gap-2">
                        <span
                            class="bg-{{ $categoriaitem->color ?? 'gray' }}-500 flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-gray-200"
                        >
                            <i class="{{ $categoriaitem->icono ?? 'bi bi-folder' }} text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p
                                class="m-0 truncate text-sm font-semibold text-gray-800"
                                title="{{ $categoriaitem->name }}"
                            >
                                {{ $categoriaitem->name }}
                            </p>
                            <p
                                class="m-0 truncate text-xs text-gray-600"
                                title="{{ $categoriaitem->route_name }}"
                            >
                                <i class="bi bi-link-45deg"></i>
                                {{ $categoriaitem->route_name }}
                            </p>
                        </div>
                        @if (isset($categoriaitem->orden))
                            <span
                                class="shrink-0 text-xs text-gray-400"
                                title="Orden"
                            >
                                #{{ $categoriaitem->orden }}
                            </span>
                        @endif
                    </div>
                </button>
            </form>
        @empty
            <div
                class="flex flex-col items-center pt-16 text-gray-400"
                id="empty-state-categorias"
            >
                <i class="bi bi-ban text-4xl"></i>
                <span class="mt-2 text-lg font-semibold">Sin categorías</span>
                <p class="mt-2 text-center text-sm">
                    No hay categorías para mostrar,<br>
                    selecciona un módulo.
                </p>
            </div>
        @endforelse
    </div>
</div>

<!-- Menú contextual para categorías -->
@include('core::rolesypermisos._context-menu', [
    'id' => 'context-menu-categoria',
    'editarFunction' => 'editarCategoriaFromContext()',
    'eliminarFunction' => 'eliminarCategoriaFromContext()',
    'verTodosRoute' => route('datos.categorytypepermissions.index'),
    'itemName' => 'categoría',
])

<!-- Modal de confirmación para eliminar -->
@include('core::rolesypermisos._modal-confirmar-eliminar', [
    'id' => 'modalConfirmarEliminarCategoria',
    'itemName' => 'Categoría',
    'nombreId' => 'nombreCategoriaEliminar',
    'confirmarFunction' => 'confirmarEliminacionCategoria(event)',
    'cerrarFunction' => 'cerrarModalEliminarCategoria()',
])

@push('scripts')
    <script>
        let categoriaSeleccionada = null;

        function showContextMenuCategoria(e, button) {
            e.preventDefault();
            e.stopPropagation();

            // Obtener datos de la categoría
            categoriaSeleccionada = {
                id: button.dataset.categoriaId,
                name: button.dataset.categoriaName,
                icono: button.dataset.categoriaIcono,
                color: button.dataset.categoriaColor,
                route: button.dataset.categoriaRoute,
                orden: button.dataset.categoriaOrden,
                modulo_id: button.dataset.categoriaModuloId,
            };

            const menu = document.getElementById('context-menu-categoria');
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

        function hideContextMenuCategoria() {
            const menu = document.getElementById('context-menu-categoria');
            if (menu) {
                menu.style.display = 'none';
            }
            categoriaSeleccionada = null;
        }

        function editarCategoriaFromContext() {
            if (!categoriaSeleccionada) return;

            const categoriaData = {
                ...categoriaSeleccionada
            };
            hideContextMenuCategoria();

            // Obtener el formulario del modal
            const form = document.querySelector('#modalEditarCategoria form');

            if (form) {
                // Actualizar la acción del formulario
                form.action = `/core/categorytypepermissions/${categoriaData.id}`;

                // Poblar campos
                const fields = {
                    'name': categoriaData.name,
                    'icono': categoriaData.icono,
                    'color': categoriaData.color,
                    'route_name': categoriaData.route,
                    'orden': categoriaData.orden,
                };

                Object.keys(fields).forEach(key => {
                    const input = form.querySelector(`[name="${key}"]`);
                    if (input) {
                        input.value = fields[key] ?? '';
                    }
                });

                // Actualizar select de módulo
                const moduloSelect = form.querySelector('select[name="modulo_id"]');
                if (moduloSelect) {
                    moduloSelect.value = categoriaData.modulo_id || '';
                }
            }

            // Abrir modal
            const modalElement = document.getElementById('modalEditarCategoria');
            if (modalElement) {
                if (window.modalesAjaxInstancias && window.modalesAjaxInstancias['modalEditarCategoria']) {
                    window.modalesAjaxInstancias['modalEditarCategoria'].show();
                } else if (typeof Modal !== 'undefined') {
                    const modal = new Modal(modalElement);
                    modal.show();
                } else {
                    modalElement.classList.remove('hidden');
                    modalElement.setAttribute('aria-hidden', 'false');
                }
            }
        }

        function eliminarCategoriaFromContext() {
            if (!categoriaSeleccionada) return;

            const categoriaData = {
                ...categoriaSeleccionada
            };
            hideContextMenuCategoria();

            // Mostrar modal de confirmación
            document.getElementById('nombreCategoriaEliminar').textContent = categoriaData.name;

            const modal = document.getElementById('modalConfirmarEliminarCategoria');
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');

            // Agregar backdrop
            const backdrop = document.createElement('div');
            backdrop.className = 'bg-gray-900/75 fixed inset-0 z-[99998]';
            backdrop.id = 'backdrop-eliminar-categoria';
            backdrop.addEventListener('click', cerrarModalEliminarCategoria);
            document.body.appendChild(backdrop);
            document.body.classList.add('overflow-hidden');

            // Guardar datos para la confirmación
            window.categoriaAEliminar = categoriaData;
        }

        function confirmarEliminacionCategoria(e) {
            e.preventDefault();
            e.stopPropagation();

            if (!window.categoriaAEliminar) return;

            const categoriaData = window.categoriaAEliminar;

            // Cerrar modal de confirmación
            cerrarModalEliminarCategoria();

            // Realizar petición AJAX
            fetch(`/core/categorytypepermissions/${categoriaData.id}`, {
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
                        // Eliminar el botón de la categoría del DOM
                        const categoriaBoton = document.querySelector(`[data-categoria-id="${categoriaData.id}"]`);
                        if (categoriaBoton) {
                            const formContenedor = categoriaBoton.closest('form');
                            if (formContenedor) {
                                formContenedor.remove();
                            }
                        }

                        // Mostrar mensaje de éxito
                        showAlert('success', data.message || 'Categoría eliminada correctamente.');

                        // Si no hay más categorías, mostrar el empty state
                        const contenedorCategorias = document.querySelector('#contenedor-categorias');
                        if (contenedorCategorias) {
                            const categoriasRestantes = contenedorCategorias.querySelectorAll('form');
                            if (categoriasRestantes.length === 0) {
                                contenedorCategorias.innerHTML = `
                                    <div class="flex flex-col items-center pt-16 text-gray-400">
                                        <i class="bi bi-ban text-4xl"></i>
                                        <span class="mt-2 text-lg font-semibold">Sin categorías</span>
                                        <p class="mt-2 text-center text-sm">
                                            No hay categorías para mostrar,<br>
                                            selecciona un módulo.
                                        </p>
                                    </div>
                                `;
                            }
                        }
                    } else {
                        showAlert('error', data.message || 'Error al eliminar la categoría.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('error', 'Ocurrió un error al procesar la solicitud.');
                });

            return '';
        }

        function cerrarModalEliminarCategoria() {
            const modal = document.getElementById('modalConfirmarEliminarCategoria');
            if (modal) {
                modal.classList.add('hidden');
                modal.setAttribute('aria-hidden', 'true');
            }

            // Remover backdrop
            const backdrop = document.getElementById('backdrop-eliminar-categoria');
            if (backdrop) backdrop.remove();
            document.body.classList.remove('overflow-hidden');

            window.categoriaAEliminar = null;
        }

        // Cerrar menú contextual al hacer clic en cualquier lugar
        document.addEventListener('click', hideContextMenuCategoria);

        // Cerrar menú contextual y modal al presionar Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideContextMenuCategoria();
                cerrarModalEliminarCategoria();
            }
        });

        // Cerrar menú contextual al hacer scroll
        document.addEventListener('scroll', hideContextMenuCategoria, true);

        // ====================================================================
        // Funcion que usamos para AGREGAR dinamicamente las categorias
        // ====================================================================
        function agregarCategoriaEnUI(data) {
            if (!data.success || !data.categoria) return;

            const categoria = data.categoria;
            const contenedor = document.getElementById('contenedor-categorias');

            if (!contenedor) return;

            // Si existe el empty state, removerlo
            const emptyState = document.getElementById('empty-state-categorias');
            if (emptyState) {
                emptyState.remove();
            }

            // Crear el HTML de la nueva categoría
            const nuevoForm = document.createElement('form');
            nuevoForm.action = '{{ route('datos.rolesypermisos.index') }}';
            nuevoForm.className = 'categoria-item-form shrink-0 p-0';

            nuevoForm.innerHTML = `
                <input type="hidden" name="rol" value="{{ $rol }}">
                <input type="hidden" name="modulo_id" value="{{ $modulo_id }}">
                <input type="hidden" name="categoria" value="${categoria.id}">
                <button
                    class="border-gray-200 hover:bg-gray-50 hover:border-gray-300 w-full rounded-lg border px-3 py-2 text-left transition-all duration-200"
                    data-categoria-id="${categoria.id}"
                    data-categoria-name="${categoria.name}"
                    data-categoria-icono="${categoria.icono || ''}"
                    data-categoria-color="${categoria.color || 'gray'}"
                    data-categoria-route="${categoria.route_name || ''}"
                    data-categoria-orden="${categoria.orden || ''}"
                    data-categoria-modulo-id="${categoria.modulo_id || ''}"
                    oncontextmenu="showContextMenuCategoria(event, this)"
                >
                    <div class="flex items-center gap-2">
                        <span class="bg-${categoria.color || 'gray'}-500 flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-gray-200">
                            <i class="${categoria.icono || 'bi bi-folder'} text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="m-0 truncate text-sm font-semibold text-gray-800" title="${categoria.name}">
                                ${categoria.name}
                            </p>
                            <p class="m-0 truncate text-xs text-gray-600" title="${categoria.route_name || ''}">
                                <i class="bi bi-link-45deg"></i>
                                ${categoria.route_name || ''}
                            </p>
                        </div>
                        ${categoria.orden ? `<span class="shrink-0 text-xs text-gray-400" title="Orden">#${categoria.orden}</span>` : ''}
                    </div>
                </button>
            `;

            // Insertar el nuevo form
            contenedor.appendChild(nuevoForm);

            // Reordenar según el campo orden
            reordenarCategorias();
        }

        // ====================================================================
        // Funcion que usamos para ACTUALIZAR dinamicamente las categorias
        // ====================================================================
        function actualizarCategoriaEnUI(data) {
            if (!data.success || !data.categoria) return;

            const categoria = data.categoria;
            const boton = document.querySelector(`[data-categoria-id="${categoria.id}"]`);

            if (!boton) return;

            // Actualizar datasets
            boton.dataset.categoriaName = categoria.name;
            boton.dataset.categoriaIcono = categoria.icono || '';
            boton.dataset.categoriaColor = categoria.color || 'gray';
            boton.dataset.categoriaRoute = categoria.route_name || '';
            boton.dataset.categoriaOrden = categoria.orden || '';
            boton.dataset.categoriaModuloId = categoria.modulo_id || '';

            // Actualizar icono
            const icono = boton.querySelector('i');
            if (icono) {
                icono.className = `${categoria.icono || 'bi bi-folder'} text-sm`;
            }

            // Actualizar span del color
            const spanIcono = boton.querySelector('span[class*="bg-"]');
            if (spanIcono) {
                spanIcono.className =
                    `bg-${categoria.color || 'gray'}-500 flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-gray-200`;
            }

            // Actualizar nombre
            const nombre = boton.querySelector('p[title]');
            if (nombre) {
                nombre.textContent = categoria.name;
                nombre.title = categoria.name;
            }

            // Actualizar ruta
            const ruta = boton.querySelectorAll('p[title]')[1];
            if (ruta) {
                ruta.textContent = categoria.route_name || '';
                ruta.title = categoria.route_name || '';
            }

            // Actualizar orden
            const ordenSpan = boton.querySelector('span[title="Orden"]');
            if (ordenSpan) {
                if (categoria.orden) {
                    ordenSpan.textContent = `#${categoria.orden}`;
                } else {
                    ordenSpan.remove();
                }
            }

            // Reordenar
            reordenarCategorias();
        }

        function reordenarCategorias() {
            reordenarElementos('contenedor-categorias', 'categoria-item-form', 'categoria');
        }
    </script>
@endpush

@include('core::rolesypermisos.modalcreatecategoria')
@include('core::rolesypermisos.modaleditarcategoria')
