@php
    use App\Helpers\PermissionHelper;
    $userPermissions = PermissionHelper::getUserPermissions();
@endphp

<div class="flex min-h-0 flex-1 flex-col overflow-hidden">
    @if (!$rol)
        <div class="flex flex-col items-center justify-center flex-1 py-12 text-center">
            <span
                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600"
            >
                <i class="bi bi-shield-check text-2xl"></i>
            </span>
            <h3 class="mt-4 text-lg font-semibold text-gray-800">Selecciona un rol para ver sus permisos</h3>
            <p class="mt-1 max-w-sm text-sm text-gray-500">
                Elige un rol para consultar y administrar los permisos asignados a esta pantalla.
            </p>
            <form
                action="{{ route('datos.rolesypermisos.index') }}"
                method="GET"
                class="relative mt-6"
            >
                <span
                    class="pointer-events-none absolute left-3 top-1/2 inline-flex -translate-y-1/2 items-center text-gray-400"
                >
                    <i class="bi bi-person-gear"></i>
                </span>
                <select
                    name="rol"
                    onchange="this.form.requestSubmit()"
                    class="w-72 cursor-pointer appearance-none rounded-xl border border-gray-200 bg-white py-2.5 pl-10 pr-10 text-sm text-gray-700 shadow-sm focus:border-emerald-400 focus:outline-none focus:ring-4 focus:ring-emerald-100"
                >
                    <option value="">Elige un rol...</option>
                    @foreach ($roles as $rolitem)
                        <option value="{{ $rolitem->id }}">{{ $rolitem->name }}</option>
                    @endforeach
                </select>
                <span
                    class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-gray-400"
                >
                    <i class="bi bi-chevron-down"></i>
                </span>
                <input type="hidden" name="modulo_id" value="{{ $modulo_id }}">
                <input type="hidden" name="categoria" value="{{ $categoria_id }}">
                <input type="hidden" name="pantalla" value="{{ $pantalla }}">
            </form>
        </div>
    @else
    <div class="grid flex-1 gap-4 md:grid-cols-2">
        {{-- Asignados al rol: se marcan varios (clic, Shift+clic para un rango o "Seleccionar todos") y se guardan juntos --}}
        <form
            class="permisos-lote-form flex min-h-0 flex-col"
            action="{{ route('datos.rolesypermisos.store') }}"
            method="POST"
            x-data="listaPermisos()"
        >
            @csrf
            <input type="hidden" name="rol" value="{{ $rol }}">
            <input type="hidden" name="modulo_id" value="{{ $modulo_id }}">
            <input type="hidden" name="categoria" value="{{ $categoria_id }}">
            <input type="hidden" name="pantalla" value="{{ $pantalla }}">

            <h3 class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-emerald-700">
                <i class="bi bi-check-circle-fill text-emerald-600"></i>
                Asignados al rol
                <span id="contador-asignados" class="ml-auto rounded-full px-2 py-0.5 bg-emerald-100 text-emerald-700">{{ $permisosAsignados->count() }}</span>
            </h3>

            @if ($permisosAsignados->isNotEmpty())
                <div class="mb-2 flex items-center gap-2 rounded-lg border border-gray-100 bg-gray-50 px-2.5 py-1.5">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-gray-600">
                        <input
                            type="checkbox"
                            class="h-4 w-4 rounded border-emerald-300 text-rose-600 focus:ring-rose-500/30"
                            :checked="total > 0 && sel === total"
                            x-effect="$el.indeterminate = sel > 0 && sel < total"
                            @change="todos($event.target.checked)"
                        >
                        Seleccionar todos
                    </label>
                    <button
                        type="submit"
                        :disabled="!sel"
                        class="ml-auto inline-flex h-8 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-white shadow-sm transition bg-rose-600 hover:bg-rose-700 disabled:cursor-not-allowed disabled:bg-gray-300 disabled:shadow-none"
                    >
                        <i class="bi bi-dash-circle"></i>
                        Quitar del rol
                        <span x-show="sel" x-text="'(' + sel + ')'"></span>
                    </button>
                </div>
            @endif

            <div class="space-y-1.5" id="contenedor-asignados">
                @forelse ($permisosAsignados as $permiso)
                    <label
                        class="permiso-item flex w-full cursor-pointer select-none items-center gap-2.5 rounded-lg border px-3 py-2 transition border-emerald-200 bg-emerald-50/70 hover:border-emerald-300 has-[:checked]:border-rose-400 has-[:checked]:bg-rose-50 has-[:checked]:ring-1 has-[:checked]:ring-rose-300"
                        data-evento-id="{{ $permiso->id }}"
                        data-evento-name="{{ $permiso->name }}"
                        data-evento-route="{{ $permiso->route_name }}"
                        data-evento-orden="{{ $permiso->orden }}"
                        data-evento-type-permissions-id="{{ $permiso->type_permissions_id }}"
                        oncontextmenu="showContextMenuEvento(event, this)"
                    >
                        <input
                            type="checkbox"
                            data-permiso
                            name="permisos[asignados][]"
                            value="{{ $permiso->id }}"
                            @click="marcar($event)"
                            class="h-4 w-4 shrink-0 rounded border-emerald-300 text-rose-600 focus:ring-rose-500/30"
                        >
                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-gray-800" title="{{ $permiso->name }}">{{ $permiso->name }}</span>
                    </label>
                @empty
                    <div class="flex flex-col items-center py-8 text-center text-gray-400" id="empty-asignados">
                            <i class="bi bi-shield-x text-3xl"></i>
                            <p class="mt-2 text-sm font-medium">Este rol no tiene permisos en esta pantalla</p>
                    </div>
                @endforelse
            </div>
        </form>

        {{-- Disponibles: se marcan varios (clic, Shift+clic para un rango o "Seleccionar todos") y se guardan juntos --}}
        <form
            class="permisos-lote-form flex min-h-0 flex-col"
            action="{{ route('datos.rolesypermisos.store') }}"
            method="POST"
            x-data="listaPermisos()"
        >
            @csrf
            <input type="hidden" name="rol" value="{{ $rol }}">
            <input type="hidden" name="modulo_id" value="{{ $modulo_id }}">
            <input type="hidden" name="categoria" value="{{ $categoria_id }}">
            <input type="hidden" name="pantalla" value="{{ $pantalla }}">

            <h3 class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-gray-600">
                <i class="bi bi-plus-circle text-gray-500"></i>
                Disponibles
                <span id="contador-disponibles" class="ml-auto rounded-full px-2 py-0.5 bg-gray-100 text-gray-600">{{ $permisosNoAsignados->count() }}</span>
            </h3>

            @if ($permisosNoAsignados->isNotEmpty())
                <div class="mb-2 flex items-center gap-2 rounded-lg border border-gray-100 bg-gray-50 px-2.5 py-1.5">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-gray-600">
                        <input
                            type="checkbox"
                            class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500/30"
                            :checked="total > 0 && sel === total"
                            x-effect="$el.indeterminate = sel > 0 && sel < total"
                            @change="todos($event.target.checked)"
                        >
                        Seleccionar todos
                    </label>
                    <button
                        type="submit"
                        :disabled="!sel"
                        class="ml-auto inline-flex h-8 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-white shadow-sm transition bg-emerald-600 hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-gray-300 disabled:shadow-none"
                    >
                        <i class="bi bi-plus-circle"></i>
                        Asignar al rol
                        <span x-show="sel" x-text="'(' + sel + ')'"></span>
                    </button>
                </div>
            @endif

            <div class="space-y-1.5" id="contenedor-disponibles">
                @forelse ($permisosNoAsignados as $permiso)
                    <label
                        class="permiso-item flex w-full cursor-pointer select-none items-center gap-2.5 rounded-lg border px-3 py-2 transition border-gray-200 bg-white hover:border-emerald-300 hover:bg-emerald-50/40 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 has-[:checked]:ring-1 has-[:checked]:ring-emerald-400"
                        data-evento-id="{{ $permiso->id }}"
                        data-evento-name="{{ $permiso->name }}"
                        data-evento-route="{{ $permiso->route_name }}"
                        data-evento-orden="{{ $permiso->orden }}"
                        data-evento-type-permissions-id="{{ $permiso->type_permissions_id }}"
                        oncontextmenu="showContextMenuEvento(event, this)"
                    >
                        <input
                            type="checkbox"
                            data-permiso
                            name="permisos[sinasignar][]"
                            value="{{ $permiso->id }}"
                            @click="marcar($event)"
                            class="h-4 w-4 shrink-0 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500/30"
                        >
                        <span class="min-w-0 flex-1 truncate text-sm text-gray-700" title="{{ $permiso->name }}">{{ $permiso->name }}</span>
                    </label>
                @empty
                    <div class="flex flex-col items-center py-8 text-center text-gray-400" id="empty-disponibles">
                            <i class="bi bi-shield-check text-3xl"></i>
                            <p class="mt-2 text-sm font-medium">Todos los permisos ya están asignados</p>
                    </div>
                @endforelse
            </div>
        </form>
    </div>
    @endif
