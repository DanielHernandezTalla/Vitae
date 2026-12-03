{{-- Pantalla provisional de una sección que todavía no se construye (Route::view con titulo, seccion, fase y descripcion).
     El título va en el encabezado oscuro del layout. --}}
<x-vitae-layout :titulo="$titulo" :seccion="$seccion">
    <section class="v-tarjeta">
        <span class="v-etiqueta">Próximamente · {{ $fase }}</span>
        <x-estado-vacio ilustracion titulo="Aún no está lista" :texto="$descripcion" />
    </section>
</x-vitae-layout>
