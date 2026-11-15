{{--
    Tarjeta del listado de un catálogo: encabezado con título y
    chips con los filtros aplicados. La tabla (dsh-table-wrap + x-tablas.paginate) va en el slot.
    Slot opcional <x-slot:acciones> para botones junto a los chips (p. ej. "Agregar evento").
--}}
@props([
    'titulo',
    'icono' => 'bi-list-ul',
    // Filtros aplicados, p. ej. ['Módulo: Core', 'Búsqueda: ventas'] (los vacíos se ignoran)
    'chips' => [],
])

@php
    $chips = array_filter((array) $chips);
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0 rounded-2xl border border-slate-300/70 bg-white p-4 shadow-sm']) }}>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="m-0 flex items-center gap-2 text-sm font-bold text-slate-800">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600"><i class="bi {{ $icono }} text-sm"></i></span>
            {{ $titulo }}
        </h2>
        @if ($chips || isset($acciones))
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($chips as $chip)
                    <span class="rounded-full border border-kowi-200 bg-kowi-50 px-2.5 py-0.5 text-xs font-semibold text-kowi-700">{{ $chip }}</span>
                @endforeach
                {{-- Botones opcionales a la derecha del título (<x-slot:acciones>) --}}
                {{ $acciones ?? '' }}
            </div>
        @endif
    </div>

    {{ $slot }}
</div>
