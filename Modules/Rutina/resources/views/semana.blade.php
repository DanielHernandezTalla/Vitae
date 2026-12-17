{{--
    Rutina semanal: la tabla de tu hoja, pasos × L M M J V S D. Círculo dorado = hecho, vacío = sin marcar,
    gris tenue = no aplica ese día; hoy con anillo. Se puede corregir esta semana y la anterior, nunca un día futuro.
    Celular: un bloque a la vez (selector arriba) con desplazamiento lateral si hace falta. Escritorio: la hoja completa.
--}}
@php
    $iconos = ['morning' => 'sun', 'day' => 'glass-water', 'night' => 'moon', 'weekly' => 'calendar-check'];
    $rango = \App\Support\DiasSemana::rango($lunes);
@endphp

<x-vitae-layout titulo="Rutina semanal" seccion="rutina" :subtitulo="'Semana del ' . $rango">

    <div x-data="rutinaSemanaApp(@js($datos))" class="space-y-4">

        {{-- Navegación de semanas --}}
        {{-- Celular: flechas y rango (Diseño móvil) --}}
        <nav class="flex items-center justify-between lg:hidden" aria-label="Cambiar de semana">
            <a href="{{ route('rutina.semana', $anterior) }}" class="v-redondo"><x-lucide-chevron-left class="h-[21px] w-[21px]" /><span class="sr-only">Semana anterior</span></a>
            <span class="text-center">
                <span class="block text-[17px] font-semibold">{{ $rango }}</span>
                @if ($esActual)
                    <span class="v-secundario">Esta semana</span>
                @else
                    <a href="{{ route('rutina.semana') }}" class="v-liga !my-[-14px] !text-sm">Ir a esta semana</a>
                @endif
            </span>
            <a href="{{ route('rutina.semana', $siguiente) }}" class="v-redondo"><x-lucide-chevron-right class="h-[21px] w-[21px]" /><span class="sr-only">Semana siguiente</span></a>
        </nav>

        <nav class="hidden items-center gap-2 lg:flex" aria-label="Cambiar de semana">
            <a href="{{ route('rutina.semana', $anterior) }}" class="v-btn-suave !min-h-[44px] !px-3 no-underline">
                <x-lucide-chevron-left class="h-5 w-5" /><span class="sr-only sm:not-sr-only">Anterior</span>
            </a>
            @unless ($esActual)
                <a href="{{ route('rutina.semana') }}" class="v-btn-suave !min-h-[44px] !px-4 no-underline">Esta semana</a>
            @endunless
            <a href="{{ route('rutina.semana', $siguiente) }}" class="v-btn-suave !min-h-[44px] !px-3 no-underline">
                <span class="sr-only sm:not-sr-only">Siguiente</span><x-lucide-chevron-right class="h-5 w-5" />
            </a>
            <span class="flex-1"></span>
            <a href="{{ route('rutina.index') }}" class="v-btn-suave !min-h-[44px] !px-4 no-underline">
                <x-lucide-sun class="h-5 w-5" /> Hoy
            </a>
        </nav>

        {{-- Celular: un bloque a la vez --}}
        <div class="v-selector lg:hidden" role="tablist" aria-label="Bloque">
            <template x-for="b in bloques" :key="b.clave">
                <button type="button" role="tab" @click="bloqueMovil = b.clave" :aria-selected="bloqueMovil === b.clave"
                    x-text="b.nombre.replace('Durante el día', 'Día')"></button>
            </template>
        </div>

        <section class="v-tarjeta overflow-x-auto !p-0">
            <table class="w-full border-collapse lg:min-w-[360px]">
                <thead>
                    <tr>
                        <th class="sticky left-0 z-10 bg-surface px-4 py-3 text-left lg:px-6">
                            <span class="sr-only">Paso</span>
                        </th>
                        <template x-for="dia in dias" :key="dia.fecha">
                            <th class="w-[30px] px-0 py-3 text-center lg:w-14 lg:px-0.5" :class="dia.fecha === hoy && 'bg-gold/10'" :aria-label="dia.largo">
                                <span class="block text-xs font-extrabold uppercase text-muted lg:hidden" x-text="dia.inicial"></span>
                                <span class="hidden text-xs font-extrabold uppercase text-muted lg:block" x-text="dia.corto"></span>
                                <span class="mt-0.5 inline-flex h-6 min-w-[24px] items-center justify-center rounded-full px-1 text-sm font-bold"
                                    :class="dia.fecha === hoy ? 'bg-ink text-surface' : 'text-ink'" x-text="dia.numero"></span>
                            </th>
                        </template>
                    </tr>
                </thead>

                @foreach (\Modules\Rutina\Entities\Habit::BLOQUES as $clave => $nombre)
                    <tbody :class="bloqueMovil === @js($clave) ? '' : 'hidden lg:table-row-group'">
                        <tr>
                            <th colspan="8" class="border-t border-soft px-4 pb-2 pt-4 text-left lg:px-6">
                                <span class="v-etiqueta">
                                    <x-dynamic-component :component="'lucide-' . $iconos[$clave]" class="h-4 w-4 max-lg:hidden" />
                                    {{ $nombre }}
                                </span>
                            </th>
                        </tr>
                        <template x-for="p in pasosDe(@js($clave))" :key="p.id">
                            <tr class="hover:bg-canvas/50">
                                <th scope="row" class="sticky left-0 z-10 max-w-[150px] bg-surface px-4 py-1.5 max-lg:max-w-[104px] max-lg:pl-4 max-lg:pr-1 text-left text-[15px] font-normal leading-snug text-ink lg:max-w-none lg:px-6">
                                    <span x-text="p.name"></span>
                                </th>
                                <template x-for="dia in dias" :key="dia.fecha">
                                    <td class="px-0 py-1 text-center lg:px-0.5" :class="dia.fecha === hoy && 'bg-gold/10'">
                                        <button type="button" @click="alternar(p, dia)" :aria-label="titulo(p, dia)" :title="titulo(p, dia)"
                                            :aria-pressed="estado(p, dia) === 'hecho'" :disabled="estado(p, dia) === 'na'"
                                            class="inline-flex h-10 w-[30px] items-center justify-center disabled:cursor-default lg:w-9">
                                            <span class="flex h-6 w-6 items-center justify-center rounded-full border-2 transition-all duration-150"
                                                :class="{
                                                    'border-gold bg-gold': estado(p, dia) === 'hecho',
                                                    'border-gold/50 bg-gold/15': estado(p, dia) === 'semana',
                                                    'border-muted/70': estado(p, dia) === 'vacio',
                                                    'border-soft': estado(p, dia) === 'futuro',
                                                    'border-transparent bg-soft/70': estado(p, dia) === 'na',
                                                    'ring-2 ring-ink ring-offset-1 ring-offset-surface': dia.fecha === hoy && estado(p, dia) !== 'na',
                                                }">
                                                <x-lucide-check class="h-3.5 w-3.5 text-[#1E2A44]" stroke-width="3" x-show="estado(p, dia) === 'hecho'" />
                                            </span>
                                        </button>
                                    </td>
                                </template>
                            </tr>
                        </template>
                        <tr x-show="!pasosDe(@js($clave)).length">
                            <td colspan="8" class="px-4 pb-3 text-[15px] text-muted lg:px-6">Sin pasos en este bloque.</td>
                        </tr>
                    </tbody>
                @endforeach

                <tfoot>
                    <tr class="border-t border-soft">
                        <th scope="row" class="sticky left-0 z-10 bg-surface px-4 py-3 text-left text-sm font-bold text-muted lg:px-6">Avance del día</th>
                        <template x-for="dia in dias" :key="dia.fecha">
                            <td class="px-0.5 py-3 text-center" :class="dia.fecha === hoy && 'bg-gold/10'">
                                <span class="cifra text-xs font-extrabold" :class="avanceDia(dia) === 100 ? 'text-gold' : 'text-ink'"
                                    x-text="avanceDia(dia) === null ? '—' : avanceDia(dia) + '%'"></span>
                            </td>
                        </template>
                    </tr>
                </tfoot>
            </table>
        </section>

        <p class="m-0 flex flex-wrap items-center gap-x-4 gap-y-2 text-[13px] text-muted">
            <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded-full bg-gold"></span> Hecho</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded-full border-2 border-muted/70"></span> Sin marcar</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded-full bg-soft/70"></span> No aplica</span>
            <span>Puedes corregir esta semana y la anterior.</span>
        </p>

        <section class="v-tarjeta" x-show="!pasos.length" x-cloak>
            <x-estado-vacio titulo="Tu rutina está vacía" texto="Agrega tus pasos en la rutina de hoy." boton="Ir a la rutina de hoy" :href="route('rutina.index')" />
        </section>
    </div>
</x-vitae-layout>
