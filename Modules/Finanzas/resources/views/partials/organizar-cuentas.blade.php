{{--
    Organizar las cuentas (celular): orden de la pila de Finanzas con flechas y el ojo para ocultarla de ahí. Las ocultas
    siguen contando en el patrimonio. Cada cambio se guarda al momento; si falla, se revierte con aviso. Recibe $orden.
--}}
<div x-data="organizarCuentas(@js($orden), @js(['orden' => route('finanzas.cuentas.orden'), 'base' => url('/finanzas/cuentas')]), @js(request()->boolean('organizar')))"
    class="mb-4 lg:hidden">
    <div class="flex justify-end" x-show="!activo">
        <button type="button" class="v-liga" @click="activo = true">Organizar</button>
    </div>
    <template x-if="activo">
        <div>
            <div class="v-seccion !mt-0">
                <h2>Orden en Finanzas</h2>
                <button type="button" class="v-liga" @click="activo = false">Listo</button>
            </div>
            <p class="v-secundario m-0 mb-2.5 px-4">Las ocultas no salen en la pila, pero siguen contando en tu patrimonio.</p>
            <ul class="v-lista">
                <template x-for="(c, i) in cuentas" :key="c.id">
                    <li class="v-fila !pr-2">
                        <span class="h-8 w-1.5 shrink-0 rounded-full" :style="`background: ${c.color ?? '#8E8E93'}`"></span>
                        <span class="min-w-0 flex-1" :class="c.oculta && 'opacity-45'">
                            <span class="block truncate" x-text="c.nombre"></span>
                            <span class="v-secundario block truncate" x-text="c.oculta ? 'Oculta' : c.tipo"></span>
                        </span>
                        <button type="button" class="grid h-10 w-10 place-items-center rounded-full text-azul disabled:opacity-30" :disabled="i === 0" @click="mover(i, -1)">
                            <x-lucide-arrow-up class="h-5 w-5" /><span class="sr-only" x-text="'Subir ' + c.nombre"></span>
                        </button>
                        <button type="button" class="grid h-10 w-10 place-items-center rounded-full text-azul disabled:opacity-30" :disabled="i === cuentas.length - 1" @click="mover(i, 1)">
                            <x-lucide-arrow-down class="h-5 w-5" /><span class="sr-only" x-text="'Bajar ' + c.nombre"></span>
                        </button>
                        <button type="button" class="grid h-10 w-10 place-items-center rounded-full" :class="c.oculta ? 'text-muted' : 'text-azul'" @click="ocultar(c)" :aria-pressed="!c.oculta">
                            <x-lucide-eye class="h-5 w-5" x-show="!c.oculta" /><x-lucide-eye-off class="h-5 w-5" x-show="c.oculta" />
                            <span class="sr-only" x-text="(c.oculta ? 'Mostrar ' : 'Ocultar ') + c.nombre"></span>
                        </button>
                    </li>
                </template>
            </ul>
        </div>
    </template>
</div>