</div>

@include('core::rolesypermisos.modalcreateevento')
@include('core::rolesypermisos.modaleditarevento')

@include('core::rolesypermisos._context-menu', [
    'id' => 'context-menu-evento',
    'editarFunction' => 'editarEventoFromContext()',
    'eliminarFunction' => 'eliminarEventoFromContext()',
    'verTodosRoute' => route('datos.permissions.index'),
    'itemName' => 'permiso',
])
@include('core::rolesypermisos._modal-confirmar-eliminar', [
    'id' => 'modalConfirmarEliminarEvento',
    'itemName' => 'Permiso',
    'nombreId' => 'nombreEventoEliminar',
    'confirmarFunction' => 'confirmarEliminacionEvento(event)',
    'cerrarFunction' => 'cerrarModalEliminarEvento()',
])

@push('scripts')
<script data-rp-paso>
    let eventoSeleccionado = null;

    function showContextMenuEvento(e, button) {
        e.preventDefault();
        e.stopPropagation();

        eventoSeleccionado = {
            id: button.dataset.eventoId,
            name: button.dataset.eventoName,
            route: button.dataset.eventoRoute,
            orden: button.dataset.eventoOrden,
            type_permissions_id: button.dataset.eventoTypePermissionsId,
        };

        const menu = document.getElementById('context-menu-evento');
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

    function hideContextMenuEvento() {
        const menu = document.getElementById('context-menu-evento');
        if (menu) menu.style.display = 'none';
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
                if (input) input.value = fields[key] ?? '';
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
        if (!modal) return;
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
                    window.rpRecargar ? window.rpRecargar() : document.querySelector(`[data-evento-id="${eventoData.id}"]`)?.remove();
                    showAlert('success', data.message || 'Permiso eliminado correctamente.');
                } else {
                    showAlert('error', data.message || 'Error al eliminar el permiso.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('error', 'Ocurrió un error al procesar la solicitud.');
            });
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

    document.addEventListener('click', hideContextMenuEvento);
    document.addEventListener('scroll', hideContextMenuEvento, true);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideContextMenuEvento();
            cerrarModalEliminarEvento();
        }
    });

    function actualizarEventoEnUI(data) {
        if (!data.success || !data.evento) return;
        const evento = data.evento;
        const boton = document.querySelector(`[data-evento-id="${evento.id}"]`);
        if (!boton) return;

        boton.dataset.eventoName = evento.name;
        boton.dataset.eventoRoute = evento.route_name || '';
        boton.dataset.eventoOrden = evento.orden || '';
        boton.dataset.eventoTypePermissionsId = evento.type_permissions_id || '';

        const nombre = boton.querySelector('span.truncate');
        if (nombre) {
            nombre.textContent = evento.name;
            nombre.title = evento.name;
        }
    }

    // Permiso nuevo: aparece en "Disponibles" del rol actual al volver a pintar el nivel
    function agregarEventoEnUI(data) {
        if (!data.success || !data.evento) return;
        if (window.rpRecargar) window.rpRecargar();
        else window.location.reload();
    }
</script>
@endpush
