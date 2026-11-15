{{--
    Modal global de eliminación (uno por página). Lo abren los botones .delete-trigger de x-tablas.delete-row.
    Fondo bg-gray-900/75, igual que x-modal-ajax. No usa Flowbite (los botones ya no llevan
    data-modal-toggle): si no, Flowbite le ponía su propio fondo, más claro.
--}}
<div
    id="modalEliminarGlobal"
    tabindex="-1"
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    aria-labelledby="tituloEliminarGlobal"
    class="fixed inset-0 z-50 hidden items-start justify-center overflow-y-auto bg-gray-900/75 p-4 sm:items-center"
>
    <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-gradient-to-b from-red-50 via-white to-white shadow-2xl ring-1 ring-red-100">
        {{-- Barra superior (rojo → Kowi) y círculos decorativos, como las tarjetas del login y las KPI --}}
        <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-red-500 via-rose-500 to-kowi-500" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-red-100/50" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -left-10 top-16 h-24 w-24 rounded-full bg-rose-100/40" aria-hidden="true"></span>

        <!-- Contenido centrado -->
        <div class="relative p-6 text-center">
            <form id="formEliminarGlobal" method="POST" class="m-0">
                @csrf
                @method('DELETE')
                <div id="hiddenValuesContainer"></div>

                <!-- Icono -->
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-red-100 to-rose-50 shadow-sm ring-4 ring-red-50">
                    <i class="bi bi-exclamation-triangle text-2xl text-red-600"></i>
                </div>

                <!-- Título -->
                <h3 id="tituloEliminarGlobal" class="mb-2 text-lg font-bold text-gray-800">
                    Eliminar Registro
                </h3>

                <p class="mb-6 text-sm font-light text-gray-500">
                    ¿Estás seguro de que deseas eliminar este registro? Esta acción no se puede deshacer.
                </p>

                {{-- Qué se eliminará (opcional: atributo label de x-tablas.delete-row) --}}
                <p id="etiquetaEliminarGlobal"
                    class="-mt-3 mb-6 hidden break-words rounded-lg border border-red-100 bg-white/80 px-3 py-2 text-sm font-semibold text-red-700 shadow-sm"></p>

                <!-- Botones -->
                <div class="flex justify-center gap-2">
                    <button
                        type="button"
                        class="flex-1 rounded-lg border border-gray-200 bg-white px-6 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-300"
                        data-cerrar-eliminar
                    >
                        <i class="bi bi-x-circle me-1"></i> Cancelar
                    </button>
                    <button
                        type="submit"
                        id="btnEliminarGlobal"
                        class="flex-1 rounded-lg bg-gradient-to-r from-red-600 to-rose-600 px-6 py-2.5 text-sm font-medium text-white shadow-md shadow-red-200 transition-all hover:from-red-700 hover:to-rose-700 hover:shadow-lg disabled:cursor-wait disabled:opacity-70"
                    >
                        <i class="bi bi-trash me-1"></i> <span>Eliminar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modalEliminar = document.getElementById('modalEliminarGlobal');
        const formEliminar = document.getElementById('formEliminarGlobal');
        const hiddenValuesContainer = document.getElementById('hiddenValuesContainer');
        const etiqueta = document.getElementById('etiquetaEliminarGlobal');
        const btnEliminar = document.getElementById('btnEliminarGlobal');
        let disparador = null;

        function abrirModal() {
            modalEliminar.classList.remove('hidden');
            modalEliminar.classList.add('flex');
            modalEliminar.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            // Foco en Cancelar: Enter no elimina por accidente
            modalEliminar.querySelector('[data-cerrar-eliminar]')?.focus();
        }

        function cerrarModal() {
            if (btnEliminar.disabled) return; // ya se está enviando
            modalEliminar.classList.add('hidden');
            modalEliminar.classList.remove('flex');
            modalEliminar.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            // Limpiar el formulario
            formEliminar.action = '';
            hiddenValuesContainer.innerHTML = '';
            etiqueta.textContent = '';
            etiqueta.classList.add('hidden');
            disparador?.focus();
        }

        // Delegación: también funciona con filas que se agregan después de cargar la página
        document.addEventListener('click', function(e) {
            const button = e.target.closest('.delete-trigger');
            if (!button) return;
            e.preventDefault();

            disparador = button;
            let values = [];
            try {
                values = button.dataset.values ? JSON.parse(button.dataset.values) : [];
            } catch (error) {
                console.error('Error parsing values:', error);
            }

            // Configurar el formulario
            formEliminar.action = button.dataset.url;
            hiddenValuesContainer.innerHTML = '';
            values.forEach(value => {
                const key = Object.keys(value)[0];
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = value[key];
                hiddenValuesContainer.appendChild(input);
            });

            // Qué se va a eliminar (opcional, atributo label del componente)
            if (button.dataset.label) {
                etiqueta.textContent = button.dataset.label;
                etiqueta.classList.remove('hidden');
            }

            abrirModal();
        });

        // Evitar doble envío y mostrar que se está procesando
        formEliminar.addEventListener('submit', function() {
            btnEliminar.disabled = true;
            btnEliminar.querySelector('i').className = 'bi bi-arrow-repeat animate-spin me-1';
            btnEliminar.querySelector('span').textContent = 'Eliminando…';
        });

        // Cerrar al hacer clic en el fondo
        modalEliminar.addEventListener('click', function(e) {
            if (e.target === modalEliminar) cerrarModal();
        });

        // Cerrar con botones
        modalEliminar.querySelectorAll('[data-cerrar-eliminar]').forEach(btn => {
            btn.addEventListener('click', cerrarModal);
        });

        // Cerrar con Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !modalEliminar.classList.contains('hidden')) cerrarModal();
        });
    });
</script>
