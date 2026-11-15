@props([
    'name',
    'label' => '',
    'icon' => 'person',
    'placeholder' => 'Seleccionar...',
    'options' => [],
    'selected' => null,
    'id' => null,
    'full' => false,
])

@php
    $selectedValue = old($name, request($name, $selected));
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
            <i class="bi bi-{{ $icon }} absolute left-2.5 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
        @endif
        <select
            id="{{ $id ?? $name }}"
            name="{{ $name }}"
            {{ $attributes->merge(['class' => 'w-full rounded-md border border-gray-200 py-2 pl-9 pr-8 text-sm text-gray-700 focus:border-indigo-400 focus:outline-none focus:ring-1 focus:ring-indigo-200']) }}
        >
            <option value="">{{ $placeholder }}</option>
            @foreach ($options as $value => $text)
                <option
                    value="{{ $value }}"
                    {{ $value == $selectedValue ? 'selected' : '' }}
                >
                    {{ $text }}
                </option>
            @endforeach
        </select>
    </div>
</div>
