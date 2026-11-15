@props(['action' => '', 'method' => 'GET', 'border' => false])

<form
    action="{{ $action }}"
    method="{{ $method }}"
    {{ $attributes->merge(['class' => 'mt-4 mb-4 border-t border-gray-100 bg-transparent p-0 pt-4' . ($border ? ' border border-gray-300' : '')]) }}
>
    {{ $slot }}
</form>
