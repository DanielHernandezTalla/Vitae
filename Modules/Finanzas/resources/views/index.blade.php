{{--
    Patrimonio (Fase 4a): cifra grande del neto con los saldos del libro, barra apilada por grupo, cuentas por grupo,
    pagos próximos de tarjetas y el mes por categoría. La Fase 4b suma inversiones a la fecha, acciones y la gráfica.
--}}
@php
    $nombresBarra = ['available' => '#2FA37C', 'passive' => '#2E9BD6', 'stocks' => '#8B6FD6', 'debts' => '#C2483F'];
@endphp

<x-vitae-layout titulo="Patrimonio" seccion="finanzas" subtitulo="Cuánto vale todo lo que tienes"
    :botones="[['name' => 'Anotar gasto', 'icon' => 'plus-lg', 'href' => route('finanzas.movimientos'), 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'finanzas:capturar\', { detail: { tipo: \'expense\' } }))']]">

    @if (! $hayCuentas)
        <x-estado-vacio ilustracion titulo="Empieza con tus cuentas"
            texto="Agrega tu efectivo, tu banco y tus tarjetas con su saldo de hoy. Desde ahí, cada gasto cambia el saldo exacto."
            boton="Agregar cuenta" :href="route('finanzas.cuentas', ['nueva' => 1])" />
    @else
        <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start lg:gap-6">
            <div class="space-y-4">
                {{-- Neto --}}
                <section class="v-tarjeta space-y-4" aria-label="Patrimonio neto">
                    <div>
                        <span class="v-etiqueta">Patrimonio neto</span>
                        <x-money :cents="$patrimonio" class="mt-2 block text-[34px] font-bold leading-tight text-ink lg:text-[44px]" />
                        <p class="m-0 text-[13px] text-muted">Con los saldos de tus cuentas. Las inversiones y acciones a valor de hoy llegan pronto.</p>
                    </div>

                    {{-- Barra apilada: lo que tienes por grupo (las deudas aparte) --}}
                    @if ($positivo > 0)
                        <div class="flex h-3 overflow-hidden rounded-full bg-soft" aria-hidden="true">
                            @foreach ($grupos as $g)
                                @if ($g['clave'] !== 'debts' && $g['total'] > 0)
                                    <span style="width: {{ round($g['total'] * 100 / $positivo, 2) }}%; background-color: {{ $nombresBarra[$g['clave']] }}"></span>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    <dl class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($grupos as $g)
                            <div class="rounded-xl bg-soft/50 px-3 py-2">
                                <dt class="flex items-center gap-1.5 text-[12px] font-semibold text-muted">
                                    <span class="h-2 w-2 rounded-full" style="background-color: {{ $nombresBarra[$g['clave']] }}"></span>{{ $g['nombre'] }}
                                </dt>
                                <dd class="m-0">
                                    <x-money :cents="$g['clave'] === 'debts' ? -$g['total'] : $g['total']" class="text-base font-bold {{ $g['clave'] === 'debts' ? 'text-loss' : 'text-ink' }}" />
                                    @if ($g['clave'] !== 'debts' && $positivo > 0)
                                        <span class="text-[12px] text-muted">{{ round(max(0, $g['total']) * 100 / $positivo) }}%</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                {{-- Cuentas por grupo --}}
                <section class="v-tarjeta" aria-label="Cuentas">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="v-etiqueta">Cuentas</span>
                        <a href="{{ route('finanzas.cuentas') }}" class="text-sm font-bold text-ink">Administrar</a>
                    </div>
                    @foreach ($grupos as $g)
                        <h3 class="mb-1 mt-3 px-3 text-[12px] font-bold uppercase tracking-wide text-muted">{{ $g['nombre'] }}</h3>
                        <div class="space-y-0.5">
                            @foreach ($g['cuentas'] as $c)
                                @include('finanzas::partials.cuenta-fila', ['c' => $c])
                            @endforeach
                        </div>
                    @endforeach
                </section>
            </div>

            <aside class="mt-4 space-y-4 lg:mt-0">
                @if (count($pagos))
                    <section class="v-tarjeta" aria-label="Próximos pagos">
                        <span class="v-etiqueta mb-3">Próximos pagos</span>
                        <ul class="space-y-2">
                            @foreach ($pagos as $p)
                                <li class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 flex-col items-center justify-center rounded-xl {{ $p['diasParaPago'] <= 3 ? 'bg-loss/10 text-loss' : 'bg-soft text-ink' }}">
                                        <span class="text-[15px] font-bold leading-none">{{ \Carbon\CarbonImmutable::parse($p['pago'])->day }}</span>
                                        <span class="text-[10px] font-semibold uppercase leading-none">{{ \Carbon\CarbonImmutable::parse($p['pago'])->locale('es_MX')->isoFormat('MMM') }}</span>
                                    </span>
                                    <a href="{{ route('finanzas.cuentas.show', $p['cuenta']['id']) }}" class="min-w-0 flex-1 no-underline">
                                        <span class="block truncate text-[15px] font-semibold text-ink">{{ $p['cuenta']['name'] }}</span>
                                        <span class="block text-[13px] text-muted">{{ $p['diasParaPago'] === 0 ? 'Hoy' : ($p['diasParaPago'] === 1 ? 'Mañana' : 'En ' . $p['diasParaPago'] . ' días') }}</span>
                                    </a>
                                    <x-money :cents="$p['deuda']" class="font-bold text-loss" />
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @include('finanzas::partials.resumen', ['mes' => \Carbon\CarbonImmutable::parse($hoy), 'enlace' => route('finanzas.movimientos')])
            </aside>
        </div>
    @endif
</x-vitae-layout>
