{{--
    Barra lateral del tablero (como Samsung Notes): Todas las notas, mis carpetas (árbol), compartidas conmigo y
    archivadas. En celular es un cajón que se abre con el botón de la barra superior.
--}}
<div x-show="barraMovil" x-cloak x-transition.opacity class="fixed inset-0 z-[45] bg-gray-900/30 md:hidden" @click="barraMovil = false"></div>

<aside class="fixed inset-y-0 left-0 z-[46] flex w-72 flex-col border-r border-stone-200 bg-white transition-transform duration-200 md:static md:z-auto md:w-64 md:translate-x-0"
    :class="barraMovil ? 'translate-x-0 shadow-2xl' : '-translate-x-full'" aria-label="Carpetas">
    <div class="flex h-14 shrink-0 items-center justify-between border-b border-stone-200 px-4 md:hidden">
        <span class="font-semibold text-gray-900">Carpetas</span>
        <button type="button" @click="barraMovil = false" class="rounded-lg p-1.5 text-gray-500 hover:bg-stone-100"><i class="bi bi-x-lg"></i></button>
    </div>

    <nav class="min-h-0 flex-1 space-y-0.5 overflow-y-auto p-3 scroll-fino">
        {{-- Todas las notas (soltar aquí = quitar de la carpeta) --}}
        <button type="button" @click="cambiarVista('activas')"
            @dragover.prevent="if (arrastrada) destinoDrop = 'todas'" @dragleave="if (destinoDrop === 'todas') destinoDrop = null" @drop.prevent="soltarEnCarpeta(null)"
            class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm transition-colors"
            :class="destinoDrop === 'todas' ? 'bg-lime-50 ring-2 ring-lime-400' : (vista === 'activas' && !carpetaActual ? 'bg-lime-100 font-medium text-lime-900' : 'text-gray-700 hover:bg-stone-100')">
            <i class="bi bi-journal-text"></i><span class="flex-1 text-left">Todas las notas</span>
            <span class="text-xs text-gray-400" x-text="carpetas.total || ''"></span>
        </button>

        {{-- Mis carpetas --}}
        <div class="flex items-center justify-between pb-1 pl-3 pr-1 pt-4">
            <h3 class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Carpetas</h3>
            <button type="button" @click="nuevaCarpeta()" title="Nueva carpeta" class="flex h-6 w-6 items-center justify-center rounded text-gray-500 hover:bg-stone-100 hover:text-gray-900">
                <i class="bi bi-plus-lg"></i>
            </button>
        </div>
        @include('notas::partials.carpeta-item', ['lista' => 'carpetas.mias'])
        <p x-show="carpetas.cargadas && !carpetas.mias.length" class="px-3 py-1 text-xs text-gray-500">
            Sin carpetas. <button type="button" @click="nuevaCarpeta()" class="font-medium text-lime-800 hover:underline">Crea la primera</button>.
        </p>

        {{-- Compartidas conmigo --}}
        <template x-if="carpetas.compartidas.length">
            <div>
                <h3 class="pb-1 pl-3 pt-4 text-[11px] font-semibold uppercase tracking-wider text-gray-500">Compartidas conmigo</h3>
                @include('notas::partials.carpeta-item', ['lista' => 'carpetas.compartidas'])
            </div>
        </template>

        <div class="!mt-4 border-t border-stone-100 pt-3">
            <button type="button" @click="cambiarVista('archivadas')" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm"
                :class="vista === 'archivadas' ? 'bg-lime-100 font-medium text-lime-900' : 'text-gray-700 hover:bg-stone-100'">
                <i class="bi bi-archive"></i>Archivadas
            </button>
        </div>
    </nav>
</aside>
