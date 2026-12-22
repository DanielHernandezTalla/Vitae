@props([
    'text' => 'Buscar',
    'icon' => 'funnel',
])

<button
    type="submit"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full bg-boton px-4 py-2 text-sm font-medium text-white transition-colors hover:brightness-110']) }}
>
    @if ($icon)
        <i class="bi bi-{{ $icon }}"></i>
    @endif
    {{ $text }}
</button>
