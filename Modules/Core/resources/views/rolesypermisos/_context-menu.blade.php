@props([
    'id' => 'context-menu',
    'editarFunction' => '',
    'eliminarFunction' => '',
    'verTodosRoute' => '',
    'itemName' => 'elemento',
])

<div
    id="{{ $id }}"
    class="fixed z-[9999] hidden w-48 rounded-lg border border-gray-200 bg-white py-1 shadow-xl"
    style="display: none;"
>
    <button
        type="button"
        class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs text-gray-700 hover:bg-indigo-50"
        onclick="{{ $editarFunction }}"
    >
        <i class="bi bi-pencil-square text-indigo-600"></i>
        Editar {{ $itemName }}
    </button>
    <button
        type="button"
        class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs text-gray-700 hover:bg-rose-50"
        onclick="{{ $eliminarFunction }}"
    >
        <i class="bi bi-trash text-rose-600"></i>
        Eliminar {{ $itemName }}
    </button>
    <div class="my-1 border-t border-gray-100"></div>
    <a
        href="{{ $verTodosRoute }}"
        id="context-ver-{{ $id }}"
        target="_blank"
        class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs text-gray-700 hover:bg-gray-50"
    >
        <i class="bi bi-box-arrow-up-right text-gray-600"></i>
        Ver todos los {{ $itemName }}s
    </a>
</div>
