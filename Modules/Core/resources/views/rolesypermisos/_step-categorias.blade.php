@php
    use App\Helpers\PermissionHelper;
    $userPermissions = PermissionHelper::getUserPermissions();
@endphp

<div
    id="contenedor-categorias"
    :class="vista === 'cuadricula'
        ? 'explorer-grid grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3'
        : 'explorer-list flex flex-col gap-1.5'"
>
    @forelse ($categorias as $categoriaitem)
        <form
            action="{{ route('datos.rolesypermisos.index') }}"
            class="categoria-item-form shrink-0 p-0"
        >
            <input type="hidden" name="rol" value="{{ $rol }}">
            <input type="hidden" name="modulo_id" value="{{ $modulo_id }}">
            <input type="hidden" name="categoria" value="{{ $categoriaitem->id }}">
            <button
                class="explorer-item {{ $categoria_id == $categoriaitem->id ? 'bg-indigo-50' : 'hover:bg-gray-50' }} group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition-all duration-150"
                data-categoria-id="{{ $categoriaitem->id }}"
                data-categoria-name="{{ $categoriaitem->name }}"
                data-categoria-icono="{{ $categoriaitem->icono }}"
                data-categoria-color="{{ $categoriaitem->color }}"
                data-categoria-route="{{ $categoriaitem->route_name }}"
                data-categoria-orden="{{ $categoriaitem->orden }}"
                data-categoria-modulo-id="{{ $categoriaitem->modulo_id }}"
                oncontextmenu="showContextMenuCategoria(event, this)"
            >
                <span class="explorer-icon bg-{{ $categoriaitem->color ?? 'amber' }}-100 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl">
                    <i class="{{ $categoriaitem->icono ?? 'bi bi-folder-fill' }} text-{{ $categoriaitem->color ?? 'amber' }}-600 text-sm"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="explorer-name m-0 truncate text-sm font-semibold text-gray-800" title="{{ $categoriaitem->name }}">
                        {{ $categoriaitem->name }}
                    </p>
                    <p class="explorer-route m-0 truncate text-xs text-gray-400" title="{{ $categoriaitem->route_name }}">
                        <i class="bi bi-link-45deg"></i>
                        {{ $categoriaitem->route_name }}
                    </p>
                </div>
                @if (isset($categoriaitem->orden))
                    <span class="explorer-orden shrink-0 text-xs text-gray-400" title="Orden">#{{ $categoriaitem->orden }}</span>
                @endif
                <i class="explorer-chevron bi bi-chevron-right shrink-0 text-gray-300 opacity-0 transition-opacity group-hover:opacity-100"></i>
            </button>
        </form>
    @empty
        <div
            class="col-span-full flex min-h-56 w-full flex-col items-center justify-center text-center text-gray-400"
            id="empty-state-categorias"
        >
            <i class="bi bi-ban text-4xl"></i>
            <span class="mt-2 text-lg font-semibold">Sin categorías</span>
            <p class="mt-2 text-center text-sm">Selecciona un módulo para ver sus categorías.</p>
        </div>
    @endforelse
</div>

@include('core::rolesypermisos._context-menu', [
    'id' => 'context-menu-categoria',
    'editarFunction' => 'editarCategoriaFromContext()',
    'eliminarFunction' => 'eliminarCategoriaFromContext()',
    'verTodosRoute' => route('datos.categorytypepermissions.index'),
    'itemName' => 'categoría',
])
@include('core::rolesypermisos._modal-confirmar-eliminar', [
    'id' => 'modalConfirmarEliminarCategoria',
    'itemName' => 'Categoría',
    'nombreId' => 'nombreCategoriaEliminar',
    'confirmarFunction' => 'confirmarEliminacionCategoria(event)',
    'cerrarFunction' => 'cerrarModalEliminarCategoria()',
])

