@props([
    'colspan' => 20,
    'icon' => 'inbox',
    'title' => 'No hay registros',
    'message' => 'No se encontraron datos para mostrar',
])

<tr>
    <td
        colspan="{{ $colspan }}"
        class="py-8 text-center"
    >
        <div class="flex flex-col items-center justify-center gap-3 py-8">
            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-gray-100">
                <i class="bi bi-{{ $icon }} text-3xl text-gray-400"></i>
            </div>
            <div>
                <h6 class="text-sm font-semibold text-gray-800">
                    {{ $title }}
                </h6>
                <p class="mt-1 text-xs text-gray-500">
                    {{ $message }}
                </p>
            </div>
        </div>
    </td>
</tr>

{{-- EJEMPLOS DE USO
<x-tablas.empty-data
    :colspan="7"
    icon="file-earmark-bar-graph"
    title="Sin resultados"
    message="No se encontraron datos para el rango de fechas seleccionado"
/> --}}
