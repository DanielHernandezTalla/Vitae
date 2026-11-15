        {{-- Editor --}}
        <div x-show="editor.nota" x-cloak class="fixed inset-0 z-[60] flex items-start justify-center bg-gray-900/40 p-3 pt-[8vh] sm:p-6 sm:pt-[10vh]"
            x-transition.opacity @mousedown.self="cerrarEditor()">
            <template x-if="editor.nota">
                <div class="flex max-h-[80vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl border shadow-2xl" :style="estiloColor(editor.nota.color)">
                    {{-- Título, texto y lista en un solo bloque que se desplaza; renglones de 1.5rem para la hoja rayada --}}
                    <div class="min-h-0 flex-1 overflow-y-auto px-5 pb-3 pt-3 leading-6 scroll-fino [--hoja-y:.75rem]" :class="'hoja-' + editor.nota.hoja">
                        <input x-model="editor.nota.titulo" @input="programarGuardado()" :readonly="editor.nota.nivel === 'ver'" maxlength="200" placeholder="Título"
                            class="block h-12 w-full border-0 bg-transparent p-0 text-lg font-semibold text-gray-900 placeholder:text-gray-500 focus:ring-0">
                        <textarea x-ref="editorTexto" x-model="editor.nota.contenido" @input="programarGuardado(); autoAlto($el)" :readonly="editor.nota.nivel === 'ver'"
                            :maxlength="cfg.max" :placeholder="editor.nota.lista.length ? 'Texto (opcional)' : 'Escribe una nota…'" rows="1"
                            x-init="$nextTick(() => { autoAlto($el); if (editor.nota.nivel !== 'ver' && !editor.nota.lista.length) $el.focus() })"
                            class="block w-full resize-none overflow-hidden border-0 bg-transparent p-0 text-sm leading-6 text-gray-800 placeholder:text-gray-500 focus:ring-0"
                            :class="editor.nota.lista.length ? 'min-h-[1.5rem]' : 'min-h-[7.5rem]'"></textarea>

                        {{-- Checklist --}}
                        <template x-if="editor.nota.lista.length">
                            <div class="text-sm leading-6 text-gray-800">
                                <ul>
                                    <template x-for="e in editor.nota.lista.filter(x => !x.hecho)" :key="e.id">
                                        <li class="group/el flex items-start gap-2">
                                            <input type="checkbox" class="nota-casilla" :checked="e.hecho" :disabled="editor.nota.nivel === 'ver'"
                                                @change="e.hecho = $event.target.checked; programarGuardado()" aria-label="Completado">
                                            <input type="text" x-model="e.texto" :data-elemento="e.id" :readonly="editor.nota.nivel === 'ver'" :maxlength="cfg.maxElemento"
                                                @input="programarGuardado()" @keydown.enter.prevent="agregarElemento(e)" @keydown.backspace="borrarSiVacio($event, e)"
                                                placeholder="Elemento de la lista"
                                                class="block h-6 min-w-0 flex-1 border-0 bg-transparent p-0 text-sm leading-6 text-gray-800 placeholder:text-gray-400 focus:ring-0">
                                            <button type="button" x-show="editor.nota.nivel !== 'ver'" @click="borrarElemento(e)" title="Quitar"
                                                class="h-6 shrink-0 px-1 text-gray-400 opacity-100 hover:text-gray-800 sm:opacity-0 sm:group-hover/el:opacity-100 sm:focus:opacity-100"><i class="bi bi-x-lg text-xs"></i></button>
                                        </li>
                                    </template>
                                </ul>
                                <button type="button" x-show="editor.nota.nivel !== 'ver'" @click="agregarElemento()"
                                    class="flex h-6 items-center gap-2 text-gray-500 hover:text-gray-900"><i class="bi bi-plus-lg w-4 text-center"></i>Agregar elemento</button>

                                {{-- Completados --}}
                                <template x-if="editor.nota.lista.some(x => x.hecho)">
                                    <div>
                                        <button type="button" @click="editor.verCompletados = !editor.verCompletados"
                                            class="flex h-6 items-center gap-1.5 text-xs font-medium text-gray-600 hover:text-gray-900">
                                            <i class="bi text-[10px]" :class="editor.verCompletados ? 'bi-chevron-down' : 'bi-chevron-right'"></i>
                                            <span x-text="'Completados (' + editor.nota.lista.filter(x => x.hecho).length + ')'"></span>
                                        </button>
                                        <ul x-show="editor.verCompletados">
                                            <template x-for="e in editor.nota.lista.filter(x => x.hecho)" :key="e.id">
                                                <li class="group/el flex items-start gap-2 text-gray-500">
                                                    <input type="checkbox" class="nota-casilla" checked :disabled="editor.nota.nivel === 'ver'"
                                                        @change="e.hecho = $event.target.checked; programarGuardado()" aria-label="Completado">
                                                    <span class="nota-texto min-w-0 flex-1 line-through" x-text="e.texto"></span>
                                                    <button type="button" x-show="editor.nota.nivel !== 'ver'" @click="borrarElemento(e)" title="Quitar"
                                                        class="h-6 shrink-0 px-1 text-gray-400 opacity-100 hover:text-gray-800 sm:opacity-0 sm:group-hover/el:opacity-100 sm:focus:opacity-100"><i class="bi bi-x-lg text-xs"></i></button>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="flex items-center gap-2 px-5 pb-1 pt-1 text-[11px] text-gray-500">
                        {{-- Pantalla de GSK: enlace, quitarla; en el panel, ligarla a la pantalla actual --}}
                        <template x-if="editor.nota.pantalla">
                            <span class="inline-flex min-w-0 items-center gap-1 rounded-full bg-black/5 pl-2 pr-1 py-0.5 text-gray-600">
                                <i class="bi bi-geo-alt-fill"></i>
                                <a :href="editor.nota.pantalla.url" :target="esPanel ? '_self' : '_blank'" class="truncate hover:text-gray-900 hover:underline"
                                    :title="'Ir a la pantalla: ' + editor.nota.pantalla.etiqueta" x-text="editor.nota.pantalla.etiqueta"></a>
                                <button type="button" x-show="editor.nota.nivel !== 'ver'" @click="desligar(editor.nota)" title="Quitar la pantalla"
                                    class="rounded-full px-1 hover:bg-black/10 hover:text-gray-900"><i class="bi bi-x"></i></button>
                            </span>
                        </template>
                        <button type="button" x-show="esPanel && editor.nota.nivel !== 'ver' && !deEstaPantalla(editor.nota)" @click="ligar(editor.nota)"
                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-gray-600 hover:bg-black/5 hover:text-gray-900">
                            <i class="bi bi-geo-alt"></i><span x-text="editor.nota.pantalla ? 'Mover a esta pantalla' : 'Ligar a esta pantalla'"></span>
                        </button>
                        {{-- Carpeta: clic para moverla --}}
                        <button type="button" x-show="puedeMover(editor.nota)" @click="abrirMover(editor.nota)" title="Mover a carpeta"
                            class="inline-flex min-w-0 items-center gap-1 rounded-full px-2 py-0.5 text-gray-600 hover:bg-black/5 hover:text-gray-900">
                            <i class="bi" :class="editor.nota.carpeta ? 'bi-folder-fill' : 'bi-folder'" :style="editor.nota.carpeta && { color: colorCarpeta(editor.nota.carpeta) }"></i>
                            <span class="truncate" x-text="editor.nota.carpeta?.nombre || 'Sin carpeta'"></span>
                        </button>
                        <span class="ml-auto shrink-0">
                            <span x-show="editor.estado === 'guardando'"><i class="bi bi-arrow-repeat animate-spin"></i> Guardando…</span>
                            <span x-show="editor.estado !== 'guardando'" x-text="textoEditado(editor.nota)"></span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1 border-t border-black/5 px-2 py-2">
                        <template x-if="editor.nota.nivel !== 'ver'">
                            <div class="flex flex-wrap items-center gap-1">
                                <template x-for="(c, clave) in cfg.colores" :key="clave">
                                    <button type="button" @click="editor.nota.color = clave; guardarEditor()" :title="c[2] || clave"
                                        class="h-6 w-6 rounded-full border-2" :style="{ background: c[0], borderColor: editor.nota.color === clave ? '#4D7C0F' : c[1] }"></button>
                                </template>
                                <span class="mx-1 h-5 w-px bg-black/10"></span>
                                <template x-for="(nombre, clave) in cfg.hojas" :key="clave">
                                    <button type="button" @click="editor.nota.hoja = clave; guardarEditor()" :title="'Hoja ' + nombre.toLowerCase()"
                                        class="h-6 w-6 rounded-md border-2 bg-white [--hoja-y:0]" :class="'hoja-' + clave"
                                        :style="{ borderColor: editor.nota.hoja === clave ? '#4D7C0F' : 'rgb(0 0 0 / .15)' }"></button>
                                </template>
                                <span class="mx-1 h-5 w-px bg-black/10"></span>
                                <button type="button" @click="agregarElemento()" title="Agregar checklist" class="rounded-full p-1.5 text-gray-600 hover:bg-black/10"><i class="bi bi-ui-checks"></i></button>
                            </div>
                        </template>
                        <button type="button" @click="abrirCompartir(editor.nota)" title="Compartir" class="rounded-full p-1.5 text-gray-600 hover:bg-black/10"><i class="bi bi-person-plus"></i></button>
                        <button type="button" @click="cerrarEditor()" class="ml-auto rounded-lg px-4 py-1.5 text-sm font-medium text-gray-900 hover:bg-black/5">Cerrar</button>
                    </div>
                </div>
            </template>
        </div>

