{{--
    Modal de afiliaciones (usuario ↔ sistema externo con su serie/id en ese sistema).
    Uno solo para toda la página: se abre con
        $dispatch('abrir-afiliaciones', { id: <user id>, nombre: '<nombre>' })
    y trabaja contra UserController@afiliaciones / @destroyAfiliaciones (respuestas JSON).
    Las afiliaciones de cada usuario viven en Alpine.store('afiliaciones') para que el contador
    del botón de cada fila se actualice sin recargar.
    Variables: $sistemas (id, name, db_name), $afiliaciones (agrupadas por user_id).
--}}
@php
    $porUsuario = $afiliaciones->map(fn ($lista) => $lista->map(fn ($a) => [
        'system_id' => (string) $a->system_id,
        'name' => $a->name,
        'db_name' => $a->db_name,
        'serie_filial' => $a->serie_filial,
    ])->values());
@endphp

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('afiliaciones', {
            porUsuario: @js((object) $porUsuario->all()),
            de(id) {
                return this.porUsuario[id] || [];
            },
        });

        Alpine.data('modalAfiliaciones', () => ({
            abierto: false,
            usuario: { id: null, nombre: '' },
            sistemas: @js($sistemas->map(fn ($s) => ['id' => (string) $s->id, 'name' => $s->name, 'db_name' => $s->db_name])->values()),
            urlAgregar: @js(route('datos.users.afiliaciones', '__ID__')),
            urlEliminar: @js(route('datos.users.destroyAfiliaciones', '__ID__')),
            form: { sitema_id: '', serie_filial: '' },
            errores: {},
            guardando: false,
            confirmando: null, // system_id que espera confirmación para eliminar
            eliminando: null,

            get lista() {
                return this.$store.afiliaciones.de(this.usuario.id);
            },
            yaAfiliado(sistemaId) {
                return this.lista.some(a => a.system_id === sistemaId);
            },

            abrir({ id, nombre }) {
                this.usuario = { id, nombre };
                this.form = { sitema_id: '', serie_filial: '' };
                this.errores = {};
                this.confirmando = null;
                this.abierto = true;
                this.$nextTick(() => this.$refs.sistema?.focus());
            },
            cerrar() {
                if (this.guardando || this.eliminando) return;
                this.abierto = false;
            },

            async enviar(url, datos) {
                const cuerpo = new FormData();
                Object.entries(datos).forEach(([k, v]) => cuerpo.append(k, v));
                const resp = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: cuerpo,
                });
                const json = await resp.json().catch(() => ({}));
                return { ok: resp.ok, status: resp.status, json };
            },

            async agregar() {
                this.errores = {};
                if (!this.form.sitema_id) this.errores.sitema_id = 'Selecciona un sistema.';
                if (!this.form.serie_filial.trim()) this.errores.serie_filial = 'La serie filial es obligatoria.';
                if (Object.keys(this.errores).length) return;

                this.guardando = true;
                try {
                    const r = await this.enviar(this.urlAgregar.replace('__ID__', this.usuario.id), this.form);
                    if (r.ok) {
                        const store = this.$store.afiliaciones;
                        store.porUsuario[this.usuario.id] = [...this.lista, r.json.afiliacion]
                            .sort((a, b) => a.name.localeCompare(b.name));
                        this.form = { sitema_id: '', serie_filial: '' };
                        showAlert('success', r.json.message || 'Afiliación agregada.');
                    } else if (r.status === 422 && r.json.errors) {
                        Object.entries(r.json.errors).forEach(([campo, msgs]) => this.errores[campo] = msgs[0]);
                    } else {
                        showAlert('error', r.json.message || 'No se pudo guardar la afiliación.');
                    }
                } catch (e) {
                    showAlert('error', 'No se pudo conectar con el servidor.');
                } finally {
                    this.guardando = false;
                }
            },

            async eliminar(sistemaId) {
                this.eliminando = sistemaId;
                try {
                    const r = await this.enviar(this.urlEliminar.replace('__ID__', this.usuario.id), {
                        _method: 'DELETE',
                        IdAfiliacion: sistemaId,
                    });
                    // 404: ya no existía; se quita de la lista igual
                    if (r.ok || r.status === 404) {
                        this.$store.afiliaciones.porUsuario[this.usuario.id] = this.lista.filter(a => a.system_id !== sistemaId);
                        showAlert(r.ok ? 'success' : 'warning', r.json.message || 'Afiliación eliminada.');
                    } else {
                        showAlert('error', r.json.message || 'No se pudo eliminar la afiliación.');
                    }
                } catch (e) {
                    showAlert('error', 'No se pudo conectar con el servidor.');
                } finally {
                    this.eliminando = null;
                    this.confirmando = null;
                }
            },
        }));
    });
