@props(['route' => ''])

<a
    href="{{ $route ?: request()->url() }}"
    data-catalogo-enlace
    class="inline-flex items-center gap-1.5 rounded-full bg-soft px-4 py-2 text-sm font-medium text-ink no-underline transition-colors hover:brightness-95"
>
    <i class="bi bi-x-lg"></i>
    Limpiar
</a>
