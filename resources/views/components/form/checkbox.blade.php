@props(['name', 'label' => '', 'checked' => false])

<div class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2">
    <input
        type="checkbox"
        name="{{ $name }}"
        {{ $checked ? 'checked' : '' }}
        class="h-4 w-4 accent-indigo-600"
    >
    <span class="text-sm text-gray-700">{{ $label }}</span>
</div>