</script>

<div
    x-data="modalAfiliaciones"
    @abrir-afiliaciones.window="abrir($event.detail)"
    @keydown.escape.window="abierto && cerrar()"
>
    <div
        x-show="abierto"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/75 p-4 sm:items-center"
        @click.self="cerrar()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="titulo-afiliaciones"
    >
        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-transparent shadow-2xl ring-1 ring-black/5" x-show="abierto" x-transition>
            {{-- Encabezado (mismos toques que x-modal-ajax: círculos y línea de acento índigo → Kowi) --}}
            <div class="relative overflow-hidden bg-gradient-to-r from-indigo-600 to-blue-600 px-4 pb-4 pt-3">
                <span class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-white/10" aria-hidden="true"></span>
                <span class="pointer-events-none absolute -bottom-12 right-20 h-20 w-20 rounded-full bg-white/10" aria-hidden="true"></span>
                <span class="absolute inset-x-0 bottom-0 h-1 bg-gradient-to-r from-indigo-300/70 via-blue-200/60 to-kowi-400" aria-hidden="true"></span>

                <div class="relative flex items-center gap-3 pr-8 text-white">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/20 shadow-sm ring-1 ring-white/30">
                        <i class="bi bi-diagram-3"></i>
                    </span>
                    <div class="min-w-0">
                        <h5 id="titulo-afiliaciones" class="m-0 text-lg font-semibold">Afiliaciones</h5>
                        <p class="m-0 truncate text-xs text-indigo-100" x-text="usuario.nombre"></p>
                    </div>
                </div>
            </div>

            <div class="space-y-5 p-4 bg-white">
                <p class="m-0 text-xs text-gray-500">
                    Relaciona al usuario con otros sistemas guardando su serie o id en cada uno.
                </p>

                {{-- Afiliaciones actuales --}}
                <section>
                    <h6 class="mb-2 flex items-center justify-between text-xs font-semibold uppercase tracking-wide text-gray-500">
                        Sistemas afiliados
                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-600" x-text="lista.length"></span>
                    </h6>

                    <template x-if="!lista.length">
                        <div class="flex flex-col items-center gap-1.5 rounded-xl border border-dashed border-gray-300 px-4 py-6 text-center">
                            <i class="bi bi-diagram-3 text-2xl text-gray-300"></i>
                            <p class="m-0 text-sm font-medium text-gray-600">Sin afiliaciones</p>
                            <p class="m-0 text-xs text-gray-400">Agrega la primera con el formulario de abajo.</p>
                        </div>
                    </template>

                    <ul class="m-0 list-none space-y-2 p-0" x-show="lista.length">
                        <template x-for="a in lista" :key="a.system_id">
                            <li class="flex items-start gap-3 rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                                    <i class="bi bi-hdd-stack text-sm"></i>
                                </span>
                                <div class="min-w-0 flex-1 leading-tight">
                                    <p class="m-0 truncate text-sm font-semibold text-gray-800">
                                        <span x-text="a.name"></span>
                                        <span class="ml-1 text-[11px] font-normal text-gray-400" x-text="a.db_name"></span>
                                    </p>
                                    {{-- La serie puede ser una lista (p. ej. MultiShop): se muestra completa --}}
                                    <p class="m-0 mt-1 inline-block max-w-full break-words rounded-md border border-kowi-200 bg-kowi-50 px-2 py-0.5 font-mono text-xs font-semibold text-kowi-700"
                                        x-text="a.serie_filial"></p>
                                </div>

                                {{-- Eliminar con confirmación en la misma fila --}}
                                <div class="flex shrink-0 items-center gap-1">
                                    <template x-if="confirmando !== a.system_id">
                                        <button type="button" class="dsh-btn dsh-btn-danger" title="Eliminar afiliación"
                                            @click="confirmando = a.system_id">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </template>
                                    <template x-if="confirmando === a.system_id">
                                        <div class="flex items-center gap-1">
                                            <button type="button"
                                                class="inline-flex h-8 items-center gap-1 rounded-md bg-red-600 px-2.5 text-xs font-semibold text-white transition-colors hover:bg-red-700 disabled:opacity-60"
                                                :disabled="eliminando === a.system_id" @click="eliminar(a.system_id)">
                                                <i class="bi" :class="eliminando === a.system_id ? 'bi-arrow-repeat animate-spin' : 'bi-check-lg'"></i>
                                                Eliminar
                                            </button>
                                            <button type="button"
                                                class="inline-flex h-8 items-center rounded-md border border-gray-300 bg-white px-2 text-xs font-medium text-gray-600 hover:bg-gray-50"
                                                :disabled="eliminando === a.system_id" @click="confirmando = null" title="Cancelar">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </li>
                        </template>
                    </ul>
                </section>

                {{-- Agregar --}}
                <form class="m-0 rounded-xl border border-indigo-100 bg-indigo-50/40 p-3" @submit.prevent="agregar()">
                    <h6 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Agregar afiliación</h6>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="afiliacion-sistema" class="mb-0.5 block text-xs font-semibold text-gray-600">Sistema</label>
                            <select id="afiliacion-sistema" x-ref="sistema" x-model="form.sitema_id"
                                class="w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-700 focus:border-indigo-400 focus:outline-none focus:ring-1 focus:ring-indigo-200"
                                :class="errores.sitema_id ? 'border-red-400' : 'border-gray-300'">
                                <option value="">Selecciona un sistema</option>
                                <template x-for="s in sistemas" :key="s.id">
                                    <option :value="s.id" :disabled="yaAfiliado(s.id)"
                                        x-text="s.name + ' / ' + s.db_name + (yaAfiliado(s.id) ? ' (ya afiliado)' : '')"></option>
                                </template>
                            </select>
                            <p class="m-0 mt-1 text-xs text-red-600" x-show="errores.sitema_id" x-text="errores.sitema_id"></p>
                        </div>
                        <div>
                            <label for="afiliacion-serie" class="mb-0.5 block text-xs font-semibold text-gray-600">Serie filial</label>
                            <input id="afiliacion-serie" type="text" x-model="form.serie_filial" maxlength="100"
                                placeholder="Serie o id en ese sistema" autocomplete="off"
                                class="w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-700 focus:border-indigo-400 focus:outline-none focus:ring-1 focus:ring-indigo-200"
                                :class="errores.serie_filial ? 'border-red-400' : 'border-gray-300'">
                            <div class="mt-1 flex justify-between gap-2 text-xs">
                                <p class="m-0 text-red-600" x-text="errores.serie_filial || ''"></p>
                                <span class="shrink-0 text-gray-400" x-text="form.serie_filial.length + '/100'"></span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 flex justify-end">
                        <button type="submit" class="dsh-btn dsh-btn-primary disabled:opacity-60" :disabled="guardando">
                            <i class="bi" :class="guardando ? 'bi-arrow-repeat animate-spin' : 'bi-plus-lg'"></i>
                            Agregar
                        </button>
                    </div>
                </form>
            </div>

            <div class="flex justify-end border-t border-slate-100 bg-slate-50 px-4 py-3">
                <button type="button" class="dsh-btn dsh-btn-secondary" @click="cerrar()">
                    <i class="bi bi-x-lg"></i>
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
