                                <article class="nota-tarjeta group relative flex cursor-pointer flex-col rounded-xl border [--hoja-y:.75rem]"
                                    :class="['hoja-' + n.hoja, arrastrada === n.id && 'nota-arrastrando', esPanel ? 'nota-compacta' : 'nota-entrada']" :style="{ ...estiloColor(n.color), '--i': esPanel ? i : notas.indexOf(n) }"
                                    :draggable="puedeArrastrar(n)" @dragstart="empezarArrastre($event, n)" @dragover.prevent="arrastrarSobre(n)"
                                    @dragend="terminarArrastre()" @drop.prevent @click="abrir(n)">
                                    {{-- Todo en renglones de 1.5rem (leading-6) para que coincida con la hoja rayada --}}
                                    <div class="nota-cuerpo min-h-[4.5rem] px-4 pb-1.5 pt-3 leading-6">
                                        <p x-show="n.titulo" class="pr-6 font-semibold text-gray-900 nota-texto" x-text="n.titulo"></p>
                                        <p x-show="n.contenido" class="nota-texto nota-recorte text-sm leading-6 text-gray-800" x-text="n.contenido"></p>

                                        {{-- Checklist: se palomea desde aquí sin abrir la nota. x-show y no x-if: un x-if dentro
                                             del x-for de tarjetas se evalúa ya sin datos cuando la tarjeta se reemplaza --}}
                                            <ul x-show="n.lista?.length" class="text-sm leading-6 text-gray-800">
                                                <template x-for="e in pendientes(n).slice(0, 10)" :key="e.id">
                                                    <li class="flex items-start gap-2">
                                                        <input type="checkbox" class="nota-casilla" :checked="e.hecho" :disabled="n.nivel === 'ver'"
                                                            @click.stop @change="marcar(n, e, $event.target.checked)" :aria-label="e.texto">
                                                        <span class="nota-texto min-w-0" x-text="e.texto"></span>
                                                    </li>
                                                </template>
                                                <li x-show="pendientes(n).length > 10" class="pl-6 text-xs leading-6 text-gray-600" x-text="'+ ' + (pendientes(n).length - 10) + ' más'"></li>
                                                <li x-show="completados(n).length" class="flex items-center gap-1.5 text-xs leading-6 text-gray-600">
                                                    <i class="bi bi-check2-all text-sm"></i>
                                                    <span x-text="completados(n).length === 1 ? '1 completado' : completados(n).length + ' completados'"></span>
                                                </li>
                                            </ul>

                                        <p x-show="!n.titulo && !n.contenido && !pendientes(n).length && !completados(n).length" class="text-sm italic leading-6 text-gray-500">Nota vacía</p>
                                    </div>

                                    {{-- Fijar --}}
                                    <button type="button" x-show="vista === 'activas' && !n.heredada" @click.stop="preferencia(n, { fijada: !n.fijada })"
                                        :title="n.fijada ? 'Desfijar' : 'Fijar'"
                                        class="nota-fijar absolute right-1.5 top-1.5 rounded-full p-1.5 text-gray-600 hover:bg-black/10"
                                        :class="n.fijada ? 'opacity-100' : 'opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100'">
                                        <i x-show="!n.fijada" class="bi bi-pin-angle"></i>
                                        {{-- Fijada: arete de granja amarillo como chincheta --}}
                                        <svg x-show="n.fijada" viewBox="0 0 18 24" class="nota-arete block h-[1.15rem] w-[0.9rem]" aria-hidden="true">
                                            <path d="M2 5a4 4 0 014-4h6a4 4 0 014 4v13l-7 5-7-5z" fill="#FAC775" stroke="#BA7517" stroke-width="1.3"/>
                                            <circle cx="9" cy="6.5" r="2.2" fill="#fff" stroke="#BA7517" stroke-width="1.2"/>
                                            <path d="M5.5 13h7M6.5 16h5" stroke="#BA7517" stroke-width="1.2" stroke-linecap="round" opacity=".55"/>
                                        </svg>
                                    </button>

                                    {{-- Etiquetas --}}
                                    <div class="nota-etiquetas flex flex-wrap items-center gap-1.5 px-4 pb-1 text-[11px] text-gray-600"
                                        x-show="(n.dueno && !n.heredada) || (n.compartida && !n.heredada) || n.nivel === 'ver' || (n.pantalla && !deEstaPantalla(n)) || (n.carpeta && carpetaActual !== n.carpeta.id)">
                                        {{-- Carpeta donde está (fuera de esa carpeta): abre la carpeta --}}
                                        <button type="button" x-show="n.carpeta && carpetaActual !== n.carpeta?.id" @click.stop="if (esPanel) panel.pestana = 'todas'; abrirCarpeta(n.carpeta.id)"
                                            :title="'Abrir la carpeta ' + (n.carpeta?.nombre || '')"
                                            class="inline-flex min-w-0 max-w-full items-center gap-1 rounded-full bg-black/5 px-2 py-0.5 hover:bg-black/10 hover:text-gray-900">
                                            <i class="bi bi-folder-fill" :style="{ color: colorCarpeta(n.carpeta) }"></i><span class="truncate" x-text="n.carpeta?.nombre"></span>
                                        </button>
                                        {{-- Pantalla de GSK donde se creó (o a la que se ligó): enlace para volver a ella --}}
                                        <a x-show="n.pantalla && !deEstaPantalla(n)" :href="n.pantalla?.url" :target="esPanel ? '_self' : '_blank'" @click.stop
                                            :title="'Ir a la pantalla: ' + (n.pantalla?.etiqueta || '')"
                                            class="inline-flex min-w-0 max-w-full items-center gap-1 rounded-full bg-black/5 px-2 py-0.5 hover:bg-black/10 hover:text-gray-900">
                                            <i class="bi bi-geo-alt"></i><span class="truncate" x-text="n.pantalla?.etiqueta"></span>
                                        </a>
                                        <span x-show="n.dueno && !n.heredada" class="inline-flex items-center gap-1 rounded-full bg-black/5 px-2 py-0.5"><i class="bi bi-person"></i><span x-text="'De ' + n.dueno"></span></span>
                                        <span x-show="n.compartida && !n.dueno && !n.heredada" class="inline-flex items-center gap-1 rounded-full bg-black/5 px-2 py-0.5"><i class="bi bi-people"></i>Compartida</span>
                                        <span x-show="n.nivel === 'ver'" class="inline-flex items-center gap-1 rounded-full bg-black/5 px-2 py-0.5"><i class="bi bi-lock"></i>Solo lectura</span>
                                    </div>

                                    {{-- Acciones --}}
                                    <div class="nota-acciones flex items-center gap-0.5 px-1.5 pb-1.5 opacity-100 transition-opacity sm:opacity-0 sm:group-hover:opacity-100 sm:focus-within:opacity-100" @click.stop>
                                        <div class="relative" x-show="n.nivel !== 'ver'" x-data="{ paleta: false }" @click.outside="paleta = false">
                                            <button type="button" @click="paleta = !paleta" title="Color y hoja" class="rounded-full p-1.5 text-gray-600 hover:bg-black/10"><i class="bi bi-palette"></i></button>
                                            <div x-show="paleta" x-cloak x-transition.opacity class="absolute bottom-full left-0 z-20 mb-1 w-max space-y-2 rounded-xl border border-stone-200 bg-white p-2 shadow-lg">
                                                <div class="flex gap-1">
                                                    <template x-for="(c, clave) in cfg.colores" :key="clave">
                                                        <button type="button" @click="paleta = false; cambiarColor(n, clave)" :title="c[2] || clave"
                                                            class="h-6 w-6 rounded-full border-2" :style="{ background: c[0], borderColor: n.color === clave ? '#4D7C0F' : c[1] }"></button>
                                                    </template>
                                                </div>
                                                <div class="flex gap-1 border-t border-stone-100 pt-2">
                                                    <template x-for="(nombre, clave) in cfg.hojas" :key="clave">
                                                        <button type="button" @click="paleta = false; cambiarHoja(n, clave)" :title="nombre"
                                                            class="h-8 w-8 rounded-lg border-2 bg-white [--hoja-y:0]" :class="'hoja-' + clave"
                                                            :style="{ borderColor: n.hoja === clave ? '#4D7C0F' : '#E7E5E4' }"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" @click="abrirCompartir(n)" title="Compartir" class="rounded-full p-1.5 text-gray-600 hover:bg-black/10"><i class="bi bi-person-plus"></i></button>
                                        <button type="button" x-show="puedeMover(n)" @click="abrirMover(n)" title="Mover a carpeta" class="rounded-full p-1.5 text-gray-600 hover:bg-black/10"><i class="bi bi-folder-symlink"></i></button>
                                        {{-- Panel: ligar a la pantalla actual / quitarla --}}
                                        <button type="button" x-show="esPanel && n.nivel !== 'ver'" @click="deEstaPantalla(n) ? desligar(n) : ligar(n)"
                                            :title="deEstaPantalla(n) ? 'Quitar de esta pantalla' : 'Ligar a esta pantalla'"
                                            class="rounded-full p-1.5 hover:bg-black/10" :class="deEstaPantalla(n) ? 'text-lime-800' : 'text-gray-600'">
                                            <i class="bi" :class="deEstaPantalla(n) ? 'bi-geo-alt-fill' : 'bi-geo-alt'"></i>
                                        </button>
                                        <button type="button" x-show="!n.heredada" @click="preferencia(n, { archivada: !n.archivada })" :title="n.archivada ? 'Desarchivar' : 'Archivar'" class="rounded-full p-1.5 text-gray-600 hover:bg-black/10">
                                            <i class="bi" :class="n.archivada ? 'bi-archive-fill' : 'bi-archive'"></i>
                                        </button>
                                        <button type="button" x-show="puedeBorrar(n)" @click="borrar(n)" :title="n.nivel === 'dueno' || n.heredada ? 'Borrar' : 'Quitar de mis notas'" class="ml-auto rounded-full p-1.5 text-gray-600 hover:bg-black/10 hover:text-red-700">
                                            <i class="bi" :class="n.nivel === 'dueno' || n.heredada ? 'bi-trash' : 'bi-x-lg'"></i>
                                        </button>
                                    </div>
                                </article>
