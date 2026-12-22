{{--
    Tarjeta de filtros de un catálogo: formulario GET, sin encabezado (subtitulo se lee en la etiqueta del formulario).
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

<div id="catalogo-filtros" data-catalogo-region class="rounded-[20px] bg-surface" @if ($opcionales) x-data="filtrosOpcionales(@js($opcionales))" @endif>
    @if ($opcionales)
        <div class="flex justify-end px-5 pt-4"><x-catalogo.menu-filtros /></div>
    @endif
    {{-- .filtros-catalogo: estilo de los campos en resources/css/dashboard.css (igual que los filtros de reportes) --}}
    <form action="{{ $action }}" method="GET" aria-label="{{ $subtitulo }}" data-catalogo-filtros {{ $attributes->merge(['class' => 'filtros-catalogo m-0 px-5 py-4']) }}>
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
