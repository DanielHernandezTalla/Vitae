{{--
    Movimientos agrupados por día (Cuentas::porDia). Tocar uno lo abre en la hoja de captura para editarlo o borrarlo.
    $dias, $cuentaId (null en la lista general: ahí una transferencia se ve una vez, "De → A").
--}}
@php $cuentaId = $cuentaId ?? null; @endphp

<div x-data class="space-y-4">
    @foreach ($dias as $dia)
        @php
            $fecha = \Carbon\CarbonImmutable::parse($dia['fecha']);
            $etiqueta = $dia['fecha'] === $hoy ? 'Hoy' : ($dia['fecha'] === \Carbon\CarbonImmutable::parse($hoy)->subDay()->toDateString() ? 'Ayer' : ucfirst($fecha->locale('es_MX')->isoFormat('dddd D [de] MMMM')));
        @endphp
        <section class="v-tarjeta !p-0 max-lg:!bg-transparent" aria-label="{{ $etiqueta }}">
            <header class="flex items-center justify-between gap-3 border-b border-soft px-4 py-2.5 max-lg:border-0 max-lg:pb-1.5 max-lg:pt-0">
                <h3 class="m-0 text-sm font-bold text-ink max-lg:text-[15px] max-lg:font-semibold">{{ $etiqueta }}</h3>
                @if ($dia['total'] !== 0)
                    <x-money :cents="$dia['total']" signo class="text-sm font-semibold text-muted" />
                @endif
            </header>
            <ul class="divide-y divide-soft max-lg:v-lista max-lg:divide-linea">
                @foreach ($dia['movimientos'] as $m)
                    @php
                        $t = $m['transferencia'] ?? null;
                        $esTransfer = $m['type'] === 'transfer';
                        if ($esTransfer) {
                            $titulo = $cuentaId
                                ? ($m['monto'] < 0 ? 'A ' . ($t['a'] ?? 'otra cuenta') : 'De ' . ($t['de'] ?? 'otra cuenta'))
                                : ($t['de'] ?? '?') . ' → ' . ($t['a'] ?? '?');
                        } else {
                            $titulo = $m['categoria'] ?? $m['tipo'];
                        }
                        $detalle = collect([$m['note'], $cuentaId ? null : ($esTransfer ? null : $m['cuenta'])])->filter()->implode(' · ');
                        if ($esTransfer && ($t['intereses'] ?? 0) > 0 && ($cuentaId === null || $m['monto'] < 0)) {
                            $detalle = trim($detalle . ($detalle ? ' · ' : '') . 'incluye ' . \App\Support\Dinero::formato($t['intereses']) . ' de intereses');
                        }
                        $monto = $esTransfer && ! $cuentaId ? abs($m['monto']) : $m['monto'];
                    @endphp
                    <li>
                        <button type="button" @if ($m['editable']) @click="window.dispatchEvent(new CustomEvent('finanzas:capturar', { detail: { movimiento: @js($m) } }))" @else disabled @endif
                            class="flex min-h-[60px] w-full items-center gap-3 px-4 py-2.5 text-left transition-colors enabled:hover:bg-soft/40 disabled:cursor-default">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg"
                                style="background-color: {{ ($m['color'] ?? '#8A94A6') }}22">
                                @if ($esTransfer)
                                    <x-lucide-arrow-left-right class="h-5 w-5 text-muted" />
                                @elseif ($m['type'] === 'interest')
                                    <x-lucide-trending-up class="h-5 w-5 text-gain" />
                                @elseif ($m['type'] === 'adjustment')
                                    <x-lucide-scale class="h-5 w-5 text-muted" />
                                @else
                                    <span aria-hidden="true">{{ $m['icono'] ?? '•' }}</span>
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[15px] font-semibold text-ink max-lg:text-[17px] max-lg:font-normal">{{ $titulo }}</span>
                                @if ($detalle)
                                    <span class="block truncate text-[13px] text-muted">{{ $detalle }}</span>
                                @endif
                            </span>
                            <x-money :cents="$monto" :signo="! ($esTransfer && ! $cuentaId)" :color="! ($esTransfer && ! $cuentaId)" class="text-[15px] font-bold max-lg:text-[17px] max-lg:font-normal {{ $esTransfer && ! $cuentaId ? 'text-ink' : '' }}" />
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
