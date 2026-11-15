@php
    use App\Helpers\PermissionHelper;
    $userPermissions = PermissionHelper::getUserPermissions();
@endphp

<div
    id="contenedor-pantallas"
    :class="vista === 'cuadricula'
        ? 'explorer-grid grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3'
        : 'explorer-list flex flex-col gap-1.5'"
>
    @forelse ($pantallas as $pantallasitem)
        <form
            action="{{ route('datos.rolesypermisos.index') }}"
            class="pantalla-item-form shrink-0 p-0"
        >
            <input type="hidden" name="rol" value="{{ $rol }}">
            <input type="hidden" name="modulo_id" value="{{ $modulo_id }}">
            <input type="hidden" name="categoria" value="{{ $categoria_id }}">
            <input type="hidden" name="pantalla" value="{{ $pantallasitem->id }}">
            <button
                class="explorer-item {{ $pantalla == $pantallasitem->id ? 'bg-indigo-50' : 'hover:bg-gray-50' }} group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition-all duration-150"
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
                @php
                    $coloresPantallaStep = [
                        'slate' => ['#f1f5f9', '#475569'], 'gray' => ['#f3f4f6', '#4b5563'], 'zinc' => ['#f4f4f5', '#52525b'], 'neutral' => ['#f5f5f5', '#525252'],
                        'stone' => ['#f5f5f4', '#57534e'], 'red' => ['#fee2e2', '#dc2626'], 'orange' => ['#ffedd5', '#ea580c'], 'amber' => ['#fef3c7', '#d97706'],
                        'yellow' => ['#fef9c3', '#ca8a04'], 'lime' => ['#ecfccb', '#65a30d'], 'green' => ['#dcfce7', '#16a34a'], 'emerald' => ['#d1fae5', '#059669'],
                        'teal' => ['#ccfbf1', '#0d9488'], 'cyan' => ['#cffafe', '#0891b2'], 'sky' => ['#e0f2fe', '#0284c7'], 'blue' => ['#dbeafe', '#2563eb'],
                        'indigo' => ['#e0e7ff', '#4f46e5'], 'violet' => ['#ede9fe', '#7c3aed'], 'purple' => ['#f3e8ff', '#9333ea'], 'fuchsia' => ['#fae8ff', '#c026d3'],
                        'pink' => ['#fce7f3', '#db2777'], 'rose' => ['#ffe4e6', '#e11d48'], 'brown' => ['#f5ebe0', '#8d5524'],
                    ];
                    [$bgStep, $textStep] = $coloresPantallaStep[explode('-', $pantallasitem->color ?? 'indigo')[0]] ?? $coloresPantallaStep['indigo'];
                @endphp
                <span class="explorer-icon flex h-9 w-9 shrink-0 items-center justify-center rounded-xl" style="background-color: {{ $bgStep }}; color: {{ $textStep }};">
                    <i class="{{ $pantallasitem->icon ?? 'bi bi-window-stack' }} text-sm"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="explorer-name m-0 truncate text-sm font-semibold text-gray-800" title="{{ $pantallasitem->name }}">
                        {{ $pantallasitem->name }}
                    </p>
                    <p class="explorer-route m-0 truncate text-xs text-gray-400" title="{{ $pantallasitem->route_name }}">
                        <i class="bi bi-link-45deg"></i>
                        {{ $pantallasitem->route_name }}
                    </p>
                </div>
                @if (isset($pantallasitem->orden))
                    <span class="explorer-orden shrink-0 text-xs text-gray-400" title="Orden">#{{ $pantallasitem->orden }}</span>
                @endif
                <i class="explorer-chevron bi bi-chevron-right shrink-0 text-gray-300 opacity-0 transition-opacity group-hover:opacity-100"></i>
            </button>
        </form>
    @empty
        <div
            class="col-span-full flex min-h-56 w-full flex-col items-center justify-center text-center text-gray-400"
            id="empty-state-pantallas"
        >
            <i class="bi bi-ban text-4xl"></i>
            <span class="mt-2 text-lg font-semibold">Sin pantallas</span>
            <p class="mt-2 text-center text-sm">Selecciona una categoría para ver sus pantallas.</p>
        </div>
    @endforelse
</div>

@include('core::rolesypermisos._context-menu', [
    'id' => 'context-menu-pantalla',
    'editarFunction' => 'editarPantallaFromContext()',
    'eliminarFunction' => 'eliminarPantallaFromContext()',
    'verTodosRoute' => route('datos.typepermissions.index'),
    'itemName' => 'pantalla',
])
@include('core::rolesypermisos._modal-confirmar-eliminar', [
    'id' => 'modalConfirmarEliminarPantalla',
    'itemName' => 'Pantalla',
    'nombreId' => 'nombrePantallaEliminar',
    'confirmarFunction' => 'confirmarEliminacionPantalla(event)',
    'cerrarFunction' => 'cerrarModalEliminarPantalla()',
])

