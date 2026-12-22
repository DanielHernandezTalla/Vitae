@props(['variant' => 'primary', 'href' => null])

@php
    $base = 'inline-flex h-[50px] w-full items-center justify-center gap-2 rounded-[16px] px-4 text-[16px] font-medium no-underline transition focus:outline-none focus-visible:ring-4 disabled:opacity-60';
    $variants = [
        // El azul de los botones de toda la app; el secundario como fila de lista
        'primary' => 'bg-boton text-white hover:bg-boton/90 focus-visible:ring-azul/25 active:scale-[0.99]',
        'secondary' => 'bg-surface text-azul hover:bg-soft/60 focus-visible:ring-azul/20 active:scale-[0.99]',
    ];
    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
