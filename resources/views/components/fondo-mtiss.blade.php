{{--
    Fondo oscuro de Vitae (encabezados de pantalla, inicio del Core): marino con el patrón Constelación
    (destellos y puntos tenues, public/images/brand/vitae-constelacion.svg, de npm run marca).
    Va dentro de un contenedor "relative"; ocupa todo su espacio. El nombre se quedó de la base (MTISS).
    fijo: true en pantallas completas para que no se mueva al hacer scroll.
    anillo: true agrega el anillo dorado tenue arriba a la derecha (franjas altas).
--}}
@props([
    'fijo' => false,
    'anillo' => false,
])

<div @class(['pointer-events-none inset-0 overflow-hidden bg-grafito-800', 'fixed' => $fijo, 'absolute' => !$fijo]) aria-hidden="true">
    <div class="absolute inset-0"
        style="background-image: url('{{ asset('images/brand/vitae-constelacion.svg') }}'); background-size: 140px 140px"></div>
    @if ($anillo)
        <span class="absolute -right-24 -top-24 h-80 w-80 rounded-full border-[48px]" style="border-color: rgb(229 169 59 / .14)"></span>
    @endif
</div>
