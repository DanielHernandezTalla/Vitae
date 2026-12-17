{{--
    Apartados de una cuenta de efectivo, banco o inversión a la vista (docs/spec.md, "Rediseño móvil"). Disponible arriba,
    cada apartado debajo; tocar uno abre su hoja para apartar, regresar, renombrar o borrar. El saldo nunca cambia.
    Lógica: resources/js/vitae/apartados.js (apartadosApp). Recibe $cuenta y $apartados (Apartados::json).
--}}
@php $iconos = \Modules\Finanzas\Services\Apartados::ICONOS; @endphp

<div x-data="apartadosApp(@js($apartados), @js(['crear' => route('finanzas.apartados.store', $cuenta), 'base' => url('/finanzas/apartados')]))">
    <section class="v-tarjeta max-lg:!bg-transparent max-lg:!p-0" aria-label="Apartados">
        <div class="mb-3 flex items-center justify-between gap-3 max-lg:v-seccion max-lg:!mb-0">
            <h2 class="v-etiqueta m-0 max-lg:!text-xl">Apartados</h2>
            <span class="v-secundario cifra" x-show="ap.apartado" x-text="dinero(ap.apartado) + ' separados'"></span>
        </div>

        <div class="h-1.5 overflow-hidden rounded-full bg-soft max-lg:mb-2.5 max-lg:mx-1 flex gap-0.5" x-show="ap.apartado > 0 && ap.saldo > 0" aria-hidden="true">
            <span class="rounded-full bg-azul" :style="`flex: ${Math.max(ap.disponible, 0)} 1 0`"></span>
            <template x-for="(a, i) in ap.lista" :key="a.id">
                <span class="rounded-full bg-azul" :style="`flex: ${a.monto} 1 0; opacity: ${[0.55, 0.35, 0.22, 0.45][i % 4]}`"></span>
            </template>
        </div>

        <ul class="v-lista m-0 list-none p-0 lg:!rounded-xl lg:!bg-transparent">
            <li class="v-fila">
                <span class="v-teja !bg-azul"><x-lucide-wallet class="h-[18px] w-[18px]" /></span>
                <span class="min-w-0 flex-1">Disponible</span>
                <span class="cifra" :class="ap.disponible < 0 && 'text-loss'" x-text="dinero(ap.disponible)"></span>
            </li>
            <template x-for="a in ap.lista" :key="a.id">
                <li>
                    <button type="button" class="v-fila w-full text-left" @click="abrir(a)">
                        <span class="v-teja !bg-[#8E8E93]">
                            @foreach ($iconos as $i)
                                <x-dynamic-component :component="'lucide-' . $i" class="h-[18px] w-[18px]" x-show="a.icono === '{{ $i }}'" />
                            @endforeach
                        </span>
                        <span class="min-w-0 flex-1 truncate" x-text="a.nombre"></span>
                        <span class="cifra" x-text="dinero(a.monto)"></span>
                        <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-muted" />
                    </button>
                </li>
            </template>
            <li>
                <button type="button" class="v-fila w-full text-left text-azul" @click="nuevo()">
                    <span class="grid h-[30px] w-[30px] place-items-center"><x-lucide-plus class="h-5 w-5" /></span>
                    <span class="flex-1">Nuevo apartado</span>
                </button>
            </li>
        </ul>
        <p class="v-secundario m-0 mt-2 px-4 lg:px-0" x-show="!ap.lista.length">Separa dinero para algo (vacaciones, un fondo) sin moverlo de la cuenta.</p>
    </section>

    <x-bottom-sheet nombre="apartado" titulo="Apartado">
        <template x-if="form">
            <form @submit.prevent="guardar()" class="space-y-5">
                <template x-if="form.modo === 'nuevo' || form.modo === 'editar'">
                    <div class="space-y-5">
                        <div>
                            <label for="apartado-nombre" class="mb-1.5 block text-sm font-bold text-ink">Nombre</label>
                            <input id="apartado-nombre" x-model="form.nombre" maxlength="60" required class="v-campo" placeholder="Ej. Vacaciones">
                        </div>
                        <div>
                            <span class="mb-1.5 block text-sm font-bold text-ink">Ícono</span>
                            <div class="grid grid-cols-5 gap-2">
                                @foreach ($iconos as $i)
                                    <button type="button" @click="form.icono = '{{ $i }}'" :aria-pressed="form.icono === '{{ $i }}'" aria-label="{{ $i }}"
                                        class="grid h-11 place-items-center rounded-xl border transition-colors"
                                        :class="form.icono === '{{ $i }}' ? 'border-azul bg-azul/10 text-azul' : 'border-soft text-muted'">
                                        <x-dynamic-component :component="'lucide-' . $i" class="h-5 w-5" />
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </template>

                <template x-if="form.modo !== 'editar'">
                    <div class="space-y-3">
                        <div class="v-selector" x-show="form.modo !== 'nuevo'" role="tablist">
                            <button type="button" role="tab" :aria-selected="form.modo === 'apartar'" @click="form.modo = 'apartar'">Apartar</button>
                            <button type="button" role="tab" :aria-selected="form.modo === 'regresar'" @click="form.modo = 'regresar'">Regresar</button>
                        </div>
                        <div>
                            <label for="apartado-monto" class="mb-1.5 block text-sm font-bold text-ink" x-text="form.modo === 'regresar' ? '¿Cuánto regresas al disponible?' : (form.modo === 'nuevo' ? '¿Cuánto apartas? (opcional)' : '¿Cuánto más apartas?')"></label>
                            <input id="apartado-monto" x-model="form.monto" inputmode="decimal" class="v-campo cifra !text-2xl" placeholder="0.00" :required="form.modo !== 'nuevo'">
                            <p class="m-0 mt-1.5 text-[13px]" :class="excede ? 'text-loss' : 'text-muted'" x-text="ayuda"></p>
                        </div>
                    </div>
                </template>

                <div class="flex gap-2">
                    <button type="submit" class="v-btn-secundario flex-1" :disabled="guardando || excede" x-text="boton"></button>
                    <button type="button" x-show="form.id && form.modo !== 'editar'" class="v-btn-suave" @click="form.modo = 'editar'">
                        <x-lucide-pencil class="h-5 w-5" /><span class="sr-only">Renombrar</span>
                    </button>
                    <button type="button" x-show="form.id" class="v-btn-suave" :class="confirmando && '!border-loss !text-loss'" @click="borrar()">
                        <x-lucide-trash-2 class="h-5 w-5" /><span x-text="confirmando ? '¿Borrar?' : ''"></span><span class="sr-only">Borrar</span>
                    </button>
                </div>
            </form>
        </template>
    </x-bottom-sheet>
</div>
