{{--
    Buscador global de pantallas (Ctrl K / Cmd K o "/" desde cualquier pantalla; botón Buscar de la barra lateral y lupa del celular).
    - Busca con home.searchScreens: solo pantallas a las que el usuario tiene acceso.
    - Sin texto muestra tus favoritos (Alpine.store('favoritos')) y tus recientes (navegador).
    - La estrella de cada renglón la pone o la quita de favoritos. Cada pantalla abierta se guarda en recientes.
    - Se abre también con el evento de ventana 'buscador:abrir'.
--}}
@php
    // Pantalla actual, para "Recientes": la de la ruta o, en un detalle, la de URL más larga que lo contiene
    $actual = url()->current();
    $reciente = collect($modulos ?? [])->flatMap(fn ($m) => collect($m->categorias ?? [])->flatMap(fn ($c) => collect($c->typePermissions ?? [])
        ->filter(fn ($p) => $p->route_name && Route::has($p->route_name))
        ->map(fn ($p) => ['id' => (int) $p->id, 'nombre' => $p->name, 'icono' => $p->icon, 'url' => route($p->route_name), 'modulo' => $m->name])))
        ->filter(fn ($p) => $p['url'] === $actual || str_starts_with($actual, $p['url'] . '/'))
        ->sortByDesc(fn ($p) => strlen($p['url']))->first();
@endphp

<div
    class="v-admin"
    x-data="buscadorGsk({
        url: @js(route('home.searchScreens')),
        reciente: @js($reciente),
        usuario: @js(Auth::id()),
    })"
    @keydown.window="atajo($event)"
    @buscador:abrir.window="abrir()"
>
    <div
        x-show="abierto"
        x-cloak
        x-transition.opacity.duration.150ms
        class="fixed inset-0 z-[70] flex items-start justify-center bg-gray-900/60 px-4 pt-[12vh]"
        @click.self="cerrar()"
        role="dialog"
        aria-modal="true"
        aria-label="Buscar pantalla"
    >
        <div
            x-show="abierto"
            x-transition.scale.95.origin.top.duration.150ms
            class="w-full max-w-xl overflow-hidden rounded-[20px] bg-white shadow-2xl"
            @keydown.arrow-down.prevent="mover(1)"
            @keydown.arrow-up.prevent="mover(-1)"
            @keydown.enter.prevent="entrar()"
            @keydown.escape.prevent.stop="cerrar()"
        >
            {{-- Campo --}}
            <div class="flex items-center gap-3 border-b border-gray-100 px-4">
                <i class="bi bi-search text-gray-400"></i>
                <input
                    x-ref="campo"
                    type="text"
                    x-model="query"
                    @input.debounce.200ms="buscar()"
                    placeholder="Ir a cualquier pantalla…"
                    autocomplete="off"
                    class="h-14 w-full border-0 bg-transparent p-0 text-base text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-0"
                >
                <span x-show="cargando" class="block h-4 w-4 shrink-0 animate-spin rounded-full border-2 border-indigo-500 border-t-transparent"></span>
                <kbd class="shrink-0 rounded-md border border-gray-200 bg-gray-50 px-1.5 py-0.5 font-sans text-[11px] font-medium text-gray-500">Esc</kbd>
            </div>

            {{-- Resultados --}}
            <div class="max-h-[55vh] overflow-y-auto p-2" x-ref="lista">
                <template x-for="(g, gi) in grupos" :key="g.titulo">
                    <div>
                        <p class="m-0 flex items-center gap-2 px-2.5 pb-1 pt-2 text-[13px] font-medium text-gray-500">
                            <i :class="g.icono"></i><span x-text="g.titulo"></span>
                        </p>
                        <template x-for="p in g.items" :key="g.titulo + p.id">
                            <div class="flex items-center rounded-xl pr-1 transition-colors" :class="p._i === activo && 'bg-soft/70'"
                                :data-i="p._i" @mouseenter="activo = p._i">
                                <a :href="p.url" :target="p.target || '_self'" class="flex min-w-0 flex-1 items-center gap-3 px-2.5 py-2 text-ink no-underline">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-soft text-azul"><i :class="ico(p.icon)"></i></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-[15px]" x-text="p.name"></span>
                                        <span class="block truncate text-[13px] text-muted" x-text="[p.modulo, p.categoria].filter(Boolean).join(' · ')"></span>
                                    </span>
                                </a>
                                <button type="button" @click="$store.favoritos.alternar(p)" class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-sm text-muted hover:text-ink"
                                    :title="$store.favoritos.tiene(p.id) ? 'Quitar de favoritos' : 'Agregar a favoritos'" :aria-pressed="$store.favoritos.tiene(p.id)">
                                    <i class="bi" :class="$store.favoritos.tiene(p.id) ? 'bi-star-fill text-azul' : 'bi-star'"></i>
                                    <span class="sr-only">Favorito</span>
                                </button>
                            </div>
                        </template>
                    </div>
                </template>

                <p class="m-0 px-3 py-8 text-center text-sm text-gray-500" x-show="query.trim().length >= 2 && !cargando && !resultados.length">
                    Sin pantallas con “<span class="font-medium text-gray-700" x-text="query.trim()"></span>”
                </p>
                <p class="m-0 px-3 py-8 text-center text-sm text-gray-500" x-show="query.trim().length < 2 && !grupos.length">
                    Escribe el nombre de una pantalla, reporte o catálogo.
                </p>
            </div>

            <div class="flex items-center gap-4 border-t border-gray-100 bg-gray-50 px-4 py-2 text-[11px] text-gray-500 max-sm:hidden">
                <span><kbd class="rounded border border-gray-200 bg-white px-1">↑</kbd> <kbd class="rounded border border-gray-200 bg-white px-1">↓</kbd> moverte</span>
                <span><kbd class="rounded border border-gray-200 bg-white px-1">Enter</kbd> abrir</span>
                <span class="ml-auto">Solo ves las pantallas a las que tienes acceso</span>
            </div>
        </div>
    </div>
