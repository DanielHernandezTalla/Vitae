{{--
    Botón "Más filtros" con el menú de los filtros opcionales, y el script filtrosOpcionales() que lo maneja.
    Va dentro de un contenedor con x-data="filtrosOpcionales('<clave>')" que incluye el formulario; los campos opcionales
    llevan data-filtro-opcional, data-etiqueta y data-aplicado (ver <x-catalogo.filtro-opcional>).
    Lo usan x-catalogo.filtros (catálogos y capturas) y x-molecules.form-filter (reportes).
--}}

{{-- Menú con todos los filtros opcionales: cada clic muestra u oculta uno (✓ = visible). La lista no cambia de
     orden ni se cierra al elegir, para que un segundo clic no caiga en otro filtro; se cierra con clic afuera o Esc --}}
<div class="relative shrink-0" x-show="opciones.length" x-cloak @click.outside="menu = false" @keydown.escape.window="menu = false">
    <button type="button" class="inline-flex h-8 items-center gap-1.5 rounded-md border border-indigo-200 bg-white px-3 text-xs font-semibold text-indigo-700 hover:bg-indigo-50"
        @click="menu = !menu" :aria-expanded="menu">
        <i class="bi bi-sliders"></i> Más filtros
        <span class="rounded-full bg-indigo-100 px-1.5 text-[11px]" x-text="visibles.length + '/' + opciones.length"></span>
        <i class="bi text-[10px]" :class="menu ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
    </button>
    <div class="absolute right-0 z-30 mt-1 w-60 rounded-md border border-gray-200 bg-white shadow-lg" x-show="menu" x-cloak>
        <div class="max-h-72 overflow-y-auto py-1">
            <template x-for="o in opciones" :key="o.nombre">
                <button type="button" class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-sm hover:bg-indigo-50"
                    :class="visible(o.nombre) ? 'font-semibold text-indigo-700' : 'text-gray-700'" @click="alternar(o.nombre)">
                    <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded border"
                        :class="visible(o.nombre) ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white'">
                        <i class="bi bi-check text-xs" x-show="visible(o.nombre)"></i>
                    </span>
                    <span x-text="o.etiqueta"></span>
                </button>
            </template>
        </div>
        <div class="flex justify-between gap-2 border-t border-gray-100 px-3 py-1.5 text-xs font-semibold">
            <button type="button" class="text-indigo-700 hover:underline disabled:text-gray-300 disabled:no-underline" :disabled="!ocultos.length" @click="agregarTodos()">Mostrar todos</button>
            <button type="button" class="text-gray-500 hover:underline disabled:text-gray-300 disabled:no-underline" :disabled="!visibles.length" @click="ocultarTodos()">Ocultar todos</button>
        </div>
    </div>
</div>

@once
    <script>
        // Filtros opcionales: cuáles se ven, recordado por pantalla en el navegador
        window.filtrosOpcionales = function (clave) {
            const llave = 'gsk:filtros:' + clave;
            const nodos = raiz => [...raiz.querySelectorAll('[data-filtro-opcional]')];
            const campos = nodo => [...nodo.querySelectorAll('input, select, textarea')];

            return {
                opciones: [],
                visibles: [],
                menu: false,

                init() {
                    this.opciones = nodos(this.$root).map(n => ({ nombre: n.dataset.filtroOpcional, etiqueta: n.dataset.etiqueta }));
                    let guardados = [];
                    try {
                        guardados = JSON.parse(localStorage.getItem(llave) || '[]');
                    } catch (e) {
                        // Sin almacenamiento (modo privado): solo se ven los que tienen valor
                    }
                    // Se muestran los que el usuario dejó visibles y siempre los que vienen aplicados en la URL
                    const aplicados = nodos(this.$root).filter(n => n.dataset.aplicado === '1').map(n => n.dataset.filtroOpcional);
                    this.visibles = this.opciones.map(o => o.nombre).filter(n => guardados.includes(n) || aplicados.includes(n));
                    this.sincronizar();
                },

                visible(nombre) {
                    return this.visibles.includes(nombre);
                },

                get ocultos() {
                    return this.opciones.filter(o => !this.visible(o.nombre));
                },

                // Los campos ocultos se deshabilitan para que no viajen en la búsqueda (ni en la exportación)
                sincronizar() {
                    nodos(this.$root).forEach(n => campos(n).forEach(c => (c.disabled = !this.visible(n.dataset.filtroOpcional))));
                    try {
                        localStorage.setItem(llave, JSON.stringify(this.visibles));
                    } catch (e) {
                        // Sin almacenamiento: la selección dura solo esta visita
                    }
                },

                // Desde el menú: muestra u oculta (el menú sigue abierto para elegir varios)
                alternar(nombre) {
                    if (this.visible(nombre)) this.quitar(nombre);
                    else this.agregar(nombre);
                },

                agregar(nombre) {
                    if (this.visible(nombre)) return;
                    this.visibles = [...this.visibles, nombre];
                    this.sincronizar();
                },

                agregarTodos() {
                    this.visibles = this.opciones.map(o => o.nombre);
                    this.sincronizar();
                },

                // Si alguno estaba aplicado, se vuelve a buscar sin ellos
                ocultarTodos() {
                    const aplicado = nodos(this.$root).some(n => n.dataset.aplicado === '1');
                    this.visibles = [];
                    this.sincronizar();
                    if (aplicado) this.$root.querySelector('form')?.requestSubmit();
                },

                // Si el filtro estaba aplicado, se vuelve a buscar sin él
                quitar(nombre) {
                    const nodo = this.$root.querySelector(`[data-filtro-opcional="${nombre}"]`);
                    this.visibles = this.visibles.filter(n => n !== nombre);
                    this.sincronizar();
                    if (nodo?.dataset.aplicado === '1') this.$root.querySelector('form')?.requestSubmit();
                },
            };
        };
    </script>
@endonce
