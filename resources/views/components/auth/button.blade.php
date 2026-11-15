@props(['variant' => 'primary', 'href' => null])

@php
    $base = 'inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl px-4 text-[15px] font-semibold no-underline transition focus:outline-none focus-visible:ring-4';
    $variants = [
        'primary' => 'bg-mtiss-600 text-white shadow-sm hover:bg-mtiss-700 hover:shadow-md focus-visible:ring-indigo-500/25 active:scale-[0.99]',
        'secondary' => 'border border-gray-300 bg-white text-gray-700 shadow-sm hover:bg-gray-50 focus-visible:ring-gray-500/15',
    ];
    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
