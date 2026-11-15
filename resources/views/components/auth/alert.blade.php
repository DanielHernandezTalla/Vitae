@props(['type' => 'success'])

@php
    $styles = [
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-red-200 bg-red-50 text-red-700',
        'info' => 'border-indigo-200 bg-indigo-50 text-indigo-800',
    ];
@endphp

<div role="alert" {{ $attributes->merge(['class' => 'mb-5 flex items-start gap-2.5 rounded-lg border px-3.5 py-3 text-sm ' . ($styles[$type] ?? $styles['info'])]) }}>
    @if ($type === 'success')
        <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
    @else
        <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
    @endif
    <div>{{ $slot }}</div>
</div>
