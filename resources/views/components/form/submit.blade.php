@props([
    'text' => 'Buscar',
    'icon' => 'funnel',
])

<button
    type="submit"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-md bg-gradient-to-r from-mtiss-600 to-mtiss-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition-all hover:shadow-md hover:shadow-indigo-200']) }}
>
    @if ($icon)
        <i class="bi bi-{{ $icon }}"></i>
    @endif
    {{ $text }}
</button>
