{{--
    Contenedor de una pantalla de catálogo (estilo del rediseño): encabezado oscuro + fondo gris con
    cuadrícula + columna centrada. Va dentro de x-app-module-layout.
    Uso:
        <x-catalogo.pagina titulo="Catálogo de Roles" :boton="[...botón de x-page-header...]">
            <x-catalogo.filtros ... />
            <x-catalogo.listado ... />
        </x-catalogo.pagina>
    Los catálogos no llevan KPIs (solo los reportes).
--}}
@props([
    'titulo',
    'subtitulo' => null,
    // Un botón (o lista de botones) con el formato de x-page-header
    'boton' => null,
    // URL del botón Regresar (null = inicio del módulo)
    'regresar' => null,
])

<div class="relative flex min-h-full flex-col bg-[#e7ecf2]">
    @if ($boton)
        <x-page-header variante="oscuro" :title="$titulo" :subtitle="$subtitulo" :button="$boton" :regresar="$regresar" />
    @else
        <x-page-header variante="oscuro" :title="$titulo" :subtitle="$subtitulo" :regresar="$regresar" />
    @endif

    {{-- Contenido: fondo gris con cuadrícula tenue (igual que el inicio) --}}
    <div class="relative flex-1" style="background-image: linear-gradient(to right, rgba(15,23,42,.06) 1px, transparent 1px), linear-gradient(to bottom, rgba(15,23,42,.06) 1px, transparent 1px); background-size: 40px 40px;">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:px-6">
            {{ $slot }}
        </div>
    </div>
</div>
