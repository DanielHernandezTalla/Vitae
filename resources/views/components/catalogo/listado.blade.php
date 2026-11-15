{{--
    Tarjeta del listado de un catálogo: encabezado con título y
    chips con los filtros aplicados. La tabla (dsh-table-wrap + x-tablas.paginate) va en el slot.
    Slot opcional <x-slot:acciones> para botones junto a los chips (p. ej. "Agregar evento").
    Es una región de catalogo-ajax.js: al agregar, editar, eliminar, paginar o filtrar se refresca solo esta tarjeta.
    region: id de la región (por defecto sale del título; cámbialo si hay dos listados con el mismo título).
--}}
@props([
    'titulo',
    'icono' => 'bi-list-ul',
    // Filtros aplicados, p. ej. ['Módulo: Core', 'Búsqueda: ventas'] (los vacíos se ignoran)
    'chips' => [],
    'region' => null,
])

@php
    $chips = array_filter((array) $chips);
    $region = $region ?? 'catalogo-' . \Illuminate\Support\Str::slug($titulo);
@endphp

{{-- La tabla va de orilla a orilla de la tarjeta (sin margen): encabezado arriba, paginado abajo (.catalogo-cuerpo en dashboard.css) --}}
<div id="{{ $region }}" data-catalogo-region {{ $attributes->merge(['class' => 'min-w-0 overflow-hidden rounded-xl border border-[#d9e0e7] bg-white shadow-sm']) }}>
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
        <h2 class="m-0 flex items-center gap-2 text-[17px] font-bold text-grafito-900">
            <i class="bi {{ $icono }} text-base text-mtiss-600"></i>
            {{ $titulo }}
        </h2>
        @if ($chips || isset($acciones))
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($chips as $chip)
                    <span class="rounded-full bg-mtiss-100 px-2.5 py-0.5 text-xs font-semibold text-mtiss-700">{{ $chip }}</span>
                @endforeach
                {{-- Botones opcionales a la derecha del título (<x-slot:acciones>) --}}
                {{ $acciones ?? '' }}
            </div>
        @endif
    </div>

    <div class="catalogo-cuerpo">
        {{ $slot }}
    </div>
</div>