</div>

@once
    <script>
        function buscadorGsk({ url, reciente, usuario }) {
            return {
                abierto: false,
                query: '',
                cargando: false,
                resultados: [],
                recientes: [],
                activo: 0,
                peticion: null,

                // Sin texto: favoritos y recientes; con texto: resultados del servidor. Cada ítem lleva su
                // posición (_i) para moverse con las flechas por toda la lista.
                get grupos() {
                    let i = 0;
                    const marcar = items => items.map(p => ({ ...p, _i: i++ }));
                    if (this.query.trim().length >= 2) {
                        return this.resultados.length ? [{ titulo: 'Pantallas', icono: 'bi bi-window', items: marcar(this.resultados) }] : [];
                    }
                    const favoritos = (window.Alpine.store('favoritos')?.lista || []).slice(0, 8);
                    const ids = new Set(favoritos.map(f => f.id));
                    const recientes = this.recientes.filter(r => !ids.has(r.id)).slice(0, 6);
                    const grupos = [];
                    if (favoritos.length) grupos.push({ titulo: 'Favoritos', icono: 'bi bi-star-fill', items: marcar(favoritos) });
                    if (recientes.length) grupos.push({ titulo: 'Recientes', icono: 'bi bi-clock-history', items: marcar(recientes) });
                    return grupos;
                },
                // Guarda la pantalla abierta (hasta 8, en este navegador)
                init() {
                    if (!reciente) return;
                    try {
                        const antes = JSON.parse(localStorage.getItem('gsk:recientes:' + usuario) || '[]') || [];
                        localStorage.setItem('gsk:recientes:' + usuario, JSON.stringify([{ ...reciente, t: Date.now() }, ...antes.filter(r => r.id !== reciente.id)].slice(0, 8)));
                    } catch (e) {}
                },

                get planos() { return this.grupos.flatMap(g => g.items); },

                atajo(e) {
                    const escribiendo = ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) || e.target.isContentEditable;
                    const ctrlK = e.key?.toLowerCase() === 'k' && (e.ctrlKey || e.metaKey);
                    if (!ctrlK && !(e.key === '/' && !escribiendo)) return;
                    e.preventDefault();
                    this.abierto ? this.cerrar() : this.abrir();
                },

                abrir() {
                    // Mismo formato que los favoritos
                    try {
                        this.recientes = (JSON.parse(localStorage.getItem('gsk:recientes:' + usuario) || '[]') || [])
                            .map(r => ({ id: r.id, name: r.nombre, icon: r.icono, url: r.url, modulo: r.modulo }));
                    } catch (e) { this.recientes = []; }
                    window.Alpine.store('favoritos')?.cargar();
                    this.abierto = true;
                    this.activo = 0;
                    // Después de que la transición lo muestra (antes el campo sigue oculto y no toma el foco)
                    setTimeout(() => { this.$refs.campo.focus(); this.$refs.campo.select(); }, 40);
                },

                cerrar() {
                    this.abierto = false;
                    this.peticion?.abort();
                },

                async buscar() {
                    const q = this.query.trim();
                    this.activo = 0;
                    this.peticion?.abort();
                    if (q.length < 2) { this.resultados = []; this.cargando = false; return; }
                    this.peticion = new AbortController();
                    this.cargando = true;
                    try {
                        const r = await fetch(url + '?q=' + encodeURIComponent(q), {
                            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            signal: this.peticion.signal,
                        });
                        this.resultados = r.ok ? await r.json() : [];
                        this.cargando = false;
                    } catch (e) {
                        if (e.name !== 'AbortError') { this.resultados = []; this.cargando = false; }
                    }
                },

                mover(paso) {
                    const n = this.planos.length;
                    if (!n) return;
                    this.activo = (this.activo + paso + n) % n;
                    this.$nextTick(() => this.$refs.lista.querySelector(`[data-i="${this.activo}"]`)?.scrollIntoView({ block: 'nearest' }));
                },

                entrar() {
                    const p = this.planos[this.activo];
                    if (!p) return;
                    if (p.target === '_blank') window.open(p.url, '_blank', 'noopener');
                    else window.location.href = p.url;
                    this.cerrar();
                },

                ico(i) { i = (i || '').trim(); return !i ? 'bi bi-file-earmark' : (i.startsWith('bi ') ? i : 'bi ' + i); },
            };
        }
    </script>
@endonce
