{{--
    Casilla para marcar (Alpine). Celular: círculo de 24 px, azul al marcarla (Diseño móvil). Computadora: el círculo
    dorado de siempre. hecho = expresión de Alpine; alerta = expresión que pinta el borde en rojo (atrasado).
    <x-casilla hecho="t.completed" alerta="t.grupo === 'atrasadas'" />
--}}
@props(['hecho', 'alerta' => 'false'])

<span {{ $attributes->merge(['class' => 'v-casilla lg:h-7 lg:w-7 lg:border-2 lg:border-muted lg:text-transparent']) }}
    :class="({{ $hecho }}) ? 'v-casilla-hecha lg:scale-105 lg:!border-gold lg:!bg-gold lg:!text-[#1E2A44]' : (({{ $alerta }}) ? '!border-loss' : '')">
    <x-lucide-check class="h-3.5 w-3.5 lg:h-4 lg:w-4" stroke-width="2.8" />
</span>
