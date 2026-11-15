        {{-- Compartir --}}
        <div x-show="compartir.abierto" x-cloak class="fixed inset-0 z-[65] flex items-start justify-center bg-gray-900/50 p-3 pt-[10vh]" x-transition.opacity @mousedown.self="compartir.abierto = false">
            <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center gap-2 border-b border-stone-100 px-5 py-3.5">
                    <i class="bi bi-person-plus text-lime-700"></i>
                    <h3 class="min-w-0 truncate font-semibold text-gray-900" x-text="compartir.tipo === 'carpeta' ? 'Compartir carpeta «' + (compartir.nota?.nombre || '') + '»' : 'Compartir nota'"></h3>
                    <button type="button" @click="compartir.abierto = false" class="ml-auto rounded-lg p-1 text-gray-400 hover:bg-stone-100 hover:text-gray-700"><i class="bi bi-x-lg"></i></button>
                </div>

                <div class="space-y-4 px-5 py-4">
                    {{-- Buscar usuario (solo el dueño) --}}
                    <template x-if="compartir.nota?.nivel === 'dueno'">
                        <div class="relative">
                            <div class="flex gap-2">
                                <label class="relative block flex-1">
                                    <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                    <input type="search" x-model="compartir.q" @input.debounce.300ms="buscarUsuarios()" placeholder="Nombre o correo"
                                        class="w-full rounded-lg border-stone-300 py-2 pl-9 text-sm focus:border-lime-500 focus:ring-lime-500/30">
                                </label>
                                <select x-model="compartir.nivel" class="rounded-lg border-stone-300 py-2 text-sm focus:border-lime-500 focus:ring-lime-500/30">
                                    <option value="editar">Puede editar</option>
                                    <option value="ver">Solo ver</option>
                                </select>
                            </div>
                            <ul x-show="compartir.candidatos.length" class="absolute z-10 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-stone-200 bg-white py-1 shadow-lg scroll-fino">
                                <template x-for="u in compartir.candidatos" :key="u.id">
                                    <li>
                                        <button type="button" @click="agregarUsuario(u)" class="flex w-full flex-col px-3 py-2 text-left hover:bg-lime-50">
                                            <span class="text-sm text-gray-900" x-text="u.nombre"></span>
                                            <span class="text-xs text-gray-500" x-text="u.detalle"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>
                            <p class="mt-1.5 text-[11px] text-gray-500">Solo aparecen usuarios con acceso a MTISS Notas (rol «Notas»).</p>
                        </div>
                    </template>

                    <ul class="divide-y divide-stone-100">
                        <template x-for="a in compartir.accesos" :key="a.usuario_id">
                            <li class="flex items-center gap-3 py-2.5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-lime-100 text-xs font-semibold text-lime-800" x-text="iniciales(a.nombre)"></span>
                                <div class="min-w-0 flex-1 leading-tight">
                                    <p class="truncate text-sm text-gray-900"><span x-text="a.nombre"></span><span x-show="a.yo" class="text-gray-500"> (tú)</span></p>
                                    <p class="truncate text-xs text-gray-500" x-text="a.detalle"></p>
                                </div>
                                <template x-if="a.nivel === 'dueno'">
                                    <span class="text-xs text-gray-500">Dueño</span>
                                </template>
                                <template x-if="a.nivel !== 'dueno' && compartir.nota?.nivel === 'dueno' && !a.heredado">
                                    <div class="flex items-center gap-1">
                                        <select :value="a.nivel" @change="cambiarNivel(a, $event.target.value)" class="rounded-lg border-stone-200 py-1 pl-2 pr-7 text-xs focus:border-lime-500 focus:ring-lime-500/30">
                                            <option value="editar">Puede editar</option>
                                            <option value="ver">Solo ver</option>
                                        </select>
                                        <button type="button" @click="quitarUsuario(a)" title="Dejar de compartir" class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-700"><i class="bi bi-x-lg"></i></button>
                                    </div>
                                </template>
                                <template x-if="a.nivel !== 'dueno' && (compartir.nota?.nivel !== 'dueno' || a.heredado)">
                                    <span class="text-xs text-gray-500" x-text="(a.nivel === 'editar' ? 'Puede editar' : 'Solo ver') + (a.heredado ? ' · desde la carpeta de arriba' : '')"></span>
                                </template>
                            </li>
                        </template>
                    </ul>

                    <p x-show="compartir.tipo === 'carpeta' && compartir.nota?.nivel === 'dueno'" class="text-xs text-gray-500">Se comparte todo lo de adentro: subcarpetas y notas, también las que agregues después. Con «Puede editar» pueden crear y editar notas y subcarpetas; borrar o compartir la carpeta, solo tú.</p>
                    <p x-show="compartir.nota?.nivel !== 'dueno'" class="text-xs text-gray-500" x-text="compartir.tipo === 'carpeta' ? 'Solo el dueño de la carpeta puede compartirla con más personas.' : 'Solo quien creó la nota puede compartirla con más personas.'"></p>
                </div>
            </div>
        </div>

