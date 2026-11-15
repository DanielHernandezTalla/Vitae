@php
    use App\Helpers\PermissionHelper;
    $userPermissions = PermissionHelper::getUserPermissions();
@endphp

<div
    id="contenedor-modulos"
    :class="vista === 'cuadricula'
        ? 'explorer-grid grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3'
        : 'explorer-list flex flex-col gap-1.5'"
>
    @forelse ($modulos_loc as $moduloitem)
        <form
            action="{{ route('datos.rolesypermisos.index') }}"
            class="modulo-item-form shrink-0 p-0"
        >
            <input type="hidden" name="rol" value="{{ $rol }}">
            <input type="hidden" name="modulo_id" value="{{ $moduloitem->id }}">
            <button
                class="explorer-item {{ $modulo_id == $moduloitem->id ? 'bg-indigo-50' : 'hover:bg-gray-50' }} group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition-all duration-150"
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
                <span
                    class="explorer-icon flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                    style="background: {{ $moduloitem->color_hex }}1A; color: {{ $moduloitem->color_hex }}"
                    data-modulo-chip
                >
                    <i class="{{ $moduloitem->icono ?? 'bi bi-box' }} text-sm"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="explorer-name m-0 truncate text-sm font-semibold text-gray-800" title="{{ $moduloitem->name }}">
                        {{ $moduloitem->name }}
                    </p>
                    <p class="explorer-route m-0 truncate text-xs text-gray-400" title="{{ $moduloitem->route_name }}">
                        <i class="bi bi-link-45deg"></i>
                        {{ $moduloitem->route_name }}
                    </p>
                </div>
                @if (isset($moduloitem->orden))
                    <span class="explorer-orden shrink-0 text-xs text-gray-400" title="Orden">#{{ $moduloitem->orden }}</span>
                @endif
                <i class="explorer-chevron bi bi-chevron-right shrink-0 text-gray-300 opacity-0 transition-opacity group-hover:opacity-100"></i>
            </button>
        </form>
    @empty
        <div class="flex flex-col items-center pt-16 text-gray-400" id="empty-state-modulos">
            <i class="bi bi-ban text-4xl"></i>
            <span class="mt-2 text-lg font-semibold">Sin módulos</span>
            <p class="mt-2 text-center text-sm">No hay módulos para mostrar.</p>
        </div>
    @endforelse
</div>

@include('core::rolesypermisos._context-menu', [
    'id' => 'context-menu-modulo',
    'editarFunction' => 'editarModuloFromContext()',
    'eliminarFunction' => 'eliminarModuloFromContext()',
    'verTodosRoute' => route('datos.modulos.index'),
    'itemName' => 'módulo',
])
@include('core::rolesypermisos._modal-confirmar-eliminar', [
    'id' => 'modalConfirmarEliminar',
    'itemName' => 'Módulo',
    'nombreId' => 'nombreModuloEliminar',
    'confirmarFunction' => 'confirmarEliminacion(event)',
    'cerrarFunction' => 'cerrarModalEliminar()',
])

