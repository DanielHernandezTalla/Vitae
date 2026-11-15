{{--
    Fondo de la identidad MTISS (reemplaza la foto de Kowi de GSK): grafito con cuadrícula fina y un anillo del
    acento rojo arriba a la derecha. Va dentro de un contenedor "relative"; ocupa todo su espacio.
    fijo: true en pantallas completas (login, errores) para que no se mueva al hacer scroll.
    anillo: false para quitar el anillo (franjas muy bajas).
--}}
@props([
    'fijo' => false,
    'anillo' => true,
])

<div @class(['pointer-events-none inset-0 overflow-hidden bg-grafito-900', 'fixed' => $fijo, 'absolute' => !$fijo]) aria-hidden="true">
    <div class="mtiss-cuadricula absolute inset-0"></div>
    @if ($anillo)
        <span class="absolute -right-24 -top-24 h-80 w-80 rounded-full border-[48px] border-mtiss-600/20"></span>
        <span class="absolute -bottom-40 right-1/3 h-72 w-72 rounded-full border-[36px] border-white/[0.03]"></span>
    @endif
</div>
