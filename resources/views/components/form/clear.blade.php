@props(['route' => ''])

<a
    href="{{ $route ?: request()->url() }}"
    data-catalogo-enlace
    class="inline-flex items-center gap-1.5 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50"
>
    <i class="bi bi-x-lg"></i>
    Limpiar
</a>
