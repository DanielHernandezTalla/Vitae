{{--
    Detalle de una cuenta: saldo grande (deudas: lo que debes), datos de tarjeta o crédito, botones Gasto / Ingreso /
    Transferir (o Pagar) / Conciliar y los movimientos del mes por día. En escritorio, las demás cuentas a la izquierda.
--}}
@php
    use App\Support\Dinero;

    $t = $datos['tarjeta'];
    $cr = $datos['credito'];
    $saldoVisible = $datos['esDeuda'] ? -$datos['saldo'] : $datos['saldo'];
    $evento = fn (array $detalle) => "window.dispatchEvent(new CustomEvent('finanzas:capturar', { detail: " . e(json_encode($detalle)) . ' }))';
    $nombreMes = ucfirst($mes->locale('es_MX')->isoFormat('MMMM YYYY'));
@endphp

<x-vitae-layout :titulo="$cuenta->name" seccion="finanzas" :subtitulo="$cuenta->kindLabel() . ($cuenta->institution ? ' · ' . $cuenta->institution : '') . ($cuenta->archived_at ? ' · archivada' : '')">

    <div class="lg:grid lg:grid-cols-[300px_minmax(0,1fr)] lg:items-start lg:gap-6">

        {{-- ===== Cuentas (escritorio) ===== --}}
        <aside class="hidden space-y-4 lg:sticky lg:top-6 lg:block" aria-label="Tus cuentas">
            <section class="v-tarjeta !px-2">
                @foreach ($grupos as $g)
                    <h3 class="mb-1 mt-3 px-3 text-[12px] font-bold uppercase tracking-wide text-muted first:mt-0">{{ $g['nombre'] }}</h3>
                    @foreach ($g['cuentas'] as $c)
                        @include('finanzas::partials.cuenta-fila', ['c' => $c, 'activa' => $c['id'] === $cuenta->id])
                    @endforeach
                @endforeach
                <a href="{{ route('finanzas.cuentas', ['nueva' => 1]) }}" class="mt-2 flex min-h-[44px] items-center gap-2 rounded-xl px-3 text-sm font-bold text-ink no-underline hover:bg-soft/50">
                    <x-lucide-plus class="h-4 w-4" /> Nueva cuenta
                </a>
            </section>
        </aside>

        {{-- ===== Detalle ===== --}}
        <div class="space-y-4">
            <section class="v-tarjeta space-y-4" aria-label="Saldo">
                <div class="flex items-start gap-3">
                    <span class="mt-1 h-12 w-1.5 shrink-0 rounded-full" style="background-color: {{ $cuenta->color ?? '#8A94A6' }}"></span>
                    <div class="min-w-0 flex-1">
                        <span class="v-etiqueta">{{ $datos['esDeuda'] ? ($saldoVisible >= 0 ? 'Debes' : 'Saldo a favor') : 'Saldo' }}</span>
                        <x-money :cents="abs($saldoVisible)" class="mt-2 block text-[34px] font-bold leading-tight lg:text-[44px] {{ $datos['esDeuda'] && $saldoVisible > 0 ? 'text-loss' : 'text-ink' }}" />
                    </div>
                </div>

                {{-- Tarjeta: disponible, uso del límite y fecha de pago --}}
                @if ($t)
                    @if ($t['limite'] !== null)
                        <div>
                            <div class="mb-1 flex justify-between text-[13px] text-muted">
                                <span>Disponible <x-money :cents="$t['disponible']" class="font-bold {{ $t['disponible'] < 0 ? 'text-loss' : 'text-gain' }}" /></span>
                                <span>Límite <x-money :cents="$t['limite']" class="font-semibold text-ink" /></span>
                            </div>
                            <div class="v-avance"><span style="width: {{ $t['uso'] }}%"></span></div>
                        </div>
                    @endif
                    <dl class="grid grid-cols-2 gap-2">
                        <div class="rounded-xl bg-soft/50 px-3 py-2">
                            <dt class="text-[12px] font-semibold text-muted">Paga antes del</dt>
                            <dd class="m-0 text-[15px] font-bold text-ink">
                                @if ($t['pago'])
                                    {{ \Carbon\CarbonImmutable::parse($t['pago'])->locale('es_MX')->isoFormat('D [de] MMMM') }}
                                    <span class="block text-[12px] font-semibold {{ $t['diasParaPago'] <= 3 && $t['deuda'] > 0 ? 'text-loss' : 'text-muted' }}">
                                        {{ $t['diasParaPago'] === 0 ? 'hoy' : ($t['diasParaPago'] === 1 ? 'mañana' : 'en ' . $t['diasParaPago'] . ' días') }}
                                    </span>
                                @else
                                    <span class="text-muted">Sin día de pago</span>
                                @endif
                            </dd>
                        </div>
                        <div class="rounded-xl bg-soft/50 px-3 py-2">
                            <dt class="text-[12px] font-semibold text-muted">Día de corte</dt>
                            <dd class="m-0 text-[15px] font-bold text-ink">{{ $t['corte'] ? 'El ' . $t['corte'] . ' de cada mes' : '—' }}</dd>
                        </div>
                    </dl>
                @endif

                {{-- Crédito: lo que llevas pagado --}}
                @if ($cr)
                    @if ($cr['original'])
                        <div>
                            <div class="mb-1 flex justify-between text-[13px] text-muted">
                                <span>Pagado <x-money :cents="$cr['pagado']" class="font-bold text-gain" /></span>
                                <span>de <x-money :cents="$cr['original']" class="font-semibold text-ink" /></span>
                            </div>
                            <div class="v-avance"><span style="width: {{ $cr['avance'] }}%"></span></div>
                        </div>
                    @endif
                    @if ($cr['mensual'] || $cr['termina'])
                        <dl class="grid grid-cols-2 gap-2">
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <dt class="text-[12px] font-semibold text-muted">Pago mensual</dt>
                                <dd class="m-0 text-[15px] font-bold text-ink">{!! $cr['mensual'] ? e(Dinero::formato($cr['mensual'])) : '—' !!}</dd>
                            </div>
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <dt class="text-[12px] font-semibold text-muted">Termina</dt>
                                <dd class="m-0 text-[15px] font-bold text-ink">{{ $cr['termina'] ? \Carbon\CarbonImmutable::parse($cr['termina'])->locale('es_MX')->isoFormat('MMMM YYYY') : '—' }}</dd>
                            </div>
                        </dl>
                    @endif
                @endif

                {{-- Acciones --}}
                <div class="grid grid-cols-4 gap-2">
                    @php
                        $acciones = [
                            ['Gasto', 'minus', $evento(['tipo' => 'expense', 'cuenta' => $cuenta->id])],
                            ['Ingreso', 'plus', $evento(['tipo' => 'income', 'cuenta' => $cuenta->id])],
                            $datos['esDeuda']
                                ? ['Pagar', 'hand-coins', $evento(['tipo' => 'transfer', 'destino' => $cuenta->id])]
                                : ['Transferir', 'arrow-left-right', $evento(['tipo' => 'transfer', 'cuenta' => $cuenta->id])],
                            ['Conciliar', 'scale', "window.abrirHoja('conciliar')"],
                        ];
                    @endphp
                    @foreach ($acciones as [$texto, $icono, $click])
                        <button type="button" x-data @click="{!! $click !!}"
                            class="flex min-h-[64px] flex-col items-center justify-center gap-1 rounded-2xl border border-soft text-[13px] font-bold text-ink transition-colors hover:bg-soft/50">
                            <x-dynamic-component :component="'lucide-' . $icono" class="h-5 w-5" />
                            {{ $texto }}
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- Cuenta a la vista: tasa vigente y lo que rinde --}}
            @if ($rendimiento)
                @php $rv = $rendimiento['vigente']; @endphp
                <section class="v-tarjeta space-y-3" aria-label="Rendimiento">
                    <div class="flex items-center justify-between gap-2">
                        <span class="v-etiqueta">Rendimiento</span>
                        <button type="button" x-data @click="window.abrirHoja('nueva-tasa')" class="text-sm font-bold text-ink">Nueva tasa</button>
                    </div>
                    @if ($rv)
                        <div class="grid grid-cols-3 gap-2">
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <span class="block text-[12px] font-semibold text-muted">Tasa anual</span>
                                <span class="cifra block text-base font-bold text-ink">{{ Dinero::porcentaje((string) $rv->annual_rate) }}</span>
                            </div>
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <span class="block text-[12px] font-semibold text-muted">Al día</span>
                                <x-money :cents="$rendimiento['diario']" class="block text-base font-bold text-gain" />
                            </div>
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <span class="block text-[12px] font-semibold text-muted">Al mes</span>
                                <x-money :cents="$rendimiento['mes']" class="block text-base font-bold text-gain" />
                            </div>
                        </div>
                        <p class="m-0 text-[12px] text-muted">Estimado con tu saldo de hoy. Lo real se registra al conciliar con el saldo de tu app.</p>
                    @else
                        <p class="m-0 text-sm text-muted">Registra la tasa anual que te da {{ $cuenta->institution ?: 'tu institución' }} para ver cuánto te rinde.</p>
                    @endif
                    @if ($rendimiento['tasas']->count() > 0)
                        <details class="group">
                            <summary class="flex min-h-[40px] cursor-pointer list-none items-center justify-between text-sm font-semibold text-muted">
                                Historial de tasas ({{ $rendimiento['tasas']->count() }})
                                <x-lucide-chevron-down class="h-4 w-4 transition-transform group-open:rotate-180" />
                            </summary>
                            <ul class="divide-y divide-soft">
                                @foreach ($rendimiento['tasas'] as $tasa)
                                    <li class="flex min-h-[44px] items-center justify-between gap-3" x-data="{ seguro: false }">
                                        <span class="text-sm text-muted">Desde {{ $tasa->effective_from->locale('es_MX')->isoFormat('D MMM YYYY') }}</span>
                                        <span class="flex items-center gap-2">
                                            <span class="cifra font-bold text-ink">{{ Dinero::porcentaje((string) $tasa->annual_rate) }}</span>
                                            <form method="POST" action="{{ route('finanzas.cuentas.tasas.destroy', [$cuenta, $tasa]) }}" @submit="if (!seguro) { $event.preventDefault(); seguro = true; setTimeout(() => seguro = false, 4000) }">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="flex h-9 min-w-[36px] items-center justify-center rounded-lg px-2 text-sm font-bold" :class="seguro ? 'bg-loss text-white' : 'text-muted hover:text-loss'">
                                                    <span x-show="seguro" x-cloak>¿Quitar?</span>
                                                    <span x-show="!seguro"><x-lucide-trash-2 class="h-4 w-4" /><span class="sr-only">Quitar tasa</span></span>
                                                </button>
                                            </form>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </section>
            @endif

            {{-- Plazo fijo: sus inversiones --}}
            @if ($cuenta->kind === 'fixed_term')
                <section class="v-tarjeta" aria-label="Inversiones">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="v-etiqueta">Inversiones</span>
                        <a href="{{ route('finanzas.plazos', ['nueva' => 1]) }}" class="text-sm font-bold text-ink">Nueva inversión</a>
                    </div>
                    @forelse ($inversiones as $i)
                        <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="flex min-h-[56px] items-center gap-3 border-b border-soft py-2 no-underline last:border-0">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[15px] font-semibold text-ink">{{ $i['nombre'] }}</span>
                                <span class="block text-[13px] text-muted">{{ $i['tasaTexto'] }} · {{ $i['estadoTexto'] }} · vence {{ \Carbon\CarbonImmutable::parse($i['vence'])->locale('es_MX')->isoFormat('D MMM YYYY') }}</span>
                            </span>
                            <x-money :cents="$i['capital']" class="font-bold text-ink" />
                        </a>
                    @empty
                        <p class="m-0 text-sm text-muted">Aún no registras inversiones en esta cuenta.</p>
                    @endforelse
                </section>
            @endif

            @if ($cuenta->kind === 'brokerage')
                <a href="{{ route('finanzas.acciones') }}" class="v-tarjeta flex min-h-[56px] items-center justify-between gap-3 no-underline">
                    <span class="font-bold text-ink">Ver tus acciones y ETFs</span>
                    <x-lucide-chevron-right class="h-5 w-5 text-muted" />
                </a>
            @endif

            {{-- Movimientos del mes --}}
            <nav class="flex items-center gap-2" aria-label="Cambiar de mes">
                <a href="{{ route('finanzas.cuentas.show', [$cuenta, 'mes' => $anterior]) }}" class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft bg-surface text-ink no-underline hover:bg-soft/50">
                    <x-lucide-chevron-left class="h-5 w-5" /><span class="sr-only">Mes anterior</span>
                </a>
                <span class="flex-1 text-center font-titulo text-xl text-ink">{{ $nombreMes }}</span>
                @if ($siguiente)
                    <a href="{{ route('finanzas.cuentas.show', [$cuenta, 'mes' => $siguiente]) }}" class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft bg-surface text-ink no-underline hover:bg-soft/50">
                        <x-lucide-chevron-right class="h-5 w-5" /><span class="sr-only">Mes siguiente</span>
                    </a>
                @else
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft text-muted opacity-40" aria-hidden="true"><x-lucide-chevron-right class="h-5 w-5" /></span>
                @endif
            </nav>

            @if (count($dias))
                @include('finanzas::partials.movimientos', ['dias' => $dias, 'cuentaId' => $cuenta->id])
            @else
                <div class="v-tarjeta">
                    <x-estado-vacio texto="Sin movimientos en {{ mb_strtolower($nombreMes) }}." />
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                <button type="button" x-data @click="window.abrirHoja('editar-cuenta')" class="v-btn-secundario">
                    <x-lucide-pencil class="h-4 w-4" /> Editar cuenta
                </button>
                <form method="POST" action="{{ route('finanzas.cuentas.archive', $cuenta) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="v-btn-suave">
                        <x-lucide-archive class="h-4 w-4" /> {{ $cuenta->archived_at ? 'Sacar del archivo' : 'Archivar cuenta' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    @include('finanzas::partials.cuenta-form', ['cuenta' => $cuenta])

    {{-- Conciliar: el saldo que ves en tu banco --}}
    <x-bottom-sheet nombre="conciliar" titulo="Conciliar saldo">
        <form method="POST" action="{{ route('finanzas.cuentas.conciliar', $cuenta) }}" class="space-y-4">
            @csrf
            <p class="m-0 text-sm text-muted">
                Escribe {{ $datos['esDeuda'] ? 'lo que debes según tu banco' : 'el saldo que ves en tu banco o app' }}. La diferencia se registra sola
                {{ $cuenta->kind === 'demand_yield' ? 'como rendimiento' : 'como ajuste' }}. Hoy Vitae dice <x-money :cents="abs($saldoVisible)" class="font-bold text-ink" />.
            </p>
            <div class="grid grid-cols-[minmax(0,1fr)_150px] gap-3">
                <div>
                    <label for="conciliar-saldo" class="mb-1.5 block text-sm font-bold text-ink">{{ $datos['esDeuda'] ? 'Lo que debes' : 'Saldo real' }}</label>
                    <input id="conciliar-saldo" name="balance" inputmode="decimal" required class="v-campo cifra" placeholder="{{ Dinero::aTexto(abs($saldoVisible)) }}">
                </div>
                <div>
                    <label for="conciliar-fecha" class="mb-1.5 block text-sm font-bold text-ink">Fecha</label>
                    <input id="conciliar-fecha" type="date" name="occurred_on" value="{{ $hoy }}" max="{{ $hoy }}" class="v-campo">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="v-btn-principal min-h-[48px] w-full justify-center sm:w-auto">Conciliar</button>
            </div>
        </form>
    </x-bottom-sheet>
    @if ($rendimiento)
        <x-bottom-sheet nombre="nueva-tasa" titulo="Nueva tasa">
            <form method="POST" action="{{ route('finanzas.cuentas.tasas', $cuenta) }}" class="space-y-4">
                @csrf
                <p class="m-0 text-sm text-muted">Cuando tu institución cambie la tasa, regístrala desde la fecha en que aplica. Las anteriores se quedan en el historial.</p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="tasa-anual" class="mb-1.5 block text-sm font-bold text-ink">Tasa anual (%)</label>
                        <input id="tasa-anual" name="rate" inputmode="decimal" required class="v-campo cifra" placeholder="Ej. 9.5">
                    </div>
                    <div>
                        <label for="tasa-desde" class="mb-1.5 block text-sm font-bold text-ink">Vigente desde</label>
                        <input id="tasa-desde" type="date" name="effective_from" value="{{ $hoy }}" required class="v-campo">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="v-btn-principal min-h-[48px] w-full justify-center sm:w-auto">Guardar tasa</button>
                </div>
            </form>
        </x-bottom-sheet>
    @endif
</x-vitae-layout>
