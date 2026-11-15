{{--
    Una carpeta en la barra lateral (árbol aplanado: item = { c, nivel }). $lista: 'carpetas.mias' o
    'carpetas.compartidas'. Se le puede soltar una nota arrastrada.
--}}
<template x-for="item in visibles({{ $lista }})" :key="item.c.id">
    <div class="group/c relative flex items-center rounded-lg pr-1 text-sm transition-colors"
        :class="destinoDrop === item.c.id ? 'bg-lime-50 ring-2 ring-lime-400' : (carpetaActual === item.c.id ? 'bg-lime-100 font-medium text-lime-900' : 'text-gray-700 hover:bg-stone-100')"
        :style="{ paddingLeft: (item.nivel * 14 + 2) + 'px' }"
        @dragover.prevent="if (arrastrada) destinoDrop = item.c.id" @dragleave="if (destinoDrop === item.c.id) destinoDrop = null"
        @drop.prevent="soltarEnCarpeta(item.c.id)">
        <button type="button" @click="desplegar(item.c)" class="flex h-7 w-5 shrink-0 items-center justify-center text-gray-400 hover:text-gray-700"
            :class="hijas(item.c.id).length ? '' : 'invisible'" :aria-label="abiertas.includes(item.c.id) ? 'Plegar' : 'Desplegar'">
            <i class="bi bi-chevron-right text-[10px] transition-transform" :class="abiertas.includes(item.c.id) && 'rotate-90'"></i>
        </button>
        <button type="button" @click="abrirCarpeta(item.c.id)" class="flex min-w-0 flex-1 items-center gap-2 py-1.5 text-left">
            <i class="bi shrink-0" :class="carpetaActual === item.c.id ? 'bi-folder2-open' : 'bi-folder-fill'" :style="{ color: colorCarpeta(item.c) }"></i>
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block truncate" x-text="item.c.nombre"></span>
                <span x-show="item.c.dueno" class="block truncate text-[11px] font-normal text-gray-500" x-text="item.c.dueno"></span>
            </span>
            <i x-show="item.c.compartida" class="bi bi-people shrink-0 text-xs text-gray-400" title="Compartida"></i>
        </button>
        <span class="w-6 shrink-0 text-right text-xs text-gray-400 group-hover/c:hidden" x-text="totalArbol(item.c) || ''"></span>

        {{-- Menú de la carpeta --}}
        <div class="relative hidden shrink-0 group-hover/c:block" x-data="{ menu: false }" :class="menu && '!block'" @click.outside="menu = false">
            <button type="button" @click="menu = !menu" class="flex h-6 w-6 items-center justify-center rounded text-gray-500 hover:bg-black/5 hover:text-gray-900" title="Opciones">
                <i class="bi bi-three-dots-vertical"></i>
            </button>
            <div x-show="menu" x-cloak x-transition.opacity class="absolute right-0 top-full z-30 mt-1 w-48 rounded-xl border border-stone-200 bg-white py-1 text-sm font-normal text-gray-700 shadow-lg">
                <button type="button" x-show="item.c.nivel !== 'ver'" @click="menu = false; nuevaCarpeta(item.c.id)" class="flex w-full items-center gap-2 px-3 py-1.5 hover:bg-stone-100"><i class="bi bi-folder-plus"></i>Nueva subcarpeta</button>
                <button type="button" x-show="item.c.nivel !== 'ver'" @click="menu = false; editarCarpeta(item.c)" class="flex w-full items-center gap-2 px-3 py-1.5 hover:bg-stone-100"><i class="bi bi-pencil"></i>Renombrar y color</button>
                <button type="button" x-show="item.c.nivel === 'dueno'" @click="menu = false; abrirCompartirCarpeta(item.c)" class="flex w-full items-center gap-2 px-3 py-1.5 hover:bg-stone-100"><i class="bi bi-person-plus"></i>Compartir carpeta</button>
                <button type="button" x-show="item.c.nivel !== 'dueno'" @click="menu = false; abrirCompartirCarpeta(item.c)" class="flex w-full items-center gap-2 px-3 py-1.5 hover:bg-stone-100"><i class="bi bi-people"></i>Con quién está compartida</button>
                <button type="button" x-show="item.c.nivel === 'dueno'" @click="menu = false; borrarCarpeta(item.c)" class="flex w-full items-center gap-2 px-3 py-1.5 text-red-700 hover:bg-red-50"><i class="bi bi-trash"></i>Borrar carpeta</button>
            </div>
        </div>
    </div>
</template>
