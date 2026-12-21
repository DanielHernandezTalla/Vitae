{{--
    Hoja "Repartir <fuente>": la propuesta de un ingreso con una casilla por destino. Aprobar hace los movimientos de
    los destinos marcados (formulario POST con reglas[]); sin ninguno marcado solo lo da por repartido. "Ahora no" lo
    deja en Por repartir. En vista previa (prueba) solo muestra cómo se propondrá, sin mover nada.
    Abrir: window.dispatchEvent(new CustomEvent('ingresos:repartir', { detail: <Reparto::pendienteJson> + { prueba } }))
--}}
<div x-data="{
        r: null,
        quita: {},
        get elegidas() { return this.r ? this.r.lineas.filter((l) => !this.quita[l.id] && l.activa) : [] },
        get usado() { return this.elegidas.reduce((s, l) => s + l.monto, 0) },
        get queda() { return this.r ? this.r.monto - this.usado : 0 },
        get mal() { return this.queda < 0 && !this.r.prueba },
        abrir(r) { this.r = r; this.quita = Object.fromEntries(r.lineas.filter((l) => !l.activa).map((l) => [l.id, true])); window.abrirHoja('repartir') },
    }" @ingresos:repartir.window="abrir($event.detail)">
    <x-bottom-sheet nombre="repartir" titulo="Repartir">
        <template x-if="r">
            <form method="POST" :action="r.url" class="space-y-3.5">
                @csrf
                <div class="text-center">
                    <h2 class="m-0 text-[17px] font-semibold" x-text="'Repartir ' + r.fuente"></h2>
                    <p class="cifra m-0 mt-1 text-[40px] font-semibold leading-tight tracking-tight" x-text="dinero(r.monto)"></p>
                    <span class="v-secundario" x-text="r.prueba ? 'Vista previa: así te lo propondré cada vez' : 'Entró a ' + r.cuenta + ' ' + r.cuando"></span>
                </div>

                <ul class="v-lista v-lista-teja">
                    <template x-for="l in r.lineas" :key="l.id">
                        <li>
                            <button type="button" class="v-fila min-h-[62px]" :aria-pressed="!quita[l.id]" :disabled="!l.activa"
                                @click="quita = { ...quita, [l.id]: !quita[l.id] }">
                                <span class="v-teja text-white" :style="`background: ${l.color}`" :class="quita[l.id] && 'opacity-45'">
                                    <x-lucide-piggy-bank class="h-[18px] w-[18px]" x-show="l.clave.startsWith('ap:')" />
                                    <x-lucide-arrow-left-right class="h-[18px] w-[18px]" x-show="!l.clave.startsWith('ap:')" />
                                </span>
                                <span class="min-w-0 flex-1 text-left" :class="quita[l.id] && 'opacity-45'">
                                    <span class="block truncate" x-text="l.nombre"></span>
                                    <span class="v-secundario block truncate" x-text="l.kind === 'percent' ? l.valor + ' · ' + l.sub : l.sub"></span>
                                </span>
                                <span class="cifra" :class="quita[l.id] && 'opacity-45'" x-text="dinero(l.monto)"></span>
                                <span class="v-casilla" :class="!quita[l.id] && 'v-casilla-hecha'"><x-lucide-check class="h-3.5 w-3.5" stroke-width="2.6" /></span>
                            </button>
                            <template x-if="!quita[l.id] && l.activa && !r.prueba"><input type="hidden" name="reglas[]" :value="l.id"></template>
                        </li>
                    </template>
                </ul>

                <ul class="v-lista">
                    <li class="v-fila">
                        <span class="flex-1" x-text="'Se queda en ' + r.cuenta"></span>
                        <span class="cifra font-semibold" :class="queda < 0 ? 'text-loss' : ''" x-text="dinero(queda)"></span>
                    </li>
                </ul>
                <p class="v-secundario m-0 text-center" :class="mal && '!text-loss'"
                    x-text="mal ? 'Repartes más de lo que entró. Quita algún destino.' : (elegidas.length ? 'Nada se mueve hasta que lo apruebes.' : 'Todo se queda en ' + r.cuenta + '.')"></p>

                <button type="button" x-show="r.prueba" class="v-btn-principal w-full" @click="window.cerrarHoja('repartir')">Entendido</button>
                <template x-if="!r.prueba">
                    <div class="space-y-2.5">
                        <button type="submit" class="v-btn-principal w-full" :disabled="mal" x-text="elegidas.length ? 'Aprobar reparto' : 'Listo'"></button>
                        <button type="button" class="v-liga mx-auto block" @click="window.cerrarHoja('repartir')">Ahora no, lo reparto después</button>
                    </div>
                </template>
            </form>
        </template>
    </x-bottom-sheet>
</div>
