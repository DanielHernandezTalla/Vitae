{{--
    Detalle de una meta: porcentaje grande, barra y de dónde sale el avance; en las de "a mano", − y +1; sus pasos para
    palomear, agregar o borrar. Cada acción es un formulario (sirve sin JS) que Alpine manda con api() y pinta la
    respuesta sin recargar. Recibe $m (Metas::json) y $opciones (para la hoja de editar).
--}}
<x-vitae-layout :titulo="$m['nombre']" seccion="metas" subtitulo="Tu meta y cuánto llevas"
    :botones="[['name' => 'Editar meta', 'icon' => 'pencil', 'href' => '#editar', 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'metas:editar\', { detail: ' . json_encode($m['editar'], JSON_HEX_APOS | JSON_HEX_QUOT) . ' }))']]">
    <div class="mx-auto max-w-3xl" x-data="{
            m: @js($m),
            nuevo: '',
            ocupado: false,
            async mandar(url, metodo, cuerpo) {
                if (this.ocupado) return;
                this.ocupado = true;
                try {
                    const r = await window.api(url, metodo, cuerpo);
                    this.m = r.meta;
                    window.aviso(r.mensaje);
                    return true;
                } catch (e) {
                    window.aviso(e.message);
                } finally {
                    this.ocupado = false;
                }
            },
            async agregar() {
                if (!this.nuevo.trim()) return;
                if (await this.mandar('{{ route('metas.pasos.store', $m['id']) }}', 'POST', { title: this.nuevo })) this.nuevo = '';
            },
        }">
        <section class="v-tarjeta">
            <div class="flex items-center gap-3">
                <span class="v-teja bg-azul/15 text-base" x-text="m.icono">{{ $m['icono'] }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate" x-text="m.nombre">{{ $m['nombre'] }}</span>
                    <span class="v-secundario block" :class="m.atrasada && '!text-loss'" x-text="m.fecha ?? 'Sin fecha'">{{ $m['fecha'] ?? 'Sin fecha' }}</span>
                </span>
            </div>
            <p class="cifra m-0 mt-4 text-[40px] font-semibold leading-none tracking-tight" :class="m.logrado && 'text-gain'"><span x-text="m.pct">{{ $m['pct'] }}</span>%</p>
            <span class="v-avance mb-2 mt-3 block"><span :class="m.logrado ? '!bg-gain' : '!bg-azul'" :style="`width: ${m.pct}%`" style="width: {{ $m['pct'] }}%"></span></span>
            <span class="v-secundario block" x-text="m.sub">{{ $m['sub'] }}</span>
            <p class="m-0 mt-2 text-[15px] font-semibold text-gain" x-show="m.logrado" @unless ($m['logrado']) x-cloak @endunless>¡Lo lograste!</p>

            @if ($m['tipo'] === 'count')
                <div class="mt-4 flex gap-3">
                    <form method="POST" action="{{ route('metas.sumar', $m['id']) }}" @submit.prevent="mandar($el.action, 'POST', { cambio: -1 })">
                        @csrf
                        <input type="hidden" name="cambio" value="-1">
                        <button type="submit" class="v-btn-secundario !min-h-[44px] !px-5" :disabled="ocupado || m.actual < 1" aria-label="Quitar uno"><x-lucide-minus class="h-5 w-5" /></button>
                    </form>
                    <form method="POST" action="{{ route('metas.sumar', $m['id']) }}" class="flex-1" @submit.prevent="mandar($el.action, 'POST', { cambio: 1 })">
                        @csrf
                        <input type="hidden" name="cambio" value="1">
                        <button type="submit" class="v-btn-principal w-full" :disabled="ocupado">Sumar uno</button>
                    </form>
                </div>
            @endif
        </section>

        <div class="v-seccion">
            <h2>Pasos</h2>
            <span class="v-secundario cifra" x-show="m.pasos.length" x-text="m.pasos.filter((p) => p.hecho).length + ' de ' + m.pasos.length"></span>
        </div>
        <ul class="v-lista">
            <template x-for="p in m.pasos" :key="p.id">
                <li class="flex items-center">
                    <button type="button" class="v-fila min-w-0 flex-1" :aria-pressed="p.hecho"
                        @click="p.hecho = !p.hecho; mandar(`{{ url('/metas/' . $m['id'] . '/pasos') }}/${p.id}`, 'PATCH')">
                        <span class="v-casilla" :class="p.hecho && 'v-casilla-hecha'"><x-lucide-check class="h-3.5 w-3.5" stroke-width="2.6" /></span>
                        <span class="min-w-0 flex-1 break-words text-left" :class="p.hecho && 'text-muted line-through'" x-text="p.titulo"></span>
                    </button>
                    <button type="button" class="grid h-11 w-11 shrink-0 place-items-center text-muted" :aria-label="'Borrar el paso ' + p.titulo"
                        @click="mandar(`{{ url('/metas/' . $m['id'] . '/pasos') }}/${p.id}`, 'DELETE')"><x-lucide-x class="h-4 w-4" /></button>
                </li>
            </template>
            <li>
                <form method="POST" action="{{ route('metas.pasos.store', $m['id']) }}" class="v-fila" @submit.prevent="agregar()">
                    @csrf
                    <x-lucide-plus class="h-5 w-5 shrink-0 text-azul" />
                    <label for="paso-nuevo" class="sr-only">Agregar paso</label>
                    <input id="paso-nuevo" name="title" x-model="nuevo" maxlength="200" autocomplete="off"
                        class="min-h-[38px] min-w-0 flex-1 border-0 bg-transparent p-0 text-[17px] text-ink placeholder:text-azul focus:ring-0" placeholder="Agregar paso">
                    <button type="submit" x-show="nuevo.trim()" x-cloak :disabled="ocupado" class="min-h-[38px] px-1 text-[15px] font-medium text-azul">Agregar</button>
                </form>
            </li>
        </ul>
        @if ($m['tipo'] !== 'steps')
            <p class="v-secundario m-0 mt-2.5 px-4">Los pasos son opcionales: te ayudan a ver qué sigue, pero esta meta avanza {{ ['count' => 'cuando le sumas', 'pocket' => 'con tu apartado', 'habit' => 'con tu rutina'][$m['tipo']] }}.</p>
        @endif

        @include('metas::partials.hoja-meta')
    </div>
</x-vitae-layout>
