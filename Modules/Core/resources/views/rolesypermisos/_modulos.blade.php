{{-- ====================================================== --}}
{{-- COLUMNA 0: MODULOS --}}
{{-- ====================================================== --}}
<div class="dsh-card flex h-full flex-col">
    <div class="mb-3 flex shrink-0 items-center justify-between border-b border-gray-100 pb-2">
        <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-700">
            <i class="bi bi-collection text-indigo-500"></i>
            Modulos
        </h2>
        <div class="flex gap-2 align-top">
            <button
                type="button"
                class="dsh-btn dsh-btn-primary"
                data-modal-toggle="modalCrearModulo"
                {{ $rol == '' ? 'disabled' : '' }}
            >
                <i class="bi bi-plus-lg"></i>
                Nuevo
            </button>
            <a
                href="{{ route('datos.modulos.index') }}"
                class="dsh-btn dsh-btn-secondary"
                target="_blank"
                title="Ver todos los modulos"
            >
                <i class="bi bi-box-arrow-up-right"></i>
            </a>
        </div>
    </div>

    <div
        class="flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto"
        id="contenedor-modulos"
    >
        @forelse ($modulos_loc as $moduloitem)
            <form
                action="{{ route('datos.rolesypermisos.index') }}"
                class="modulo-item-form shrink-0 p-0"
            >
                <input
                    type="hidden"
                    name="rol"
                    value="{{ $rol }}"
                >
                <input
                    type="hidden"
                    name="modulo_id"
                    value="{{ $moduloitem->id }}"
                >
                <button
                    class="{{ $modulo_id == $moduloitem->id ? 'bg-indigo-50 border-indigo-300 shadow-sm' : 'border-gray-200 hover:bg-gray-50 hover:border-gray-300' }} w-full rounded-lg border px-3 py-2 text-left transition-all duration-200"
                    data-modulo-id="{{ $moduloitem->id }}"
                    data-modulo-name="{{ $moduloitem->name }}"
                    data-modulo-icono="{{ $moduloitem->icono }}"
                    data-modulo-color="{{ $moduloitem->color_hex }}"
                    data-modulo-codigo="{{ $moduloitem->codigo_sello }}"
                    data-modulo-route="{{ $moduloitem->route_name }}"
                    data-modulo-orden="{{ $moduloitem->orden }}"
                    data-modulo-activo="{{ $moduloitem->activo }}"
                    oncontextmenu="showContextMenuModulo(event, this)"
                >
                    <div class="flex items-center gap-2">
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-white"
                            style="background: {{ $moduloitem->color_hex }}"
                            data-modulo-chip
                        >
                            <i class="{{ $moduloitem->icono ?? 'bi bi-box' }} text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p
                                class="m-0 truncate text-sm font-semibold text-gray-800"
                                title="{{ $moduloitem->name }}"
                            >
                                {{ $moduloitem->name }}
                            </p>
                            <p
                                class="m-0 truncate text-xs text-gray-600"
                                title="{{ $moduloitem->route_name }}"
                            >
                                <i class="bi bi-link-45deg"></i>
                                {{ $moduloitem->route_name }}
                            </p>
                        </div>
                        @if (isset($moduloitem->orden))
                            <span
                                class="shrink-0 text-xs text-gray-400"
                                title="Orden"
                            >
                                #{{ $moduloitem->orden }}
                            </span>
                        @endif
                    </div>
                </button>
            </form>
        @empty
            <div
                class="flex flex-col items-center pt-16 text-gray-400"
                id="empty-state-modulos"
            >
                <i class="bi bi-ban text-4xl"></i>
                <span class="mt-2 text-lg font-semibold">Sin modulos</span>
                <p class="mt-2 text-center text-sm">
                    No hay modulos para mostrar,<br>
                    selecciona un rol.
                </p>
            </div>
        @endforelse
    </div>
</div>

<!-- Menú contextual para módulos -->
@include('core::rolesypermisos._context-menu', [
    'id' => 'context-menu-modulo',
    'editarFunction' => 'editarModuloFromContext()',
    'eliminarFunction' => 'eliminarModuloFromContext()',
    'verTodosRoute' => route('datos.modulos.index'),
    'itemName' => 'módulo',
])