@push('scripts')
<script data-rp-paso>
    let categoriaSeleccionada = null;

    function showContextMenuCategoria(e, button) {
        e.preventDefault();
        e.stopPropagation();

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
        if (!menu) return;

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

    function hideContextMenuCategoria() {
        const menu = document.getElementById('context-menu-categoria');
        if (menu) menu.style.display = 'none';
        categoriaSeleccionada = null;
    }

    function editarCategoriaFromContext() {
        if (!categoriaSeleccionada) return;

        const categoriaData = { ...categoriaSeleccionada };
        hideContextMenuCategoria();

        const form = document.querySelector('#modalEditarCategoria form');
        if (form) {
            form.action = `/core/categorytypepermissions/${categoriaData.id}`;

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

            const moduloSelect = form.querySelector('select[name="modulo_id"], input[name="modulo_id"]');
            if (moduloSelect) {
                moduloSelect.value = categoriaData.modulo_id || '';
            }
        }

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

        const categoriaData = { ...categoriaSeleccionada };
        hideContextMenuCategoria();

        document.getElementById('nombreCategoriaEliminar').textContent = categoriaData.name;

        const modal = document.getElementById('modalConfirmarEliminarCategoria');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');

        const backdrop = document.createElement('div');
        backdrop.className = 'bg-gray-900/75 fixed inset-0 z-[99998]';
        backdrop.id = 'backdrop-eliminar-categoria';
        backdrop.addEventListener('click', cerrarModalEliminarCategoria);
        document.body.appendChild(backdrop);
        document.body.classList.add('overflow-hidden');

        window.categoriaAEliminar = categoriaData;
    }

    function confirmarEliminacionCategoria(e) {
        e.preventDefault();
        e.stopPropagation();

        if (!window.categoriaAEliminar) return;

        const categoriaData = window.categoriaAEliminar;
        cerrarModalEliminarCategoria();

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
                    const categoriaBoton = document.querySelector(`[data-categoria-id="${categoriaData.id}"]`);
                    if (categoriaBoton) {
                        const formContenedor = categoriaBoton.closest('form');
                        if (formContenedor) formContenedor.remove();
                    }

                    showAlert('success', data.message || 'Categoría eliminada correctamente.');

                    const contenedorCategorias = document.querySelector('#contenedor-categorias');
                    if (contenedorCategorias) {
                        const categoriasRestantes = contenedorCategorias.querySelectorAll('form');
                        if (categoriasRestantes.length === 0) {
                            contenedorCategorias.innerHTML = `
                                <div class="col-span-full flex min-h-56 w-full flex-col items-center justify-center text-center text-gray-400" id="empty-state-categorias">
                                    <i class="bi bi-ban text-4xl"></i>
                                    <span class="mt-2 text-lg font-semibold">Sin categorías</span>
                                    <p class="mt-2 text-center text-sm">Selecciona un módulo para ver sus categorías.</p>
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
    }

    function cerrarModalEliminarCategoria() {
        const modal = document.getElementById('modalConfirmarEliminarCategoria');
        if (modal) {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
        }

        const backdrop = document.getElementById('backdrop-eliminar-categoria');
        if (backdrop) backdrop.remove();
        document.body.classList.remove('overflow-hidden');

        window.categoriaAEliminar = null;
    }

    document.addEventListener('click', hideContextMenuCategoria);
    document.addEventListener('scroll', hideContextMenuCategoria, true);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideContextMenuCategoria();
            cerrarModalEliminarCategoria();
        }
    });

    function reordenarCategorias() { reordenarElementos('contenedor-categorias', 'categoria-item-form', 'categoria'); }
    function agregarCategoriaEnUI(data) {
        if (!data.success || !data.categoria) return;
        const categoria = data.categoria;
        const contenedor = document.getElementById('contenedor-categorias');
        if (!contenedor) return;
        const emptyState = document.getElementById('empty-state-categorias');
        if (emptyState) emptyState.remove();
        const nuevoForm = document.createElement('form');
        nuevoForm.action = '{{ route('datos.rolesypermisos.index') }}';
        nuevoForm.className = 'categoria-item-form shrink-0 p-0';
        nuevoForm.innerHTML = `
            <input type="hidden" name="rol" value="{{ $rol }}">
            <input type="hidden" name="modulo_id" value="{{ $modulo_id }}">
            <input type="hidden" name="categoria" value="${categoria.id}">
            <button
                class="explorer-item hover:bg-gray-50 group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition-all duration-150"
                data-categoria-id="${categoria.id}"
                data-categoria-name="${categoria.name}"
                data-categoria-icono="${categoria.icono || ''}"
                data-categoria-color="${categoria.color || 'amber'}"
                data-categoria-route="${categoria.route_name || ''}"
                data-categoria-orden="${categoria.orden || ''}"
                data-categoria-modulo-id="${categoria.modulo_id || ''}"
                oncontextmenu="showContextMenuCategoria(event, this)"
            >
                <span class="explorer-icon bg-${categoria.color || 'amber'}-100 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl">
                    <i class="${categoria.icono || 'bi bi-folder-fill'} text-${categoria.color || 'amber'}-600 text-sm"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="explorer-name m-0 truncate text-sm font-semibold text-gray-800" title="${categoria.name}">${categoria.name}</p>
                    <p class="explorer-route m-0 truncate text-xs text-gray-400" title="${categoria.route_name || ''}"><i class="bi bi-link-45deg"></i> ${categoria.route_name || ''}</p>
                </div>
                ${categoria.orden ? `<span class="explorer-orden shrink-0 text-xs text-gray-400" title="Orden">#${categoria.orden}</span>` : ''}
                <i class="explorer-chevron bi bi-chevron-right shrink-0 text-gray-300 opacity-0 transition-opacity group-hover:opacity-100"></i>
            </button>
        `;
        contenedor.appendChild(nuevoForm);
        reordenarCategorias();
    }
    function actualizarCategoriaEnUI(data) {
        if (!data.success || !data.categoria) return;
        const categoria = data.categoria;
        const boton = document.querySelector(`[data-categoria-id="${categoria.id}"]`);
        if (!boton) return;
        boton.dataset.categoriaName = categoria.name;
        boton.dataset.categoriaIcono = categoria.icono || '';
        boton.dataset.categoriaColor = categoria.color || 'gray';
        boton.dataset.categoriaRoute = categoria.route_name || '';
        boton.dataset.categoriaOrden = categoria.orden || '';
        boton.dataset.categoriaModuloId = categoria.modulo_id || '';
        const icono = boton.querySelector('i');
        if (icono) icono.className = `${categoria.icono || 'bi bi-folder'} text-${categoria.color || 'amber'}-600 text-sm`;
        const spanIcono = boton.querySelector('span[class*="bg-"]');
        if (spanIcono) spanIcono.className = `bg-${categoria.color || 'amber'}-100 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl`;
        const nombre = boton.querySelector('p[title]');
        if (nombre) { nombre.textContent = categoria.name; nombre.title = categoria.name; }
        const ruta = boton.querySelectorAll('p[title]')[1];
        if (ruta) { ruta.textContent = categoria.route_name || ''; ruta.title = categoria.route_name || ''; }
        const ordenSpan = boton.querySelector('span[title="Orden"]');
        if (ordenSpan) { if (categoria.orden) { ordenSpan.textContent = `#${categoria.orden}`; } else { ordenSpan.remove(); } }
        reordenarCategorias();
    }
</script>
@endpush

@include('core::rolesypermisos.modalcreatecategoria')
@include('core::rolesypermisos.modaleditarcategoria')
