{{--
    Sello de un módulo (manual de identidad, sección 03): hexágono en el color del módulo con su código de dos letras.
    Uso: <x-modulo-sello :de="$modulo" class="h-7 w-7" />
    El parámetro no se llama "modulo": el composer de Core comparte $modulo (el de la URL) con todas las vistas y lo pisaría.
    Con :icono="true" lleva el ícono guardado del módulo (modulos.icono) en lugar del código;
    tamano-icono es la clase de tamaño del ícono (por defecto text-xs).
    Sin módulo (inicio general) muestra el símbolo GSK.
--}}
@props([
    'de' => null,
    'icono' => false,
    'tamanoIcono' => 'text-xs',
])

@php
    $modulo = $de;
    // Acepta "bi bi-truck" o "bi-truck"
    $claseIcono = $modulo ? trim(preg_replace('/\bbi\b(?!-)/', '', $modulo->icono ?: 'bi-box')) : null;
@endphp

@if ($modulo && $icono)
    <span aria-hidden="true" {{ $attributes->merge(['class' => 'relative inline-flex shrink-0 items-center justify-center']) }}>
        <svg viewBox="0 0 100 100" class="absolute inset-0 h-full w-full">
            <path d="M50 3 90.7 26.5V73.5L50 97 9.3 73.5V26.5Z" fill="{{ $modulo->color_hex }}" />
            <path d="M50 12 83 31V69L50 88 17 69V31Z" fill="none" stroke="#fff" stroke-opacity=".32" stroke-width="2.5" />
        </svg>
        <i class="bi {{ $claseIcono }} {{ $tamanoIcono }} relative leading-none text-white"></i>
    </span>
@elseif ($modulo)
    <svg viewBox="0 0 100 100" aria-hidden="true" {{ $attributes->merge(['class' => 'shrink-0']) }}>
        <path d="M50 3 90.7 26.5V73.5L50 97 9.3 73.5V26.5Z" fill="{{ $modulo->color_hex }}" />
        <path d="M50 12 83 31V69L50 88 17 69V31Z" fill="none" stroke="#fff" stroke-opacity=".32" stroke-width="2.5" />
        <text x="50" y="51" text-anchor="middle" dominant-baseline="central" fill="#fff"
            font-family="system-ui, 'Segoe UI', sans-serif" font-weight="800" font-size="31" letter-spacing="1">{{ $modulo->codigo_sello }}</text>
    </svg>
@else
    <img src="{{ asset('images/brand/gsk-mark-white-simple.svg') }}" alt="" aria-hidden="true" {{ $attributes->merge(['class' => 'shrink-0']) }}>
@endif
