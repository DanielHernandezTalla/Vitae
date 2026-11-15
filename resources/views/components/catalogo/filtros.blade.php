{{--
    Tarjeta de filtros de un catálogo: encabezado (ícono, título, subtítulo) + formulario GET.
    El contenido va en el slot (normalmente <x-form.group> con x-form.select / text / submit / clear).

    Filtros opcionales (solo si se pasa `opcionales`, la clave con la que se recuerda la selección, p. ej. "inventarioti.equipos"):
    los campos envueltos en <x-catalogo.filtro-opcional> empiezan ocultos y se muestran u ocultan desde "Más filtros"
    (o se quitan con su ✕). Un filtro con valor en la URL siempre se muestra; uno oculto no se envía. Lo que cada quien deja visible
    se recuerda en su navegador. Sin `opcionales` la tarjeta funciona igual que siempre. El menú y su script: x-catalogo.menu-filtros.
--}}
@props([
    'action',
    'subtitulo' => 'Filtra los registros del catálogo',
    'opcionales' => null,
])

<div id="catalogo-filtros" data-catalogo-region class="rounded-xl border border-[#d9e0e7] bg-white shadow-sm" @if ($opcionales) x-data="filtrosOpcionales(@js($opcionales))" @endif>
    <div class="flex items-center gap-3 rounded-t-xl border-b border-[#d9e0e7] bg-[#f6f8fa] px-4 py-2">
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-600 text-sm text-white shadow-sm">
            <i class="bi bi-funnel"></i>
        </span>
        <div class="min-w-0 flex-1">
            <h5 class="m-0 text-sm font-bold text-grafito-900">Filtros</h5>
            <small class="block text-xs leading-4 text-gray-500">{{ $subtitulo }}</small>
        </div>

        @if ($opcionales)
            <x-catalogo.menu-filtros />
        @endif
    </div>
    {{-- .filtros-catalogo: estilo de los campos en resources/css/dashboard.css (igual que los filtros de reportes) --}}
    <form action="{{ $action }}" method="GET" data-catalogo-filtros {{ $attributes->merge(['class' => 'filtros-catalogo m-0 rounded-b-2xl bg-gray-50/60 px-4 py-3']) }}>
        {{ $slot }}
    </form>
</div>

@once
    <script>
        // Campos con valor: data-lleno los resalta para ver de un vistazo qué filtros están aplicados
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.filtros-catalogo input:not([type=hidden]):not([type=checkbox]):not([type=radio]), .filtros-catalogo select').forEach(campo => {
                const marcar = () => campo.toggleAttribute('data-lleno', campo.value !== '');
                marcar();
                campo.addEventListener('input', marcar);
                campo.addEventListener('change', marcar);
            });
        });
    </script>
@endonce
