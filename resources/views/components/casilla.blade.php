{{--
    Casilla para marcar (Alpine): círculo de 24 px, azul al marcarla (Diseño móvil, también en computadora desde la v1.2).
    hecho = expresión de Alpine; alerta = expresión que pinta el borde en rojo (atrasado).
    <x-casilla hecho="t.completed" alerta="t.grupo === 'atrasadas'" />
--}}
@props(['hecho', 'alerta' => 'false'])

<span {{ $attributes->merge(['class' => 'v-casilla']) }}
    :class="({{ $hecho }}) ? 'v-casilla-hecha' : (({{ $alerta }}) ? '!border-loss' : '')">
    <x-lucide-check class="h-3.5 w-3.5" stroke-width="2.8" />
</span>
