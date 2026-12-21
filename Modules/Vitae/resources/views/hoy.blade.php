{{--
    Hoy: la fecha (hora local del usuario) como antetítulo, la campana de avisos y un bloque por cada módulo permitido.
    Una sola vista para celular y computadora: partials/hoy-bloques (en computadora, dos columnas).
    Datos: Modules\Vitae\Services\Hoy ($hoy); interactividad: resources/js/vitae/hoy.js (hoyApp).
--}}
@php
    // Solo las rutas de los módulos permitidos (sin permiso, ni siquiera se ven en la página)
    $rutas = [
        'hoy' => route('home.home'),
        'diario' => $hoy['animo'] !== null ? url('/diario/' . $hoy['fecha']) : null,
        'paso' => $hoy['rutina'] !== null ? url('/rutina/pasos/__ID__/toggle') : null,
        'tarea' => $hoy['tareas'] !== null ? url('/tareas/__ID__/toggle') : null,
        'tareas' => $hoy['tareas'] !== null ? url('/tareas') : null,
    ];
    $hayBloques = collect(['animo', 'rutina', 'agenda', 'tareas', 'finanzas'])->contains(fn ($b) => $hoy[$b] !== null);
@endphp

<x-vitae-layout titulo="Hoy" seccion="hoy" :antetitulo="$hoy['fechaTexto']"
    :botones="[['name' => $avisosSinLeer ? 'Avisos, ' . $avisosSinLeer . ' sin leer' : 'Avisos', 'icon' => 'bell', 'href' => route('avisos.index'), 'badge' => $avisosSinLeer]]">

    @if (! $hayBloques)
        <section class="v-tarjeta">
            <x-estado-vacio texto="Todavía no tienes módulos asignados. Pide al administrador que te dé acceso." />
        </section>
    @else
        <div x-data="hoyApp({ datos: @js($hoy), rutas: @js($rutas) })">
            @include('vitae::partials.hoy-bloques')
        </div>
    @endif
</x-vitae-layout>
