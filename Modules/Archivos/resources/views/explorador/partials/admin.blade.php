{{-- Administración (solo archivos.admin): cuotas y registro de actividad. Usa el estado "admin" de explorador(). --}}
<div x-show="seccion === 'admin'" x-cloak class="min-h-0 flex-1 overflow-y-auto px-4 pb-16 pt-4 sm:px-6 scroll-fino">
    <div class="flex flex-wrap items-center gap-3">
        <h1 class="text-lg font-semibold text-gray-900">Administración</h1>
        <div class="flex rounded-lg bg-stone-200/60 p-0.5 text-sm">
            <a href="#admin/cuotas" class="rounded-md px-3 py-1" :class="admin.pestana === 'cuotas' ? 'bg-white font-medium text-gray-900 shadow-sm' : 'text-gray-600'">Cuotas</a>
            <a href="#admin/actividad" class="rounded-md px-3 py-1" :class="admin.pestana === 'actividad' ? 'bg-white font-medium text-gray-900 shadow-sm' : 'text-gray-600'">Registro de actividad</a>
        </div>
        <span x-show="admin.cargando" class="text-xs text-gray-500"><i class="bi bi-arrow-repeat animate-spin"></i> Cargando…</span>
    </div>

    {{-- ---------- Cuotas ---------- --}}
    <template x-if="admin.pestana === 'cuotas'">
        <div class="mt-5 space-y-6">
            <template x-for="a in admin.alertas" :key="a.id">
                <div class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm" :class="a.porcentaje >= 100 ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-800'">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><b x-text="a.nombre"></b> usa <span x-text="tamano(a.uso)"></span> de <span x-text="tamano(a.limite)"></span> (<span x-text="a.porcentaje"></span> %)<span x-show="a.modo === 'aviso' && a.porcentaje >= 100">: sigue subiendo porque está en modo aviso</span>.</span>
                </div>
            </template>

            <section class="rounded-2xl border border-stone-200 bg-white">
                <div class="flex items-center gap-3 border-b border-stone-100 px-4 py-3">
                    <h2 class="flex-1 font-medium text-gray-900">Cuotas</h2>
                    <button type="button" @click="editarCuota()" class="flex items-center gap-1.5 rounded-lg bg-stone-800 px-3 py-1.5 text-sm font-medium text-white hover:bg-stone-700"><i class="bi bi-plus-lg"></i>Agregar</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-xs text-gray-500">
                            <tr class="border-b border-stone-100"><th class="px-4 py-2">Aplica a</th><th class="px-4 py-2">Límite</th><th class="px-4 py-2">Al llegar</th><th class="px-4 py-2">Uso</th><th class="w-24"></th></tr>
                        </thead>
                        <tbody>
                            <template x-for="c in admin.cuotas" :key="c.id">
                                <tr class="border-b border-stone-100 last:border-0">
                                    <td class="px-4 py-2.5"><span class="mr-2 rounded bg-stone-100 px-1.5 py-0.5 text-[11px] text-gray-600" x-text="nombreAmbito(c.ambito)"></span><span class="font-medium text-gray-800" x-text="c.nombre"></span></td>
                                    <td class="px-4 py-2.5 text-gray-700" x-text="c.limite === null ? 'Sin límite' : tamano(c.limite)"></td>
                                    <td class="px-4 py-2.5 text-gray-600" x-text="c.modo === 'aviso' ? 'Solo avisa' : 'No deja subir'"></td>
                                    <td class="px-4 py-2.5">
                                        <template x-if="c.uso !== null">
                                            <div class="flex items-center gap-2">
                                                <div class="h-1.5 w-24 overflow-hidden rounded-full bg-stone-200"><div class="h-full rounded-full" :class="c.porcentaje >= 95 ? 'bg-red-500' : c.porcentaje >= 80 ? 'bg-amber-500' : 'bg-stone-600'" :style="`width: ${Math.min(100, c.porcentaje || 0)}%`"></div></div>
                                                <span class="text-xs text-gray-600" x-text="tamano(c.uso) + (c.porcentaje !== null ? ' · ' + c.porcentaje + ' %' : '')"></span>
                                            </div>
                                        </template>
                                        <span x-show="c.uso === null" class="text-xs text-gray-400">Por usuario</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <button type="button" @click="editarCuota(c)" title="Cambiar" class="rounded-md px-2 py-1 text-gray-500 hover:bg-stone-100 hover:text-gray-900"><i class="bi bi-pencil"></i></button>
                                        <button type="button" x-show="c.ambito !== 'general'" @click="borrarCuota(c)" title="Quitar" class="rounded-md px-2 py-1 text-gray-400 hover:bg-red-50 hover:text-red-600"><i class="bi bi-trash3"></i></button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-stone-100 px-4 py-2.5 text-xs text-gray-500">Personal: manda la del usuario; si no tiene, la más grande de sus roles; si no, la general. Solo cuenta lo de sus carpetas (no los archivos de los módulos ni la papelera).</p>
            </section>

            <section class="rounded-2xl border border-stone-200 bg-white">
                <h2 class="border-b border-stone-100 px-4 py-3 font-medium text-gray-900">Usuarios con más espacio</h2>
                <ul>
                    <template x-for="u in admin.usuarios" :key="u.id">
                        <li class="flex items-center gap-3 border-b border-stone-100 px-4 py-2.5 text-sm last:border-0">
                            <button type="button" @click="filtrarPorUsuario(u.id, u.nombre); location.hash = 'admin/actividad'" class="min-w-0 flex-1 truncate text-left font-medium text-gray-800 hover:underline" x-text="u.nombre" title="Ver su actividad"></button>
                            <div class="hidden h-1.5 w-32 overflow-hidden rounded-full bg-stone-200 sm:block"><div class="h-full rounded-full" :class="u.porcentaje >= 90 ? 'bg-red-500' : 'bg-stone-600'" :style="`width: ${Math.min(100, u.porcentaje || 0)}%`"></div></div>
                            <span class="w-40 text-right text-xs text-gray-600" x-text="tamano(u.uso) + ' de ' + (u.limite === null ? 'sin límite' : tamano(u.limite))"></span>
                        </li>
                    </template>
                    <li x-show="!admin.usuarios.length" class="px-4 py-3 text-sm text-gray-500">Nadie ha subido archivos todavía.</li>
                </ul>
            </section>
        </div>
    </template>

    {{-- ---------- Registro de actividad ---------- --}}
    <template x-if="admin.pestana === 'actividad'">
        <div class="mt-5">
            <form class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6" @submit.prevent="filtrarActividad()">
                <input type="search" x-model="admin.filtros.q" placeholder="Nombre del archivo" class="col-span-2 rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
                <select x-model="admin.filtros.accion" @change="filtrarActividad()" class="rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
                    <option value="">Todas las acciones</option>
                    <template x-for="(texto, clave) in admin.actividad.acciones" :key="clave"><option :value="clave" x-text="texto"></option></template>
                </select>
                <select x-model="admin.filtros.modulo" @change="filtrarActividad()" class="rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
                    <option value="">Desde cualquier lugar</option>
                    <option value="EXPLORADOR">Explorador</option>
                    <template x-for="o in origenes" :key="o.tipo"><option :value="o.tipo.split('.')[0].toUpperCase()" x-text="o.nombre"></option></template>
                </select>
                <input type="date" x-model="admin.filtros.desde" @change="filtrarActividad()" title="Desde" class="rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
                <input type="date" x-model="admin.filtros.hasta" @change="filtrarActividad()" title="Hasta" class="rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
            </form>
            <div x-show="admin.filtros.usuario" class="mt-2">
                <span class="inline-flex items-center gap-2 rounded-full bg-stone-200 px-3 py-1 text-xs text-gray-700">
                    <i class="bi bi-person"></i><span x-text="admin.filtros.usuarioNombre"></span>
                    <button type="button" @click="filtrarPorUsuario('', '')" title="Quitar"><i class="bi bi-x"></i></button>
                </span>
            </div>

            <div class="mt-3 overflow-x-auto rounded-2xl border border-stone-200 bg-white">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs text-gray-500">
                        <tr class="border-b border-stone-100"><th class="px-4 py-2">Cuándo</th><th class="px-4 py-2">Quién</th><th class="px-4 py-2">Qué</th><th class="px-4 py-2">Detalle</th><th class="px-4 py-2">Desde</th></tr>
                    </thead>
                    <tbody>
                        <template x-for="a in admin.actividad.filas" :key="a.id">
                            <tr class="border-b border-stone-100 align-top last:border-0">
                                <td class="whitespace-nowrap px-4 py-2 text-gray-600" x-text="new Date(a.fecha).toLocaleString('es-MX', { dateStyle: 'short', timeStyle: 'short' })"></td>
                                <td class="px-4 py-2"><button type="button" @click="filtrarPorUsuario(a.usuario_id ?? '', a.usuario)" class="text-left text-gray-800" x-text="a.usuario"></button></td>
                                <td class="px-4 py-2 text-gray-800"><span x-text="a.accion"></span> <i class="bi" :class="a.tipo === 'carpeta' ? 'bi-folder text-amber-500' : 'bi-file-earmark text-gray-400'"></i> <b x-text="a.nombre"></b></td>
                                <td class="px-4 py-2 text-gray-600" x-text="a.detalle || ''"></td>
                                <td class="whitespace-nowrap px-4 py-2 text-xs text-gray-500" x-text="a.origen + (a.ip ? ' · ' + a.ip : '')"></td>
                            </tr>
                        </template>
                        <tr x-show="!admin.actividad.filas.length"><td colspan="5" class="px-4 py-6 text-center text-gray-500">No hay actividad con esos filtros.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-3 flex items-center justify-between text-sm text-gray-600">
                <span x-text="admin.actividad.total + ' registros'"></span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="filtrarActividad(admin.actividad.pagina - 1)" :disabled="admin.actividad.pagina <= 1" class="rounded-lg border border-stone-300 bg-white px-3 py-1 disabled:opacity-40"><i class="bi bi-chevron-left"></i></button>
                    <span x-text="admin.actividad.pagina + ' de ' + admin.actividad.paginas"></span>
                    <button type="button" @click="filtrarActividad(admin.actividad.pagina + 1)" :disabled="admin.actividad.pagina >= admin.actividad.paginas" class="rounded-lg border border-stone-300 bg-white px-3 py-1 disabled:opacity-40"><i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
        </div>
    </template>
