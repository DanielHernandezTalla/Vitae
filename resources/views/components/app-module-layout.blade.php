{{--
    Layout de la administración (Core) y Mi perfil: el de Vitae (barra lateral, buscador, tema claro / oscuro, barra de
    pestañas del celular) sin encabezado propio; lo pone x-catalogo.pagina dentro del contenido.
    La clase v-admin del body adapta los tonos fijos de estas vistas (gray, indigo, emerald…) a los colores de Vitae y al
    modo oscuro: tailwind.config.js, "Administración (Core)".
    - title: título de la pestaña. seccion: 'admin' (marca Administración en la barra lateral) o 'ajustes' (Mi perfil).
--}}
@props(['title' => null, 'seccion' => 'admin'])

<x-vitae-layout :titulo="$title" :seccion="$seccion" libre>
    {{ $slot }}

    {{-- Volver arriba: en computadora se desliza la columna del contenido; en celular, la página --}}
    <button type="button" x-data="{ visto: false, caja: null }" x-cloak x-show="visto" x-transition.opacity
        x-init="caja = $el.closest('[data-columna]'); caja.addEventListener('scroll', () => visto = caja.scrollTop > 400, { passive: true })"
        @scroll.window.passive="visto = window.scrollY > 400"
        @click="[caja, window].forEach((c) => c.scrollTo({ top: 0, behavior: 'smooth' }))"
        class="v-redondo fixed bottom-[104px] right-4 z-30 text-azul lg:bottom-6 lg:right-6" title="Volver arriba">
        <x-lucide-arrow-up class="h-5 w-5" /><span class="sr-only">Volver arriba</span>
    </button>

    @stack('modals')

    {{-- Scripts de estas pantallas (habilitar edición, cancelar formularios…): antes de los @push('scripts') --}}
    <script src="{{ asset('app/index.js') }}"></script>
</x-vitae-layout>