@push('scripts')
<script data-rp-paso>
    let pantallaSeleccionada = null;

    const coloresPantalla = {
        slate: ['#f1f5f9', '#475569'], gray: ['#f3f4f6', '#4b5563'], zinc: ['#f4f4f5', '#52525b'], neutral: ['#f5f5f5', '#525252'],
        stone: ['#f5f5f4', '#57534e'], red: ['#fee2e2', '#dc2626'], orange: ['#ffedd5', '#ea580c'], amber: ['#fef3c7', '#d97706'],
        yellow: ['#fef9c3', '#ca8a04'], lime: ['#ecfccb', '#65a30d'], green: ['#dcfce7', '#16a34a'], emerald: ['#d1fae5', '#059669'],
        teal: ['#ccfbf1', '#0d9488'], cyan: ['#cffafe', '#0891b2'], sky: ['#e0f2fe', '#0284c7'], blue: ['#dbeafe', '#2563eb'],
        indigo: ['#e0e7ff', '#4f46e5'], violet: ['#ede9fe', '#7c3aed'], purple: ['#f3e8ff', '#9333ea'], fuchsia: ['#fae8ff', '#c026d3'],
        pink: ['#fce7f3', '#db2777'], rose: ['#ffe4e6', '#e11d48'], brown: ['#f5ebe0', '#8d5524'],
    };

    function pantallaColorBase(color) {
        return (color || 'indigo').split('-')[0];
    }

    function showContextMenuPantalla(e, button) {
        e.preventDefault();
        e.stopPropagation();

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

    function hideContextMenuPantalla() {
        const menu = document.getElementById('context-menu-pantalla');
        if (menu) menu.style.display = 'none';
        pantallaSeleccionada = null;
    }

    function editarPantallaFromContext() {
        if (!pantallaSeleccionada) return;

        const pantallaData = { ...pantallaSeleccionada };
        hideContextMenuPantalla();

        const form = document.querySelector('#modalEditarPantalla form');
        if (form) {
            form.action = `/core/typepermissions/${pantallaData.id}`;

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

            const categoriaSelect = form.querySelector('select[name="categoria_id"], input[name="categoria_id"]');
            if (categoriaSelect) {
                categoriaSelect.value = pantallaData.categoria_id || '';
            }
        }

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

        const pantallaData = { ...pantallaSeleccionada };
        hideContextMenuPantalla();

        document.getElementById('nombrePantallaEliminar').textContent = pantallaData.name;

        const modal = document.getElementById('modalConfirmarEliminarPantalla');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');

        const backdrop = document.createElement('div');
        backdrop.className = 'bg-gray-900/75 fixed inset-0 z-[99998]';
        backdrop.id = 'backdrop-eliminar-pantalla';
        backdrop.addEventListener('click', cerrarModalEliminarPantalla);
        document.body.appendChild(backdrop);
        document.body.classList.add('overflow-hidden');

        window.pantallaAEliminar = pantallaData;
    }

    function confirmarEliminacionPantalla(e) {
        e.preventDefault();
        e.stopPropagation();

        if (!window.pantallaAEliminar) return;

        const pantallaData = window.pantallaAEliminar;
        cerrarModalEliminarPantalla();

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
                console.log(data);

                if (data.success) {
                    const pantallaBoton = document.querySelector(`[data-pantalla-id="${pantallaData.id}"]`);
                    if (pantallaBoton) {
                        const formContenedor = pantallaBoton.closest('form');
                        if (formContenedor) formContenedor.remove();
                    }

                    showAlert('success', data.message || 'Pantalla eliminada correctamente.');

                    const contenedorPantallas = document.querySelector('#contenedor-pantallas');
                    if (contenedorPantallas) {
                        const pantallasRestantes = contenedorPantallas.querySelectorAll('form');
                        if (pantallasRestantes.length === 0) {
                            contenedorPantallas.innerHTML = `
                                <div class="col-span-full flex min-h-56 w-full flex-col items-center justify-center text-center text-gray-400" id="empty-state-pantallas">
                                    <i class="bi bi-ban text-4xl"></i>
                                    <span class="mt-2 text-lg font-semibold">Sin pantallas</span>
                                    <p class="mt-2 text-center text-sm">Selecciona una categoría para ver sus pantallas.</p>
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
    }

    function cerrarModalEliminarPantalla() {
        const modal = document.getElementById('modalConfirmarEliminarPantalla');
        if (modal) {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
        }

        const backdrop = document.getElementById('backdrop-eliminar-pantalla');
        if (backdrop) backdrop.remove();
        document.body.classList.remove('overflow-hidden');

        window.pantallaAEliminar = null;
    }

    document.addEventListener('click', hideContextMenuPantalla);
    document.addEventListener('scroll', hideContextMenuPantalla, true);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideContextMenuPantalla();
            cerrarModalEliminarPantalla();
        }
    });

    function reordenarPantallas() { reordenarElementos('contenedor-pantallas', 'pantalla-item-form', 'pantalla'); }
    function agregarPantallaEnUI(data) {
        if (!data.success || !data.pantalla) return;
        const pantalla = data.pantalla;
        const contenedor = document.getElementById('contenedor-pantallas');
        if (!contenedor) return;
        const emptyState = document.getElementById('empty-state-pantallas');
        if (emptyState) emptyState.remove();
        const nuevoForm = document.createElement('form');
        nuevoForm.action = '{{ route('datos.rolesypermisos.index') }}';
        nuevoForm.className = 'pantalla-item-form shrink-0 p-0';
        nuevoForm.innerHTML = `
            <input type="hidden" name="rol" value="{{ $rol }}">
            <input type="hidden" name="modulo_id" value="{{ $modulo_id }}">
            <input type="hidden" name="categoria" value="{{ $categoria_id }}">
            <input type="hidden" name="pantalla" value="${pantalla.id}">
            <button
                class="explorer-item hover:bg-gray-50 group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition-all duration-150"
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
                <span class="explorer-icon flex h-9 w-9 shrink-0 items-center justify-center rounded-xl" style="background-color: ${(coloresPantalla[pantallaColorBase(pantalla.color)] || coloresPantalla.indigo)[0]}; color: ${(coloresPantalla[pantallaColorBase(pantalla.color)] || coloresPantalla.indigo)[1]};">
                    <i class="${pantalla.icon || 'bi bi-window-stack'} text-sm"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="explorer-name m-0 truncate text-sm font-semibold text-gray-800" title="${pantalla.name}">${pantalla.name}</p>
                    <p class="explorer-route m-0 truncate text-xs text-gray-400" title="${pantalla.route_name || ''}"><i class="bi bi-link-45deg"></i> ${pantalla.route_name || ''}</p>
                </div>
                ${pantalla.orden ? `<span class="explorer-orden shrink-0 text-xs text-gray-400" title="Orden">#${pantalla.orden}</span>` : ''}
                <i class="explorer-chevron bi bi-chevron-right shrink-0 text-gray-300 opacity-0 transition-opacity group-hover:opacity-100"></i>
            </button>
        `;
        contenedor.appendChild(nuevoForm);
        reordenarPantallas();
    }
    function actualizarPantallaEnUI(data) {
        if (!data.success || !data.pantalla) return;
        const pantalla = data.pantalla;
        const boton = document.querySelector(`[data-pantalla-id="${pantalla.id}"]`);
        if (!boton) return;
        boton.dataset.pantallaName = pantalla.name;
        boton.dataset.pantallaIcon = pantalla.icon || '';
        boton.dataset.pantallaColor = pantalla.color || 'blue';
        boton.dataset.pantallaRoute = pantalla.route_name || '';
        boton.dataset.pantallaOrden = pantalla.orden || '';
        boton.dataset.pantallaDescription = pantalla.description || '';
        boton.dataset.pantallaTarget = pantalla.target || '_self';
        boton.dataset.pantallaCategoriaId = pantalla.category_type_permissions_id || '';
        const icono = boton.querySelector('i');
        if (icono) icono.className = `${pantalla.icon || 'bi bi-window-stack'} text-sm`;
        const spanIcono = boton.querySelector('span[class*="explorer-icon"]');
        if (spanIcono) {
            const c = coloresPantalla[pantallaColorBase(pantalla.color)] || coloresPantalla.indigo;
            spanIcono.className = 'explorer-icon flex h-9 w-9 shrink-0 items-center justify-center rounded-xl';
            spanIcono.style.backgroundColor = c[0];
            spanIcono.style.color = c[1];
        }
        const nombre = boton.querySelector('p[title]');
        if (nombre) { nombre.textContent = pantalla.name; nombre.title = pantalla.name; }
        const ruta = boton.querySelectorAll('p[title]')[1];
        if (ruta) { ruta.textContent = pantalla.route_name || ''; ruta.title = pantalla.route_name || ''; }
        const ordenSpan = boton.querySelector('span[title="Orden"]');
        if (ordenSpan) { if (pantalla.orden) { ordenSpan.textContent = `#${pantalla.orden}`; } else { ordenSpan.remove(); } }
        reordenarPantallas();
    }
</script>
@endpush

@include('core::rolesypermisos.modalcreatepantalla')
@include('core::rolesypermisos.modaleditarpantalla')
