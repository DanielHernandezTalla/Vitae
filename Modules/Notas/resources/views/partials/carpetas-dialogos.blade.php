{{-- Diálogos de carpetas: crear / renombrar (con color) y mover una nota a otra carpeta --}}

{{-- Crear o renombrar carpeta --}}
<div x-show="formCarpeta.abierto" x-cloak x-transition.opacity class="fixed inset-0 z-[66] flex items-start justify-center bg-gray-900/40 p-4 pt-[16vh]"
    @mousedown.self="formCarpeta.abierto = false">
    <form class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl" @submit.prevent="guardarCarpeta()">
        <h3 class="font-semibold text-gray-900"
            x-text="formCarpeta.id ? 'Renombrar carpeta' : (formCarpeta.padre_id ? 'Nueva subcarpeta en «' + (buscarCarpeta(formCarpeta.padre_id)?.nombre || '') + '»' : 'Nueva carpeta')"></h3>
        <label class="mt-4 block">
            <span class="sr-only">Nombre</span>
            <input type="text" x-model="formCarpeta.nombre" maxlength="100" placeholder="Nombre de la carpeta" required
                x-effect="if (formCarpeta.abierto) $nextTick(() => setTimeout(() => $el.focus(), 30))"
                class="w-full rounded-lg border-stone-300 text-sm focus:border-lime-500 focus:ring-lime-500/30">
        </label>
        <div class="mt-4 flex flex-wrap gap-2">
            <template x-for="(hex, clave) in cfg.coloresCarpeta" :key="clave">
                <button type="button" @click="formCarpeta.color = clave" :title="clave"
                    class="flex h-8 w-8 items-center justify-center rounded-full border-2 transition"
                    :class="formCarpeta.color === clave ? 'border-gray-900' : 'border-transparent hover:border-stone-300'">
                    <i class="bi bi-folder-fill text-lg" :style="{ color: hex }"></i>
                </button>
            </template>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" @click="formCarpeta.abierto = false" class="rounded-lg px-4 py-2 text-sm font-medium text-gray-700 hover:bg-stone-100">Cancelar</button>
            <button type="submit" :disabled="!formCarpeta.nombre.trim()"
                class="rounded-lg bg-lime-700 px-4 py-2 text-sm font-medium text-white hover:bg-lime-800 disabled:opacity-50"
                x-text="formCarpeta.id ? 'Guardar' : 'Crear'"></button>
        </div>
    </form>
</div>

{{-- Mover a carpeta --}}
<div x-show="mover.abierto" x-cloak x-transition.opacity class="fixed inset-0 z-[66] flex items-start justify-center bg-gray-900/40 p-4 pt-[14vh]"
    @mousedown.self="mover.abierto = false">
    <div class="flex max-h-[70vh] w-full max-w-sm flex-col rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center gap-2 border-b border-stone-100 px-5 py-3.5">
            <i class="bi bi-folder-symlink text-lime-700"></i>
            <h3 class="font-semibold text-gray-900">Mover a carpeta</h3>
            <button type="button" @click="mover.abierto = false" class="ml-auto rounded-lg p-1 text-gray-400 hover:bg-stone-100 hover:text-gray-700"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto p-2 scroll-fino">
            {{-- Sin carpeta (solo para mis notas; las de una carpeta compartida se quedan dentro de ella) --}}
            <button type="button" x-show="mover.nota && !mover.nota.heredada" @click="moverA(mover.nota, null)"
                class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm hover:bg-stone-100"
                :class="!mover.nota?.carpeta && 'bg-lime-50 font-medium text-lime-900'">
                <i class="bi bi-journal-text text-gray-500"></i>Sin carpeta
            </button>
            <template x-for="item in destinosMover(mover.nota)" :key="item.c.id">
                <button type="button" @click="moverA(mover.nota, item.c.id)"
                    class="flex w-full items-center gap-2.5 rounded-lg py-2 pr-3 text-left text-sm hover:bg-stone-100"
                    :class="mover.nota?.carpeta?.id === item.c.id && 'bg-lime-50 font-medium text-lime-900'"
                    :style="{ paddingLeft: (item.nivel * 16 + 12) + 'px' }">
                    <i class="bi bi-folder-fill" :style="{ color: colorCarpeta(item.c) }"></i>
                    <span class="truncate" x-text="item.c.nombre"></span>
                    <i x-show="mover.nota?.carpeta?.id === item.c.id" class="bi bi-check2 ml-auto"></i>
                </button>
            </template>
            <p x-show="mover.nota && !mover.nota.heredada && carpetas.cargadas && !carpetas.mias.length" class="px-3 py-3 text-sm text-gray-500">
                Todavía no tienes carpetas.
                <button type="button" @click="mover.abierto = false; nuevaCarpeta()" class="font-medium text-lime-800 hover:underline">Crear una</button>
            </p>
        </div>
    </div>
</div>
