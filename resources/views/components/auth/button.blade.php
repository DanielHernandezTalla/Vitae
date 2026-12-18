@props(['variant' => 'primary', 'href' => null])

@php
    $base = 'inline-flex h-[50px] w-full items-center justify-center gap-2 rounded-[14px] px-4 text-[16px] font-semibold no-underline transition focus:outline-none focus-visible:ring-4 disabled:opacity-60';
    $variants = [
        // Vitae (rediseño): azul marino, en oscuro blanco; el secundario como fila de lista
        'primary' => 'bg-[#1E2A44] text-white hover:bg-[#26355A] focus-visible:ring-[#1E2A44]/25 active:scale-[0.99] dark:bg-white dark:text-[#111318] dark:hover:bg-white/90',
        'secondary' => 'border border-soft bg-surface text-azul hover:bg-soft/60 focus-visible:ring-azul/20 active:scale-[0.99] dark:border-transparent',
    ];
    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