<!-- Modal de confirmación para eliminar -->
@include('core::rolesypermisos._modal-confirmar-eliminar', [
    'id' => 'modalConfirmarEliminar',
    'itemName' => 'Módulo',
    'nombreId' => 'nombreModuloEliminar',
    'confirmarFunction' => 'confirmarEliminacion(event)',
    'cerrarFunction' => 'cerrarModalEliminar()',
])

@push('scripts')
    <script>
        let moduloSeleccionado = null;

        function showContextMenuModulo(e, button) {
            e.preventDefault();
            e.stopPropagation();

            // Obtener datos del módulo
            moduloSeleccionado = {
                id: button.dataset.moduloId,
                name: button.dataset.moduloName,
                icono: button.dataset.moduloIcono,
                color: button.dataset.moduloColor,
                codigo: button.dataset.moduloCodigo,
                route: button.dataset.moduloRoute,
                orden: button.dataset.moduloOrden,
                activo: button.dataset.moduloActivo,
            };

            const menu = document.getElementById('context-menu-modulo');

            // Actualizar enlace "Ver todos"
            const verLink = document.getElementById('context-ver-context-menu-modulo');
            verLink.href = '{{ route('datos.modulos.index') }}';

            // Posicionar el menú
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

        function hideContextMenuModulo() {
            const menu = document.getElementById('context-menu-modulo');
            if (menu) {
                menu.style.display = 'none';
            }
            moduloSeleccionado = null;
        }

        function editarModuloFromContext() {
            if (!moduloSeleccionado) return;

            const moduloData = {
                ...moduloSeleccionado
            };
            hideContextMenuModulo();

            // Obtener el formulario del modal
            const form = document.querySelector('#modalEditarModulo form');

            if (form) {
                // Actualizar la acción del formulario
                form.action = `/core/modulos/${moduloData.id}`;

                // Poblar campos
                const fields = {
                    'name': moduloData.name,
                    'icono': moduloData.icono,
                    'color': moduloData.color,
                    'codigo': moduloData.codigo,
                    'route_name': moduloData.route,
                    'orden': moduloData.orden,
                };

                Object.keys(fields).forEach(key => {
                    const input = form.querySelector(`[name="${key}"]`);
                    if (input) {
                        if (input.type === 'hidden' && input.closest('.color-picker-component')) {
                            if (window.updateColorPicker) {
                                window.updateColorPicker(input.id, fields[key] ?? '');
                            } else {
                                input.value = fields[key] ?? '';
                            }
                        } else {
                            input.value = fields[key] ?? '';
                        }
                    }
                });

                // Actualizar checkbox de activo
                const activoCheckbox = form.querySelector('input[name="activo"]');
                if (activoCheckbox) {
                    activoCheckbox.checked = (moduloData.activo == 1 || moduloData.activo === '1' || moduloData.activo ===
                        true);
                }
            }

            // Abrir modal usando Flowbite
            const modalElement = document.getElementById('modalEditarModulo');
            if (modalElement) {
                if (window.modalesAjaxInstancias && window.modalesAjaxInstancias['modalEditarModulo']) {
                    window.modalesAjaxInstancias['modalEditarModulo'].show();
                } else if (typeof Modal !== 'undefined') {
                    const modal = new Modal(modalElement);
                    modal.show();
                } else {
                    modalElement.classList.remove('hidden');
                    modalElement.setAttribute('aria-hidden', 'false');
                }
            }
        }

        function eliminarModuloFromContext() {
            if (!moduloSeleccionado) return;

            const moduloData = {
                ...moduloSeleccionado
            };
            hideContextMenuModulo();

            // Mostrar modal de confirmación
            document.getElementById('nombreModuloEliminar').textContent = moduloData.name;

            const modal = document.getElementById('modalConfirmarEliminar');
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');

            // Agregar backdrop
            const backdrop = document.createElement('div');
            backdrop.className = 'bg-gray-900/75 fixed inset-0 z-[99998]';
            backdrop.id = 'backdrop-eliminar';
            backdrop.addEventListener('click', cerrarModalEliminar);
            document.body.appendChild(backdrop);
            document.body.classList.add('overflow-hidden');

            // Guardar datos para la confirmación
            window.moduloAEliminar = moduloData;
        }

        function confirmarEliminacion(e) {
            // The DELETE method is not supported for route core/rolesypermisos. Supported methods: GET, HEAD, POST.
            // The DELETE method is not supported for route core/rolesypermisos. Supported methods: GET, HEAD, POST.
            e.preventDefault();
            e.stopPropagation();

            console.log('confirmarEliminacion');

            if (!window.moduloAEliminar) return;

            const moduloData = window.moduloAEliminar;

            // Cerrar modal de confirmación
            cerrarModalEliminar();

            console.log(`/core/modulos/${moduloData.id}`);
            console.log(document.querySelector('meta[name="csrf-token"]').content);


            // Realizar petición AJAX
            fetch(`/core/modulos/${moduloData.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                })
                .then(response => response.json())
                .then(data => {
                    console.log('data -> ' + data);
                    console.log(data);
                    if (data.success) {
                        console.log('success');
                        // Eliminar el botón del módulo del DOM
                        const moduloBoton = document.querySelector(`[data-modulo-id="${moduloData.id}"]`);
                        if (moduloBoton) {
                            const formContenedor = moduloBoton.closest('form');
                            if (formContenedor) {
                                formContenedor.remove();
                            }
                        }

                        // Mostrar mensaje de éxito
                        showAlert('success', data.message || 'Módulo eliminado correctamente.');

                        // Si no hay más módulos, mostrar el empty state
                        const contenedorModulos = document.querySelector('#contenedor-modulos');
                        if (contenedorModulos) {
                            const modulosRestantes = contenedorModulos.querySelectorAll('form');
                            if (modulosRestantes.length === 0) {
                                contenedorModulos.innerHTML = `
                                    <div class="flex flex-col items-center pt-16 text-gray-400">
                                        <i class="bi bi-ban text-4xl"></i>
                                        <span class="mt-2 text-lg font-semibold">Sin modulos</span>
                                        <p class="mt-2 text-center text-sm">
                                            No hay modulos para mostrar,<br>
                                            selecciona un rol.
                                        </p>
                                    </div>
                                `;
                            }
                        }
                    } else {
                        console.log(data.message);

                        showAlert('error', data.message || 'Error al eliminar el módulo.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('error', 'Ocurrió un error al procesar la solicitud.');
                });

            console.log('end');

            return '';
        }

        function cerrarModalEliminar() {
            const modal = document.getElementById('modalConfirmarEliminar');
            if (modal) {
                modal.classList.add('hidden');
                modal.setAttribute('aria-hidden', 'true');
            }

            // Remover backdrop
            const backdrop = document.getElementById('backdrop-eliminar');
            if (backdrop) backdrop.remove();
            document.body.classList.remove('overflow-hidden');

            window.moduloAEliminar = null;
        }

        // Cerrar menú contextual al hacer clic en cualquier lugar
        document.addEventListener('click', hideContextMenuModulo);

        // Cerrar menú contextual y modal al presionar Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideContextMenuModulo();
                cerrarModalEliminar();
            }
        });

        // Cerrar menú contextual al hacer scroll
        document.addEventListener('scroll', hideContextMenuModulo, true);

        // ====================================================================
        // Funcion que usamos para AGREGAR dinamicamente los modulos
        // ====================================================================
        function agregarModuloEnUI(data) {
            if (!data.success || !data.modulo) return;

            const modulo = data.modulo;
            const contenedor = document.getElementById('contenedor-modulos');

            if (!contenedor) return;

            // Si existe el empty state, removerlo
            const emptyState = document.getElementById('empty-state-modulos');
            if (emptyState) {
                emptyState.remove();
            }

            // Crear el HTML del nuevo módulo
            const nuevoForm = document.createElement('form');
            nuevoForm.action = '{{ route('datos.rolesypermisos.index') }}';
            nuevoForm.className = 'modulo-item-form shrink-0 p-0';

            const rolId = document.querySelector('input[name="rol"]')?.value || '';

            nuevoForm.innerHTML = `
                <input type="hidden" name="rol" value="${rolId}">
                <input type="hidden" name="modulo_id" value="${modulo.id}">
                <button
                    class="border-gray-200 hover:bg-gray-50 hover:border-gray-300 w-full rounded-lg border px-3 py-2 text-left transition-all duration-200"
                    data-modulo-id="${modulo.id}"
                    data-modulo-name="${modulo.name}"
                    data-modulo-icono="${modulo.icono || ''}"
                    data-modulo-color="${modulo.color || '#4338CA'}"
                    data-modulo-codigo="${modulo.codigo || ''}"
                    data-modulo-route="${modulo.route_name || ''}"
                    data-modulo-orden="${modulo.orden || ''}"
                    data-modulo-activo="${modulo.activo ? '1' : '0'}"
                    oncontextmenu="showContextMenuModulo(event, this)"
                >
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-white" style="background: ${modulo.color || '#4338CA'}" data-modulo-chip>
                            <i class="${modulo.icono || 'bi bi-box'} text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="m-0 truncate text-sm font-semibold text-gray-800" title="${modulo.name}">
                                ${modulo.name}
                            </p>
                            <p class="m-0 truncate text-xs text-gray-600" title="${modulo.route_name || ''}">
                                <i class="bi bi-link-45deg"></i>
                                ${modulo.route_name || ''}
                            </p>
                        </div>
                        ${modulo.orden ? `<span class="shrink-0 text-xs text-gray-400" title="Orden">#${modulo.orden}</span>` : ''}
                    </div>
                </button>
            `;

            // Insertar el nuevo form
            contenedor.appendChild(nuevoForm);

            // Reordenar según el campo orden
            reordenarModulos();
        }

        // ====================================================================
        // Funcion que usamos para ACTUALIZAR dinamicamente los modulos
        // ====================================================================
        function actualizarModuloEnUI(data) {
            console.log('data');
            console.log(data.success);
            console.log(data.modulo);

            if (!data.success || !data.modulo) return;

            const modulo = data.modulo;
            const boton = document.querySelector(`[data-modulo-id="${modulo.id}"]`);

            if (!boton) return;

            // Actualizar datasets
            boton.dataset.moduloName = modulo.name;
            boton.dataset.moduloIcono = modulo.icono || '';
            boton.dataset.moduloColor = modulo.color || '#4338CA';
            boton.dataset.moduloCodigo = modulo.codigo || '';
            boton.dataset.moduloRoute = modulo.route_name || '';
            boton.dataset.moduloOrden = modulo.orden || '';
            boton.dataset.moduloActivo = modulo.activo ? '1' : '0';

            // Actualizar icono
            const icono = boton.querySelector('i');
            if (icono) {
                icono.className = `${modulo.icono || 'bi bi-box'} text-sm`;
            }

            // Actualizar span del color
            const spanIcono = boton.querySelector('[data-modulo-chip]');
            if (spanIcono) {
                spanIcono.style.background = modulo.color || '#4338CA';
            }

            // Actualizar nombre
            const nombre = boton.querySelector('p[title]');
            if (nombre) {
                nombre.textContent = modulo.name;
                nombre.title = modulo.name;
            }

            // Actualizar ruta
            const ruta = boton.querySelectorAll('p[title]')[1];
            if (ruta) {
                ruta.textContent = modulo.route_name || '';
                ruta.title = modulo.route_name || '';
            }

            // Actualizar orden
            const ordenSpan = boton.querySelector('span[title="Orden"]');
            if (ordenSpan) {
                if (modulo.orden) {
                    ordenSpan.textContent = `#${modulo.orden}`;
                } else {
                    ordenSpan.remove();
                }
            }

            // Actualizar clases del botón
            boton.className =
                `${modulo.activo ? 'bg-indigo-50 border-indigo-300 shadow-sm' : 'border-gray-200 hover:bg-gray-50 hover:border-gray-300'} w-full rounded-lg border px-3 py-2 text-left transition-all duration-200`;

            // Reordenar el botón según su orden
            reordenarModulos();
        }

        function reordenarModulos() {
            reordenarElementos('contenedor-modulos', 'modulo-item-form', 'modulo');
        }
    </script>
@endpush

@include('core::rolesypermisos.modalcreatemodulo')
@include('core::rolesypermisos.modaleditarmodulo')
