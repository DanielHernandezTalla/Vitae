{{--
    Modales de las filas de un catálogo (p. ej. el de editar de cada registro). Es una región de catalogo-ajax.js:
    al refrescar la tabla también se refrescan estos modales, así el registro recién agregado ya trae su modal y el
    editado muestra sus datos nuevos. Los modales de aquí deben ser x-modal-ajax y abrirse con
    data-abrir-modal="id" desde la fila (no con data-modal-toggle).
    Uso:
        <x-catalogo.modales>
            @foreach ($registros as $registro)
                @include('modulo::catalogo.modal[id]')
            @endforeach
        </x-catalogo.modales>
--}}
@props([
    'region' => 'catalogo-modales',
])

<div id="{{ $region }}" data-catalogo-region>
    {{ $slot }}
</div>
