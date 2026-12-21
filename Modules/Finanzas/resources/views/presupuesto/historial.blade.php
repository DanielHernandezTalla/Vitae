{{--
    Historial del presupuesto (fase R4): cuántos meses cumpliste, la gráfica de presupuestado contra gastado por mes
    (azul si cumpliste, rojo si te pasaste; el mes en curso más claro) y el detalle del mes elegido por categoría, con un
    punto por semana o quincena. Cada mes de la gráfica es un enlace (?mes=YYYY-MM).
    Recibe $h (Presupuesto::historial) y $elegido (clave del mes).
--}}
@php
    use App\Support\Dinero;

    $nombre = fn ($m, $formato = 'MMMM') => ucfirst(str_replace('.', '', $m['mes']->locale('es_MX')->isoFormat($formato)));
    $alto = fn ($v) => max(2, (int) round($v * 110 / $h['maximo'])) . 'px';
    $mes = collect($h['meses'])->firstWhere('clave', $elegido);
    $plural = ['week' => 'semanas', 'fortnight' => 'quincenas'];
@endphp

<x-vitae-layout titulo="Historial" seccion="finanzas" subtitulo="Tu presupuesto contra lo que gastaste">
    <div class="mx-auto max-w-3xl">
        @if (! $mes)
            <section class="v-tarjeta">
                <x-estado-vacio texto="Cuando tengas presupuesto, aquí verás mes por mes si lo cumpliste." boton="Ir a Presupuesto" :href="route('finanzas.presupuesto')" />
            </section>
        @else
            <section class="v-tarjeta">
                @if ($h['pasados'])
                    <span class="v-secundario block !text-[15px]">Cumpliste tu presupuesto</span>
                    <p class="m-0 text-[34px] font-semibold leading-tight tracking-tight">{{ $h['cumplidos'] }} de {{ $h['pasados'] }} {{ $h['pasados'] === 1 ? 'mes' : 'meses' }}</p>
                    <span class="v-secundario">{{ $h['insight'] }}</span>
                @else
                    <span class="v-secundario block !text-[15px]">Tu primer mes con presupuesto</span>
                    <p class="m-0 text-[28px] font-semibold leading-tight tracking-tight">Va en curso</p>
                    <span class="v-secundario">Al terminar el mes verás si lo cumpliste.</span>
                @endif

                <div class="mt-3.5 flex h-[150px] items-end gap-1" role="img"
                    aria-label="Presupuestado contra gastado: {{ collect($h['meses'])->map(fn ($m) => $nombre($m) . ' ' . Dinero::formato($m['gastado']) . ' de ' . Dinero::formato($m['presupuesto']))->join(', ') }}">
                    @foreach ($h['meses'] as $m)
                        @php $sel = $m['clave'] === $elegido; @endphp
                        <a href="{{ route('finanzas.presupuesto.historial', ['mes' => $m['clave']]) }}" aria-current="{{ $sel ? 'true' : 'false' }}"
                            class="flex h-[150px] min-w-0 flex-1 flex-col items-center justify-end gap-1.5 rounded-[14px] pb-1.5 no-underline {{ $sel ? 'bg-canvas' : '' }}">
                            <span class="flex h-[110px] items-end gap-[3px]" aria-hidden="true">
                                <span class="w-[11px] rounded-t bg-borde/35" style="height: {{ $alto($m['presupuesto']) }}"></span>
                                <span class="w-[11px] rounded-t {{ $m['cumplio'] ? 'bg-azul' : 'bg-loss' }} {{ $m['va'] ? 'opacity-50' : '' }}" style="height: {{ $alto($m['gastado']) }}"></span>
                            </span>
                            <span class="text-xs {{ $sel ? 'text-ink' : 'text-muted' }}">{{ $nombre($m, 'MMM') }}<span class="sr-only">, {{ $m['va'] ? 'va en curso' : ($m['cumplio'] ? 'cumpliste' : 'te pasaste') }}</span></span>
                        </a>
                    @endforeach
                </div>
                <div class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1.5 text-[13px] text-muted" aria-hidden="true">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-[3px] bg-borde/35"></span>Presupuesto</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-[3px] bg-azul"></span>Gastado</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-[3px] bg-loss"></span>Te pasaste</span>
                </div>
            </section>

            <div class="v-seccion">
                <h2>{{ $nombre($mes) }}{{ $mes['va'] ? ', va en curso' : '' }}</h2>
                <span class="v-secundario cifra {{ $mes['cumplio'] ? '!text-gain' : '!text-loss' }}">
                    {{ $mes['cumplio'] ? ($mes['va'] ? 'Vas bien' : 'Te sobraron ' . Dinero::formato($mes['presupuesto'] - $mes['gastado'])) : 'Te pasaste ' . Dinero::formato($mes['gastado'] - $mes['presupuesto']) }}
                </span>
            </div>
            <p class="v-secundario cifra m-0 mb-2 px-4">{{ $mes['va'] ? 'Llevas' : 'Gastaste' }} {{ Dinero::formato($mes['gastado']) }} de {{ Dinero::formato($mes['presupuesto']) }} presupuestados</p>

            <ul class="v-lista v-lista-teja">
                @foreach ($mes['categorias'] as $c)
                    @php
                        $max = max($c['gastado'], $c['presupuesto'], 1);
                        $sub = $c['conPuntos']
                            ? ($c['periodo'] === 'week' ? 'Semanal' : 'Quincenal') . ($c['terminados'] ? ' · cumpliste ' . $c['cumplidos'] . ' de ' . $c['terminados'] . ' ' . ($c['terminados'] === 1 ? rtrim($plural[$c['periodo']], 's') : $plural[$c['periodo']]) : ' · va en curso')
                            : 'Mensual' . ($mes['va'] ? ($c['pasado'] ? ' · ya te pasaste ' . Dinero::formato($c['gastado'] - $c['presupuesto']) : ' · va en curso') : ($c['pasado'] ? ' · te pasaste ' . Dinero::formato($c['gastado'] - $c['presupuesto']) : ' · cumpliste'));
                    @endphp
                    <li class="v-fila !items-start !py-[13px]">
                        <span class="v-teja text-base" style="background: {{ $c['color'] ?? '#8E8E93' }}33">{{ $c['icono'] ?: '•' }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-baseline justify-between gap-3">
                                <span class="truncate">{{ $c['nombre'] }}</span>
                                <span class="cifra shrink-0 text-[15px] {{ $c['pasado'] ? 'text-loss' : '' }}">{{ Dinero::formato($c['gastado']) }} de {{ Dinero::formato($c['presupuesto']) }}</span>
                            </span>
                            <span class="relative my-2 block">
                                <span class="block h-1.5 overflow-hidden rounded-full bg-soft"><span class="block h-full rounded-full {{ $c['pasado'] ? 'bg-loss' : 'bg-azul' }}" style="width: {{ $c['gastado'] * 100 / $max }}%"></span></span>
                                <span class="absolute -top-[3px] h-3 w-0.5 rounded-sm bg-ink" style="left: calc({{ $c['presupuesto'] * 100 / $max }}% - 1px)" aria-hidden="true"></span>
                            </span>
                            <span class="flex items-center justify-between gap-3">
                                <span class="v-secundario !text-[13px]">{{ $sub }}</span>
                                @if ($c['conPuntos'])
                                    <span class="flex gap-1" aria-hidden="true">
                                        @foreach ($c['puntos'] as $punto)
                                            <span class="h-2 w-2 rounded-full {{ $punto === null ? 'bg-borde' : ($punto ? 'bg-gain' : 'bg-loss') }}"></span>
                                        @endforeach
                                    </span>
                                @endif
                            </span>
                        </span>
                    </li>
                @endforeach
            </ul>
            <p class="v-secundario m-0 mt-2.5 px-4">La rayita es tu presupuesto y la barra lo que gastaste. Los puntos son cada semana o quincena: verde si cumpliste. Cada semana o quincena cuenta en el mes en que empieza.</p>
        @endif
    </div>
</x-vitae-layout>
