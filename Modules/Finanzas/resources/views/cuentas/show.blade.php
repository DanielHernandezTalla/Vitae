{{--
    Detalle de una cuenta: saldo grande (deudas: lo que debes), datos de tarjeta o crédito, botones Gasto / Ingreso /
    Transferir (o Pagar) / Conciliar y los movimientos del mes por día. En escritorio, las demás cuentas a la izquierda.
    Celular (Diseño móvil): tarjeta del color de la cuenta con el saldo, botones en fila y listas agrupadas.
--}}
@php
    use App\Support\Dinero;

    $t = $datos['tarjeta'];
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
            {{-- Celular: la tarjeta de la cuenta --}}
            @php
                $colorCuenta = $cuenta->color ?: (\Modules\Finanzas\Http\Controllers\NetWorthController::COLORES[$cuenta->kind] ?? '#3A4A68');
                $hayApartados = ($apartados['apartado'] ?? 0) > 0;
            @endphp
            <section class="flex min-h-[140px] flex-col justify-between gap-3 rounded-[24px] p-[18px] text-white lg:hidden" style="background: {{ $colorCuenta }}" aria-label="Saldo">
                <span class="text-[15px] opacity-90">{{ $datos['esDeuda'] ? ($saldoVisible >= 0 ? 'Debes' : 'Saldo a favor') : ($hayApartados ? 'Disponible' : 'Saldo') }}</span>
                <span class="block">
                    <x-money :cents="$hayApartados ? $apartados['disponible'] : abs($saldoVisible)" class="block text-[34px] font-semibold leading-tight tracking-tight" />
                    <span class="block text-[15px] opacity-90">
                        @if ($hayApartados)
                            Saldo {{ Dinero::formato($apartados['saldo']) }}, incluye tus apartados
                        @elseif ($t && $t['pago'] && $t['deuda'] > 0)
                            Paga antes del {{ \Carbon\CarbonImmutable::parse($t['pago'])->locale('es_MX')->isoFormat('D [de] MMMM') }}
                        @else
                            {{ $cuenta->institution ?: $cuenta->kindLabel() }}
                        @endif
                    </span>
                    @if ($hayApartados && $apartados['saldo'] > 0)
                        <span class="mt-3 flex h-1.5 gap-[3px]" aria-hidden="true">
                            <span class="rounded-full bg-white" style="flex: {{ max(0, $apartados['disponible']) }} 1 0"></span>
                            @foreach ($apartados['lista'] as $k => $a)
                                <span class="rounded-full bg-white" style="flex: {{ $a['monto'] }} 1 0; opacity: {{ [0.6, 0.4, 0.28, 0.5][$k % 4] }}"></span>
                            @endforeach
                        </span>
                    @endif
                </span>
            </section>

            <section class="v-tarjeta space-y-4 max-lg:!bg-transparent max-lg:!p-0" aria-label="Datos de la cuenta">
                <div class="hidden items-start gap-3 lg:flex">
                    <span class="mt-1 h-12 w-1.5 shrink-0 rounded-full" style="background-color: {{ $cuenta->color ?? '#8A94A6' }}"></span>
                    <div class="min-w-0 flex-1">
                        <span class="v-etiqueta">{{ $datos['esDeuda'] ? ($saldoVisible >= 0 ? 'Debes' : 'Saldo a favor') : 'Saldo' }}</span>
                        <x-money :cents="abs($saldoVisible)" class="mt-2 block text-[34px] font-bold leading-tight lg:text-[44px] {{ $datos['esDeuda'] && $saldoVisible > 0 ? 'text-loss' : 'text-ink' }}" />
                        @if ($apartados['apartado'] > 0)
                            <span class="mt-1 block text-[15px] text-muted">Disponible <x-money :cents="$apartados['disponible']" class="text-ink" /> · el saldo incluye tus apartados</span>
                        @endif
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

                {{-- Crédito: lo que llevas pagado y, con sus datos, el próximo pago y cuándo terminas --}}
                @if ($credito)
                    @php $cr = $credito; @endphp
                    @if ($cr['original'])
                        <div>
                            <div class="mb-1 flex justify-between text-[13px] text-muted">
                                <span>Pagado <x-money :cents="$cr['pagado']" class="font-bold text-gain" /></span>
                                <span>de <x-money :cents="$cr['original']" class="font-semibold text-ink" /></span>
                            </div>
                            <div class="v-avance"><span style="width: {{ $cr['avance'] }}%"></span></div>
                        </div>
                    @endif
                    @if ($cr['configurado'])
                        @php
                            $px = $cr['proximo'];
                            $diasPx = $px ? (int) \Carbon\CarbonImmutable::parse($hoy)->diffInDays(\Carbon\CarbonImmutable::parse($px['fecha']), false) : null;
                        @endphp
                        <dl class="grid grid-cols-2 gap-2">
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <dt class="text-[12px] font-semibold text-muted">Próximo pago</dt>
                                <dd class="m-0 text-[15px] font-bold text-ink">
                                    @if ($px)
                                        <x-money :cents="$px['pago']" />
                                        <span class="block text-[12px] font-semibold {{ $diasPx < 0 ? 'text-loss' : ($diasPx <= 3 ? 'text-gold' : 'text-muted') }}">
                                            {{ \Carbon\CarbonImmutable::parse($px['fecha'])->locale('es_MX')->isoFormat('D [de] MMMM') }}
                                            · {{ $diasPx < 0 ? 'atrasado' : ($diasPx === 0 ? 'hoy' : ($diasPx === 1 ? 'mañana' : 'en ' . $diasPx . ' días')) }}
                                        </span>
                                    @else
                                        <span class="text-gain">Liquidado</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <dt class="text-[12px] font-semibold text-muted">Tasa</dt>
                                <dd class="m-0 text-[15px] font-bold text-ink">
                                    <span class="cifra">{{ rtrim(rtrim($cr['tasaMensual'], '0'), '.') }}%</span> mensual
                                    <span class="block text-[12px] font-semibold text-muted">Pagos {{ mb_strtolower($cr['frecuenciaTexto']) }}es de <x-money :cents="$cr['pagoFijo']" /></span>
                                </dd>
                            </div>
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <dt class="text-[12px] font-semibold text-muted">Terminas</dt>
                                <dd class="m-0 text-[15px] font-bold text-ink">
                                    {{ $cr['termina'] ? ucfirst(\Carbon\CarbonImmutable::parse($cr['termina'])->locale('es_MX')->isoFormat('MMMM YYYY')) : '—' }}
                                    <span class="block text-[12px] font-semibold text-muted">
                                        {{ $cr['pagosRestantes'] === 1 ? 'Falta 1 pago' : 'Faltan ' . $cr['pagosRestantes'] . ' pagos' }}
                                    </span>
                                </dd>
                            </div>
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <dt class="text-[12px] font-semibold text-muted">Intereses por pagar</dt>
                                <dd class="m-0 text-[15px] font-bold text-loss">
                                    <x-money :cents="$cr['interesesPorPagar']" />
                                    <span class="block text-[12px] font-semibold text-muted">Ya pagaste <x-money :cents="$cr['interesesPagados']" /></span>
                                </dd>
                            </div>
                        </dl>
                        @unless ($cr['alcanza'])
                            <p class="m-0 rounded-xl bg-loss/10 px-3 py-2 text-[13px] font-semibold text-loss">Tu pago fijo no cubre los intereses: con él la deuda no bajaría. Revisa el pago o la tasa en Editar cuenta.</p>
                        @endunless
                    @else
                        @if ($cr['pagoFijo'] || $cr['termina'])
                            <dl class="grid grid-cols-2 gap-2">
                                <div class="rounded-xl bg-soft/50 px-3 py-2">
                                    <dt class="text-[12px] font-semibold text-muted">Pago fijo</dt>
                                    <dd class="m-0 text-[15px] font-bold text-ink">{!! $cr['pagoFijo'] ? e(Dinero::formato($cr['pagoFijo'])) : '—' !!}</dd>
                                </div>
                                <div class="rounded-xl bg-soft/50 px-3 py-2">
                                    <dt class="text-[12px] font-semibold text-muted">Termina</dt>
                                    <dd class="m-0 text-[15px] font-bold text-ink">{{ $cr['termina'] ? \Carbon\CarbonImmutable::parse($cr['termina'])->locale('es_MX')->isoFormat('MMMM YYYY') : '—' }}</dd>
                                </div>
                            </dl>
                        @endif
                        <p class="m-0 text-[13px] text-muted">Agrega la tasa, cada cuánto pagas, el pago fijo y la fecha del primer pago en <strong>Editar cuenta</strong> para ver tu tabla de pagos.</p>
                    @endif
                @endif

                {{-- Acciones --}}
                <div class="grid grid-cols-4 gap-2 max-lg:gap-2.5">
                    @php
                        $acciones = [
                            ['Gasto', 'minus', $evento(['tipo' => 'expense', 'cuenta' => $cuenta->id])],
                            ['Ingreso', 'plus', $evento(['tipo' => 'income', 'cuenta' => $cuenta->id])],
                            $datos['esDeuda']
                                ? ['Pagar', 'hand-coins', $evento(['tipo' => 'transfer', 'destino' => $cuenta->id]
                                    + (($credito['sugerido'] ?? null) ? ['monto' => $credito['sugerido']['monto'], 'intereses' => $credito['sugerido']['interes']] : []))]
                                : ['Transferir', 'arrow-left-right', $evento(['tipo' => 'transfer', 'cuenta' => $cuenta->id])],
                            ['Conciliar', 'scale', "window.abrirHoja('conciliar')"],
                        ];
                    @endphp
                    @foreach ($acciones as [$texto, $icono, $click])
                        <button type="button" x-data @click="{!! $click !!}"
                            class="flex min-h-[64px] flex-col items-center justify-center gap-1 rounded-2xl border border-soft text-[13px] font-bold text-ink transition-colors hover:bg-soft/50 max-lg:rounded-[20px] max-lg:border-0 max-lg:bg-surface max-lg:font-medium max-lg:text-azul max-lg:active:scale-95">
                            <x-dynamic-component :component="'lucide-' . $icono" class="h-5 w-5" />
                            {{ $texto }}
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- Apartados: dinero separado dentro de la cuenta --}}
            @if ($apartados['admite'])
                @include('finanzas::partials.apartados')
            @endif

            {{-- Crédito: tabla de pagos (hechos y los que faltan) --}}
            @if ($credito && ($credito['historial'] || ($credito['proyeccion'] ?? [])))
                @php
                    $faltan = $credito['proyeccion'] ?? [];
                    $siguientes = array_slice($faltan, 0, 6);
                    $resto = array_slice($faltan, 6);
                    $encabezado = '<li class="hidden grid-cols-[minmax(0,1.3fr)_repeat(4,minmax(0,1fr))] gap-x-3 pb-1 text-[12px] font-bold uppercase tracking-wide text-muted lg:grid"><span>Fecha</span><span class="text-right">Pago</span><span class="text-right">Interés</span><span class="text-right">Capital</span><span class="text-right">Saldo</span></li>';
                @endphp
                <section class="v-tarjeta space-y-3" aria-label="Tabla de pagos">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <span class="v-etiqueta">Tabla de pagos</span>
                        <span class="text-[13px] text-muted">
                            {{ $credito['pagosHechos'] }} {{ $credito['pagosHechos'] === 1 ? 'pago hecho' : 'pagos hechos' }}
                            @if ($credito['configurado']) · {{ count($faltan) }} por pagar @endif
                        </span>
                    </div>

                    @if ($credito['historial'])
                        <details class="group" @if (! $faltan) open @endif>
                            <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between rounded-xl bg-soft/50 px-3 text-sm font-bold text-ink">
                                <span>Pagos hechos · <x-money :cents="$credito['totalPagado']" /> <span class="font-semibold text-muted">(intereses <x-money :cents="$credito['interesesPagados']" />)</span></span>
                                <x-lucide-chevron-down class="h-4 w-4 shrink-0 transition-transform group-open:rotate-180" />
                            </summary>
                            <ul class="m-0 list-none divide-y divide-soft p-0 px-1">
                                {!! $encabezado !!}
                                @foreach ($credito['historial'] as $fila)
                                    @include('finanzas::partials.credito-fila', ['fila' => $fila, 'estimado' => false])
                                @endforeach
                            </ul>
                        </details>
                    @endif

                    @if ($siguientes)
                        <div>
                            <h3 class="m-0 mb-1 px-1 text-[13px] font-bold text-ink">Siguientes pagos <span class="font-semibold text-muted">· estimados</span></h3>
                            <ul class="m-0 list-none divide-y divide-soft p-0 px-1">
                                {!! $encabezado !!}
                                @foreach ($siguientes as $fila)
                                    @include('finanzas::partials.credito-fila', ['fila' => $fila, 'estimado' => true])
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($resto)
                        <details class="group">
                            <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between rounded-xl bg-soft/50 px-3 text-sm font-bold text-ink">
                                Ver los {{ count($resto) }} pagos siguientes
                                <x-lucide-chevron-down class="h-4 w-4 shrink-0 transition-transform group-open:rotate-180" />
                            </summary>
                            <ul class="m-0 list-none divide-y divide-soft p-0 px-1">
                                @foreach ($resto as $fila)
                                    @include('finanzas::partials.credito-fila', ['fila' => $fila, 'estimado' => true])
                                @endforeach
                            </ul>
                        </details>
                    @endif
                    @if ($credito['configurado'])
                        <p class="m-0 text-[12px] text-muted">
                            Los pagos que faltan se estiman con el saldo de hoy y el interés de cada {{ $credito['frecuencia'] === 'biweekly' ? 'quincena' : 'mes' }}
                            (saldo × tasa{{ $credito['frecuencia'] === 'biweekly' ? ' ÷ 2' : '' }}). Al registrar un pago, corrige los intereses con los de tu estado de cuenta.
                            Un abono a capital es un pago sin intereses.
                        </p>
                    @endif
                </section>
            @endif

            {{-- Crédito: simulador de abonos extra --}}
            @if ($credito && $credito['configurado'] && $credito['debes'] > 0 && $credito['alcanza'])
                <section class="v-tarjeta space-y-3" aria-label="Simulador de abonos" x-data="simuladorCredito(@js(route('finanzas.cuentas.simular', $cuenta)))">
                    <div>
                        <span class="v-etiqueta">¿Y si abono de más?</span>
                        <p class="m-0 mt-1 text-[13px] text-muted">Un abono extra va directo a capital: baja la deuda y con ella los intereses de los pagos siguientes. Esto solo calcula, no guarda nada.</p>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="sim-extra" class="mb-1.5 block text-sm font-bold text-ink">Abono extra</label>
                            <input id="sim-extra" x-model="extra" inputmode="decimal" autocomplete="off" class="v-campo cifra" placeholder="1000">
                        </div>
                        <div>
                            <span class="mb-1.5 block text-sm font-bold text-ink">Cuándo</span>
                            <div class="grid grid-cols-2 gap-1 rounded-xl bg-soft/60 p-1" role="radiogroup" aria-label="Cuándo abonas">
                                <button type="button" role="radio" :aria-checked="modo === 'una'" @click="modo = 'una'"
                                    :class="modo === 'una' ? 'bg-surface text-ink shadow-sm' : 'text-muted'" class="min-h-[40px] rounded-lg text-sm font-bold">Una vez, hoy</button>
                                <button type="button" role="radio" :aria-checked="modo === 'cada'" @click="modo = 'cada'"
                                    :class="modo === 'cada' ? 'bg-surface text-ink shadow-sm' : 'text-muted'" class="min-h-[40px] rounded-lg text-sm font-bold">{{ $credito['frecuencia'] === 'biweekly' ? 'Cada quincena' : 'Cada mes' }}</button>
                            </div>
                        </div>
                    </div>

                    <p x-show="error" x-cloak class="m-0 text-[13px] font-semibold text-loss" x-text="error"></p>
                    <div x-show="resultado" x-cloak class="space-y-3" :class="cargando && 'opacity-60'">
                        <template x-if="resultado && resultado.ahorroIntereses !== null">
                            <div class="grid grid-cols-2 gap-2">
                                <div class="rounded-xl bg-gain/10 px-3 py-2">
                                    <span class="block text-[12px] font-semibold text-muted">Te ahorras en intereses</span>
                                    <span class="cifra block text-[18px] font-bold text-gain" x-text="dinero(resultado.ahorroIntereses)"></span>
                                </div>
                                <div class="rounded-xl bg-gain/10 px-3 py-2">
                                    <span class="block text-[12px] font-semibold text-muted">Terminas antes</span>
                                    <span class="block text-[18px] font-bold text-gain" x-text="resultado.pagosMenos === 1 ? '1 pago menos' : resultado.pagosMenos + ' pagos menos'"></span>
                                </div>
                            </div>
                        </template>
                        <template x-if="resultado">
                            <div class="overflow-hidden rounded-xl border border-soft text-[14px]">
                                <div class="grid grid-cols-3 gap-2 bg-soft/50 px-3 py-2 text-[12px] font-bold uppercase tracking-wide text-muted">
                                    <span></span><span class="text-right">Como vas</span><span class="text-right">Con el abono</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2 border-t border-soft px-3 py-2">
                                    <span class="text-muted">Terminas</span>
                                    <span class="text-right font-semibold" x-text="mes(resultado.actual.termina)"></span>
                                    <span class="text-right font-bold text-ink" x-text="mes(resultado.con.termina)"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-2 border-t border-soft px-3 py-2">
                                    <span class="text-muted">Pagos que faltan</span>
                                    <span class="text-right font-semibold" x-text="resultado.actual.pagos"></span>
                                    <span class="text-right font-bold text-ink" x-text="resultado.con.pagos"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-2 border-t border-soft px-3 py-2">
                                    <span class="text-muted">Intereses</span>
                                    <span class="cifra text-right font-semibold" x-text="dinero(resultado.actual.intereses)"></span>
                                    <span class="cifra text-right font-bold text-ink" x-text="dinero(resultado.con.intereses)"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-2 border-t border-soft px-3 py-2">
                                    <span class="text-muted">Pagas en total</span>
                                    <span class="cifra text-right font-semibold" x-text="dinero(resultado.actual.total)"></span>
                                    <span class="cifra text-right font-bold text-ink" x-text="dinero(resultado.con.total)"></span>
                                </div>
                            </div>
                        </template>
                        <p class="m-0 text-[12px] text-muted">Con el interés de la fórmula (saldo × tasa{{ $credito['frecuencia'] === 'biweekly' ? ' ÷ 2' : '' }}); el banco puede cobrar un poco distinto. Para hacerlo de verdad: Pagar, con todo a capital.</p>
                    </div>
                </section>
            @endif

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
            <nav class="flex items-center gap-2 max-lg:!mt-7" aria-label="Cambiar de mes">
                <a href="{{ route('finanzas.cuentas.show', [$cuenta, 'mes' => $anterior]) }}" class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft bg-surface text-ink no-underline hover:bg-soft/50 max-lg:rounded-full max-lg:border-0">
                    <x-lucide-chevron-left class="h-5 w-5" /><span class="sr-only">Mes anterior</span>
                </a>
                <span class="flex-1 text-center font-titulo text-xl text-ink max-lg:text-[17px] max-lg:font-semibold">{{ $nombreMes }}</span>
                @if ($siguiente)
                    <a href="{{ route('finanzas.cuentas.show', [$cuenta, 'mes' => $siguiente]) }}" class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft bg-surface text-ink no-underline hover:bg-soft/50 max-lg:rounded-full max-lg:border-0">
                        <x-lucide-chevron-right class="h-5 w-5" /><span class="sr-only">Mes siguiente</span>
                    </a>
                @else
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft text-muted opacity-40 max-lg:rounded-full max-lg:border-0" aria-hidden="true"><x-lucide-chevron-right class="h-5 w-5" /></span>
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
                <button type="button" x-data @click="window.abrirHoja('editar-cuenta')" class="v-btn-secundario max-lg:!bg-surface max-lg:!text-azul">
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
