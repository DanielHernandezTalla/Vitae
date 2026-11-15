{{-- "Escribe una nota…": título, texto, color y botón de lista. Lo usan el tablero y el panel --}}
            <div class="rounded-xl border shadow-sm transition-colors" :style="estiloColor(nueva.color)">
                <input x-show="nueva.abierta" x-cloak x-model="nueva.titulo" maxlength="200" placeholder="Título"
                    class="w-full rounded-t-xl border-0 bg-transparent px-4 pb-1 pt-3 font-semibold text-gray-900 placeholder:text-gray-500 focus:ring-0">
                <div class="flex items-start">
                    <textarea x-ref="nuevaTexto" x-model="nueva.contenido" @focus="nueva.abierta = true" @input="autoAlto($el)"
                        :maxlength="cfg.max" rows="1" placeholder="Escribe una nota…"
                        class="block max-h-[50vh] min-w-0 flex-1 resize-none border-0 bg-transparent px-4 py-3 text-sm text-gray-800 placeholder:text-gray-500 focus:ring-0"></textarea>
                    <button type="button" @click="nuevaLista()" title="Nueva lista (checklist)"
                        class="mr-1.5 mt-1.5 shrink-0 rounded-full p-1.5 text-gray-600 hover:bg-black/10"><i class="bi bi-ui-checks"></i></button>
                </div>
                <div x-show="nueva.abierta" x-cloak class="flex items-center gap-1 px-2 pb-2">
                    <div class="flex flex-wrap items-center gap-1">
                        <template x-for="(c, clave) in cfg.colores" :key="clave">
                            <button type="button" @click="nueva.color = clave" :title="c[2] || clave"
                                class="h-6 w-6 rounded-full border-2" :style="{ background: c[0], borderColor: nueva.color === clave ? '#4D7C0F' : c[1] }"></button>
                        </template>
                    </div>
                    <button type="button" @click="cancelarNueva()" class="ml-auto rounded-lg px-3 py-1.5 text-sm text-gray-600 hover:bg-black/5">Descartar</button>
                    <button type="button" @click="guardarNueva()" class="rounded-lg px-3 py-1.5 text-sm font-medium text-gray-900 hover:bg-black/5">Listo</button>
                </div>
            </div>
