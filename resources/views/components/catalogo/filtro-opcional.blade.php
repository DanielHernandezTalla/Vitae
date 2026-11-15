{{--
    Filtro opcional dentro de <x-catalogo.filtros opcionales="...">: empieza oculto (salvo que venga aplicado en la URL),
    se muestra u oculta desde "Más filtros" (o se quita con su ✕).
    Uso:
        <x-catalogo.filtro-opcional nombre="marca_id" etiqueta="Marca">
            <x-form.select name="marca_id" label="Marca" ... />
        </x-catalogo.filtro-opcional>
    `campos`: los parámetros que usa si son varios o se llaman distinto (p. ej. ['compra_desde', 'compra_hasta']).
--}}
@props([
    'nombre',
    'etiqueta',
    'campos' => null,
])

@php
    $aplicado = collect($campos ?? [$nombre])->contains(fn ($campo) => request()->filled($campo));
@endphp

<div
    data-filtro-opcional="{{ $nombre }}"
    data-etiqueta="{{ $etiqueta }}"
    data-aplicado="{{ $aplicado ? '1' : '0' }}"
    x-show="visible(@js($nombre))"
    @unless ($aplicado) x-cloak @endunless
    {{ $attributes->merge(['class' => 'relative flex w-full items-end gap-1 md:w-auto']) }}
>
    {{ $slot }}
    <button
        type="button"
        class="mb-1.5 shrink-0 rounded p-1 text-gray-400 hover:bg-red-50 hover:text-red-600"
        title="Quitar el filtro {{ $etiqueta }}"
        @click="quitar(@js($nombre))"
    >
        <i class="bi bi-x-lg text-xs"></i>
    </button>
</div>
