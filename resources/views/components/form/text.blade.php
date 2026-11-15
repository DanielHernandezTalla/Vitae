@props(['name', 'label' => '', 'icon' => 'search', 'placeholder' => '', 'value' => null, 'id' => null, 'type' => 'text', 'full' => false])

@php
    $inputValue = old($name, request($name, $value));
    $wrapperClass = $full
        ? 'w-full'
        : 'w-full md:min-w-52 md:max-w-72 md:grow-0 md:w-auto';
@endphp

<div class="{{ $wrapperClass }}">
    @if ($label)
        <label
            for="{{ $id ?? $name }}"
            class="mb-0.5 block text-xs font-semibold uppercase tracking-wide text-gray-500"
        >
            @if ($icon)
                <i class="bi bi-{{ $icon }} mr-1"></i>
            @endif
            {{ $label }}
        </label>
    @endif
    <div class="relative">
        @if ($icon)
            <i
                class="bi bi-{{ $icon }} pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
        @endif
        <input
            type="{{ $type }}"
            id="{{ $id ?? $name }}"
            name="{{ $name }}"
            placeholder="{{ $placeholder }}"
            value="{{ $inputValue }}"
            {{ $attributes->merge(['class' => 'w-full rounded-md border border-gray-200 py-2 pl-8 pr-2 text-sm text-gray-700 focus:border-indigo-400 focus:outline-none focus:ring-1 focus:ring-indigo-200']) }}
        >
    </div>
</div>