</div>

{{-- Diálogo: agregar o cambiar una cuota --}}
<div x-show="dialogo === 'cuota'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="dialogo = null">
    <template x-if="admin.cuota">
        <form class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl" @submit.prevent="guardarCuota()">
            <h2 class="font-semibold text-gray-900" x-text="admin.cuota.nueva ? 'Agregar cuota' : 'Cambiar la cuota de ' + admin.cuota.nombre"></h2>

            <template x-if="admin.cuota.nueva">
                <div class="mt-4 space-y-3">
                    <label class="block text-xs text-gray-600">Para
                        <select x-model="admin.cuota.ambito" @change="Object.assign(admin.cuota, { ambito_id: '', nombre: '', q: '', candidatos: [], modo: admin.cuota.ambito === 'modulo' ? 'aviso' : 'bloqueo' })"
                            class="mt-1 block w-full rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
                            <option value="usuario">Un usuario</option><option value="rol">Un rol</option><option value="modulo">Un módulo</option>
                        </select>
                    </label>
                    <template x-if="admin.cuota.ambito === 'modulo'">
                        <select x-model="admin.cuota.ambito_id" class="block w-full rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
                            <option value="">Elige el módulo</option>
                            <template x-for="m in admin.modulos" :key="m.codigo"><option :value="m.codigo" x-text="m.nombre"></option></template>
                        </select>
                    </template>
                    <template x-if="admin.cuota.ambito !== 'modulo'">
                        <div class="relative">
                            <input type="text" x-model="admin.cuota.q" @input.debounce.300ms="buscarParaCuota()" :placeholder="admin.cuota.nombre || (admin.cuota.ambito === 'rol' ? 'Busca el rol' : 'Busca la persona')"
                                class="block w-full rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
                            <div x-show="admin.cuota.candidatos.length" class="absolute inset-x-0 top-full z-10 mt-1 max-h-52 overflow-y-auto rounded-lg border border-stone-200 bg-white py-1 shadow-lg">
                                <template x-for="c in admin.cuota.candidatos" :key="c.id">
                                    <button type="button" @click="Object.assign(admin.cuota, { ambito_id: c.id, nombre: c.nombre, q: '', candidatos: [] })" class="block w-full px-3 py-2 text-left text-sm hover:bg-stone-100" x-text="c.nombre"></button>
                                </template>
                            </div>
                            <p x-show="admin.cuota.nombre" class="mt-1 text-xs text-gray-600">Elegido: <b x-text="admin.cuota.nombre"></b></p>
                        </div>
                    </template>
                </div>
            </template>

            <label class="mt-4 block text-xs text-gray-600">Límite en GB (vacío = sin límite)
                <input type="number" min="0" step="0.5" x-model="admin.cuota.limite_gb" class="mt-1 block w-full rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
            </label>
            <label x-show="admin.cuota.ambito === 'modulo'" class="mt-3 block text-xs text-gray-600">Al llegar al límite
                <select x-model="admin.cuota.modo" class="mt-1 block w-full rounded-lg border-stone-300 text-sm focus:border-stone-500 focus:ring-stone-300">
                    <option value="aviso">Solo avisar (no detiene al módulo)</option><option value="bloqueo">No dejar subir más</option>
                </select>
            </label>

            <p x-show="admin.cuota.error" class="mt-3 text-sm text-red-600" x-text="admin.cuota.error"></p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="dialogo = null" class="rounded-lg px-4 py-2 text-sm text-gray-600 hover:bg-stone-100">Cancelar</button>
                <button type="submit" :disabled="ocupado || (admin.cuota.ambito !== 'general' && !admin.cuota.ambito_id)" class="rounded-lg bg-stone-800 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700 disabled:opacity-50">Guardar</button>
            </div>
        </form>
    </template>
</div>
