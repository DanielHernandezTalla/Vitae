{{--
    Patrimonio: cifra grande del neto, cambio del mes en gain/loss, gráfica de evolución, barra apilada por grupo y
    desglose por cuenta con su peso. A la derecha (abajo en celular): por liquidar, intereses por cobrar, vencimientos,
    pagos de tarjetas y el mes por categoría. En el celular: partials/inicio-movil.
--}}
@php
    use Carbon\CarbonImmutable;

    $colores = ['available' => '#2FA37C', 'passive' => '#2E9BD6', 'stocks' => '#8B6FD6', 'debts' => '#C2483F'];
    $positivo = max(0, $total['available']) + max(0, $total['passive']) + max(0, $total['stocks']);
    $fecha = fn ($f, $formato = 'D MMM') => CarbonImmutable::parse($f)->locale('es_MX')->isoFormat($formato);
    $cuando = fn (int $dias) => $dias === 0 ? 'hoy' : ($dias === 1 ? 'mañana' : 'en ' . $dias . ' días');
@endphp

<x-vitae-layout titulo="Patrimonio" seccion="finanzas" subtitulo="Cuánto vale todo lo que tienes"
    :botones="[['name' => 'Anotar gasto', 'icon' => 'plus-lg', 'href' => route('finanzas.movimientos'), 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'finanzas:capturar\', { detail: { tipo: \'expense\' } }))']]">

    @if (! $hayCuentas)
        <x-estado-vacio ilustracion titulo="Empieza con tus cuentas"
            texto="Agrega tu efectivo, tu banco y tus tarjetas con su saldo de hoy. Desde ahí, cada gasto cambia el saldo exacto."
            boton="Agregar cuenta" :href="route('finanzas.cuentas', ['nueva' => 1])" />
    @else
        @include('finanzas::partials.inicio-movil')

        <div class="hidden lg:block xl:grid xl:grid-cols-[minmax(0,1fr)_340px] xl:items-start xl:gap-6">
            <div class="space-y-4">
                {{-- ===== Neto ===== --}}
                <section class="v-tarjeta space-y-4" aria-label="Patrimonio neto">
                    <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-1">
                        <div>
                            <span class="v-etiqueta">Patrimonio neto</span>
                            <x-money :cents="$total['neto']" class="mt-2 block text-[34px] font-bold leading-tight text-ink lg:text-[44px]" />
                        </div>
                        @if ($cambio !== null)
                            <p class="m-0 pb-1.5 text-sm font-semibold text-muted">
                                <x-money :cents="$cambio" signo color class="font-bold" /> este mes
                            </p>
                        @endif
                    </div>

                    <x-grafica-linea :puntos="$evolucion" etiqueta="Evolución del patrimonio neto" class="h-28 lg:h-40" />

                    @if ($positivo > 0)
                        <div class="flex h-3 overflow-hidden rounded-full bg-soft" aria-hidden="true">
                            @foreach (['available', 'passive', 'stocks'] as $g)
                                @if ($total[$g] > 0)
                                    <span style="width: {{ round($total[$g] * 100 / $positivo, 2) }}%; background-color: {{ $colores[$g] }}"></span>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    <dl class="grid grid-cols-2 gap-2 md:grid-cols-4">
                        @foreach (\Modules\Finanzas\Entities\Account::NOMBRES_GRUPO as $clave => $nombre)
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <dt class="flex items-center gap-1.5 text-[12px] font-semibold text-muted">
                                    <span class="h-2 w-2 rounded-full" style="background-color: {{ $colores[$clave] }}"></span>{{ $nombre }}
                                </dt>
                                <dd class="m-0">
                                    <x-money :cents="$total[$clave]" class="text-base font-bold {{ $clave === 'debts' && $total[$clave] > 0 ? 'text-loss' : 'text-ink' }}" />
                                    @if ($clave !== 'debts' && $positivo > 0)
                                        <span class="text-[12px] text-muted">{{ round(max(0, $total[$clave]) * 100 / $positivo) }}%</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                {{-- ===== Desglose por cuenta ===== --}}
                <section class="v-tarjeta" aria-label="Desglose por cuenta">
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <span class="v-etiqueta">Desglose</span>
                        <a href="{{ route('finanzas.cuentas') }}" class="text-sm font-bold text-ink">Cuentas</a>
                    </div>
                    @foreach ($total['grupos'] as $g)
                        <h3 class="mb-1 mt-4 flex items-center justify-between px-3 text-[12px] font-bold uppercase tracking-wide text-muted">
                            <span>{{ $g['nombre'] }}</span>
                            <x-money :cents="$g['total']" class="normal-case tracking-normal" />
                        </h3>
                        <ul class="space-y-0.5">
                            @foreach ($g['cuentas'] as $l)
                                <li>
                                    <a @if ($l['id']) href="{{ route('finanzas.cuentas.show', $l['id']) }}" @else href="{{ route('finanzas.acciones') }}" @endif
                                        class="flex min-h-[52px] items-center gap-3 rounded-xl px-3 py-1.5 no-underline hover:bg-soft/50">
                                        <span class="h-8 w-1.5 shrink-0 rounded-full" style="background-color: {{ $l['color'] ?? '#8A94A6' }}"></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-[15px] font-semibold text-ink">{{ $l['nombre'] }}</span>
                                            @if ($l['detalle'])
                                                <span class="block truncate text-[12px] text-muted">{{ $l['detalle'] }}</span>
                                            @endif
                                        </span>
                                        <span class="text-right">
                                            <x-money :cents="$l['valor']" class="block text-[15px] font-bold {{ $g['clave'] === 'debts' && $l['valor'] > 0 ? 'text-loss' : 'text-ink' }}" />
                                            <span class="block text-[11px] text-muted">{{ $l['peso'] }}%</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </section>
            </div>

            <aside class="mt-4 space-y-4 xl:mt-0">
                {{-- Por liquidar e intereses por cobrar: lo que pide acción va primero --}}
                @if (count($porLiquidar) || count($porCobrar))
                    <section class="v-tarjeta border-gold/60" aria-label="Pendientes de tus inversiones">
                        <span class="v-etiqueta mb-3"><x-lucide-sparkle class="h-3.5 w-3.5 text-gold" /> Por atender</span>
                        <ul class="space-y-1">
                            @foreach ($porLiquidar as $i)
                                <li>
                                    <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="flex min-h-[52px] items-center gap-3 rounded-xl px-2 no-underline hover:bg-soft/50">
                                        <x-lucide-calendar-check class="h-5 w-5 shrink-0 text-gold" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-[15px] font-semibold text-ink">{{ $i['nombre'] }}</span>
                                            <span class="block text-[13px] text-muted">Por liquidar · venció el {{ $fecha($i['vence']) }}</span>
                                        </span>
                                        <x-money :cents="$i['capital']" class="font-bold text-ink" />
                                    </a>
                                </li>
                            @endforeach
                            @foreach ($porCobrar as $i)
                                <li>
                                    <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="flex min-h-[52px] items-center gap-3 rounded-xl px-2 no-underline hover:bg-soft/50">
                                        <x-lucide-hand-coins class="h-5 w-5 shrink-0 text-gain" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-[15px] font-semibold text-ink">{{ $i['nombre'] }}</span>
                                            <span class="block text-[13px] text-muted">Interés por cobrar del {{ $fecha($i['mensual']['siguiente']) }}</span>
                                        </span>
                                        <x-lucide-chevron-right class="h-5 w-5 text-muted" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if (count($vencimientos))
                    <section class="v-tarjeta" aria-label="Próximos vencimientos">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <span class="v-etiqueta">Próximos vencimientos</span>
                            <a href="{{ route('finanzas.plazos') }}" class="text-sm font-bold text-ink">Inversiones</a>
                        </div>
                        <ul class="space-y-2">
                            @foreach ($vencimientos as $i)
                                <li>
                                    <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="flex items-center gap-3 no-underline">
                                        <span class="flex h-10 w-10 shrink-0 flex-col items-center justify-center rounded-xl bg-soft text-ink">
                                            <span class="text-[15px] font-bold leading-none">{{ CarbonImmutable::parse($i['vence'])->day }}</span>
                                            <span class="text-[10px] font-semibold uppercase leading-none">{{ $fecha($i['vence'], 'MMM') }}</span>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-[15px] font-semibold text-ink">{{ $i['nombre'] }}</span>
                                            <span class="block text-[13px] text-muted">{{ ucfirst($cuando($i['diasRestantes'])) }} · {{ $i['tasaTexto'] }}</span>
                                        </span>
                                        <x-money :cents="$i['capital']" class="font-bold text-ink" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if (count($pagos))
                    <section class="v-tarjeta" aria-label="Próximos pagos">
                        <span class="v-etiqueta mb-3">Próximos pagos</span>
                        <ul class="space-y-2">
                            @foreach ($pagos as $p)
                                <li>
                                    <a href="{{ route('finanzas.cuentas.show', $p['cuenta']['id']) }}" class="flex items-center gap-3 no-underline">
                                        <span class="flex h-10 w-10 shrink-0 flex-col items-center justify-center rounded-xl {{ $p['diasParaPago'] <= 3 ? 'bg-loss/10 text-loss' : 'bg-soft text-ink' }}">
                                            <span class="text-[15px] font-bold leading-none">{{ CarbonImmutable::parse($p['pago'])->day }}</span>
                                            <span class="text-[10px] font-semibold uppercase leading-none">{{ $fecha($p['pago'], 'MMM') }}</span>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-[15px] font-semibold text-ink">{{ $p['cuenta']['name'] }}</span>
                                            <span class="block text-[13px] text-muted">{{ ucfirst($cuando($p['diasParaPago'])) }}</span>
                                        </span>
                                        <x-money :cents="$p['deuda']" class="font-bold text-loss" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @include('finanzas::partials.resumen', ['mes' => CarbonImmutable::parse($hoy), 'enlace' => route('finanzas.movimientos')])
            </aside>
        </div>
    @endif
</x-vitae-layout>