@push('scripts')
<script data-rp-paso>
    let moduloSeleccionado = null;

    function showContextMenuModulo(e, button) {
        e.preventDefault();
        e.stopPropagation();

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

    function hideContextMenuModulo() {
        const menu = document.getElementById('context-menu-modulo');
        if (menu) menu.style.display = 'none';
        moduloSeleccionado = null;
    }

    function editarModuloFromContext() {
        if (!moduloSeleccionado) return;

        const moduloData = { ...moduloSeleccionado };
        hideContextMenuModulo();

        const form = document.querySelector('#modalEditarModulo form');
        if (form) {
            form.action = `/core/modulos/${moduloData.id}`;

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

            const activoCheckbox = form.querySelector('input[name="activo"]');
            if (activoCheckbox) {
                activoCheckbox.checked = (moduloData.activo == 1 || moduloData.activo === '1' || moduloData.activo === true);
            }
        }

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

        const moduloData = { ...moduloSeleccionado };
        hideContextMenuModulo();

        document.getElementById('nombreModuloEliminar').textContent = moduloData.name;

        const modal = document.getElementById('modalConfirmarEliminar');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');

        const backdrop = document.createElement('div');
        backdrop.className = 'bg-gray-900/75 fixed inset-0 z-[99998]';
        backdrop.id = 'backdrop-eliminar';
        backdrop.addEventListener('click', cerrarModalEliminar);
        document.body.appendChild(backdrop);
        document.body.classList.add('overflow-hidden');

        window.moduloAEliminar = moduloData;
    }

    function confirmarEliminacion(e) {
        e.preventDefault();
        e.stopPropagation();

        if (!window.moduloAEliminar) return;

        const moduloData = window.moduloAEliminar;
        cerrarModalEliminar();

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
                if (data.success) {
                    const moduloBoton = document.querySelector(`[data-modulo-id="${moduloData.id}"]`);
                    if (moduloBoton) {
                        const formContenedor = moduloBoton.closest('form');
                        if (formContenedor) formContenedor.remove();
                    }

                    showAlert('success', data.message || 'Módulo eliminado correctamente.');

                    const contenedorModulos = document.querySelector('#contenedor-modulos');
                    if (contenedorModulos) {
                        const modulosRestantes = contenedorModulos.querySelectorAll('form');
                        if (modulosRestantes.length === 0) {
                            contenedorModulos.innerHTML = `
                                <div class="flex flex-col items-center pt-16 text-gray-400">
                                    <i class="bi bi-ban text-4xl"></i>
                                    <span class="mt-2 text-lg font-semibold">Sin módulos</span>
                                    <p class="mt-2 text-center text-sm">No hay módulos para mostrar.</p>
                                </div>
                            `;
                        }
                    }
                } else {
                    showAlert('error', data.message || 'Error al eliminar el módulo.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('error', 'Ocurrió un error al procesar la solicitud.');
            });
    }

    function cerrarModalEliminar() {
        const modal = document.getElementById('modalConfirmarEliminar');
        if (modal) {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
        }

        const backdrop = document.getElementById('backdrop-eliminar');
        if (backdrop) backdrop.remove();
        document.body.classList.remove('overflow-hidden');

        window.moduloAEliminar = null;
    }

    document.addEventListener('click', hideContextMenuModulo);
    document.addEventListener('scroll', hideContextMenuModulo, true);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideContextMenuModulo();
            cerrarModalEliminar();
        }
    });

    function reordenarModulos() { reordenarElementos('contenedor-modulos', 'modulo-item-form', 'modulo'); }
    function agregarModuloEnUI(data) {
        if (!data.success || !data.modulo) return;
        const modulo = data.modulo;
        const contenedor = document.getElementById('contenedor-modulos');
        if (!contenedor) return;
        const emptyState = document.getElementById('empty-state-modulos');
        if (emptyState) emptyState.remove();
        const nuevoForm = document.createElement('form');
        nuevoForm.action = '{{ route('datos.rolesypermisos.index') }}';
        nuevoForm.className = 'modulo-item-form shrink-0 p-0';
        const rolId = document.querySelector('input[name="rol"]')?.value || '';
        nuevoForm.innerHTML = `
            <input type="hidden" name="rol" value="${rolId}">
            <input type="hidden" name="modulo_id" value="${modulo.id}">
            <button
            class="explorer-item hover:bg-gray-50 group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition-all duration-150"
                data-modulo-id="${modulo.id}"
                data-modulo-name="${modulo.name}"
                data-modulo-icono="${modulo.icono || ''}"
                data-modulo-color="${modulo.color || '#c93c1e'}"
                data-modulo-codigo="${modulo.codigo || ''}"
                data-modulo-route="${modulo.route_name || ''}"
                data-modulo-orden="${modulo.orden || ''}"
                data-modulo-activo="${modulo.activo ? '1' : '0'}"
                oncontextmenu="showContextMenuModulo(event, this)"
            >
                <span class="explorer-icon flex h-9 w-9 shrink-0 items-center justify-center rounded-xl" style="background: ${modulo.color || '#c93c1e'}1A; color: ${modulo.color || '#c93c1e'}" data-modulo-chip>
                    <i class="${modulo.icono || 'bi bi-box'} text-sm"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="explorer-name m-0 truncate text-sm font-semibold text-gray-800" title="${modulo.name}">${modulo.name}</p>
                    <p class="explorer-route m-0 truncate text-xs text-gray-400" title="${modulo.route_name || ''}"><i class="bi bi-link-45deg"></i> ${modulo.route_name || ''}</p>
                </div>
                ${modulo.orden ? `<span class="explorer-orden shrink-0 text-xs text-gray-400" title="Orden">#${modulo.orden}</span>` : ''}
                <i class="explorer-chevron bi bi-chevron-right shrink-0 text-gray-300 opacity-0 transition-opacity group-hover:opacity-100"></i>
            </button>
        `;
        contenedor.appendChild(nuevoForm);
        reordenarModulos();
    }

    function actualizarModuloEnUI(data) {
        console.log(data);

        if (!data.success || !data.modulo) return;
        const modulo = data.modulo;
        const boton = document.querySelector(`[data-modulo-id="${modulo.id}"]`);
        if (!boton) return;
        boton.dataset.moduloName = modulo.name;
        boton.dataset.moduloIcono = modulo.icono || '';
        boton.dataset.moduloColor = modulo.color || '#c93c1e';
        boton.dataset.moduloCodigo = modulo.codigo || '';
        boton.dataset.moduloRoute = modulo.route_name || '';
        boton.dataset.moduloOrden = modulo.orden || '';
        boton.dataset.moduloActivo = modulo.activo ? '1' : '0';
        const icono = boton.querySelector('i');
        if (icono) icono.className = `${modulo.icono || 'bi bi-box'} text-sm`;
        const spanIcono = boton.querySelector('[data-modulo-chip]');
        if (spanIcono) { spanIcono.style.background = `${modulo.color || '#c93c1e'}1A`; spanIcono.style.color = modulo.color || '#c93c1e'; }
        const nombre = boton.querySelector('p[title]');
        if (nombre) { nombre.textContent = modulo.name; nombre.title = modulo.name; }
        const ruta = boton.querySelectorAll('p[title]')[1];
        if (ruta) { ruta.textContent = modulo.route_name || ''; ruta.title = modulo.route_name || ''; }
        const ordenSpan = boton.querySelector('span[title="Orden"]');
        if (ordenSpan) {
            if (modulo.orden) { ordenSpan.textContent = `#${modulo.orden}`; }
            else { ordenSpan.remove(); }
        }
        reordenarModulos();
    }
</script>
@endpush

@include('core::rolesypermisos.modalcreatemodulo')
@include('core::rolesypermisos.modaleditarmodulo')
