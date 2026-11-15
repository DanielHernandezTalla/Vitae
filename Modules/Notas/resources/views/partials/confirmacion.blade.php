        {{-- Confirmación (borrar / quitar) --}}
        <div x-show="confirmacion.abierta" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-gray-900/40 p-4"
            @mousedown.self="responder(false)">
            <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl" role="alertdialog" aria-modal="true">
                <div class="flex gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600"><i class="bi bi-trash3"></i></span>
                    <div class="min-w-0">
                        <h3 class="font-semibold text-gray-900" x-text="confirmacion.titulo"></h3>
                        <p x-show="confirmacion.texto" class="mt-1 text-sm text-gray-600" x-text="confirmacion.texto"></p>
                    </div>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="responder(false)" class="rounded-lg px-4 py-2 text-sm font-medium text-gray-700 hover:bg-stone-100">Cancelar</button>
                    <button type="button" x-ref="botonConfirmar" @click="responder(true)" x-effect="if (confirmacion.abierta) $nextTick(() => $el.focus())"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-600/30"
                        x-text="confirmacion.boton"></button>
                </div>
            </div>
        </div>

