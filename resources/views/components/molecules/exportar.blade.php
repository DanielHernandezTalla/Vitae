{{--
    Botones PDF / Excel para ponerlos fuera de los filtros (p. ej. en la barra de la tabla del reporte).
    Envían el formulario de x-molecules.form-filter (id "form-filter") por POST a <url actual>/pdf y /excel, igual que
    los botones de exportPdf / exportExcel del propio form-filter; en ese caso no se los pases al form-filter.
    Uso: <x-molecules.exportar :pdf="true" :excel="true" />
--}}
@props([
    'pdf' => true,
    'excel' => true,
    'form' => 'form-filter',
])

@php
    $base = url()->current();
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-1.5']) }}>
    @if ($pdf)
        <button type="submit" form="{{ $form }}" formaction="{{ $base }}/pdf" formmethod="POST"
            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-red-200 bg-red-50 px-2.5 text-xs font-semibold text-red-700 transition-colors hover:bg-red-100"
            title="Exportar a PDF">
            <i class="bi bi-file-earmark-pdf"></i> PDF
        </button>
    @endif
    @if ($excel)
        <button type="submit" form="{{ $form }}" formaction="{{ $base }}/excel" formmethod="POST"
            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-100"
            title="Exportar a Excel">
            <i class="bi bi-file-earmark-excel"></i> Excel
        </button>
    @endif
</div>
