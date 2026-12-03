{{--
    El destello de Vitae: estrella de cuatro puntas con un destello pequeño arriba a la derecha.
    <x-destello class="h-6 w-6" />          solo el destello dorado (logros, estados vacíos)
    <x-destello fondo class="h-10 w-10" />   ícono de la app: cuadro marino con esquinas de 22 %
--}}
@props(['fondo' => false])

<svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" {{ $attributes }}>
    @if ($fondo)
        <rect width="40" height="40" rx="8.8" fill="#1E2A44" />
        <g transform="translate(2 2) scale(0.9)">
    @endif
    <path d="M18 6 C19 15 22 18 31 19 C22 20 19 23 18 32 C17 23 14 20 5 19 C14 18 17 15 18 6Z" fill="#E5A93B" />
    <path d="M32 3 C32.4 6.4 33.4 7.4 36 7.8 C33.4 8.2 32.4 9.2 32 12 C31.6 9.2 30.6 8.2 28 7.8 C30.6 7.4 31.6 6.4 32 3Z" fill="#E5A93B" />
    @if ($fondo)
        </g>
    @endif
</svg>
