{{--
    Un instrumento: su posición (títulos, costo promedio, valor, plusvalía), la gráfica de precios capturados, sus
    operaciones (tocar una la edita) y dividendos.
--}}
@php
    use App\Support\Dinero;
    use Carbon\CarbonImmutable;

    $p = $posicion;
    $fecha = fn ($f, $formato = 'D MMM YYYY') => CarbonImmutable::parse($f)->locale('es_MX')->isoFormat($formato);
    $precio = fn ($v) => $v === null ? '—' : '$' . number_format((float) $v, 2);
    $titulos = fn ($q) => rtrim(rtrim((string) $q, '0'), '.');
    $puntos = $precios->map(fn ($x) => ['fecha' => $x->priced_on->toDateString(), 'valor' => (string) $x->price])->all();
@endphp

<x-vitae-layout :titulo="$instrumento->ticker" seccion="finanzas" :subtitulo="$instrumento->name . ' · ' . (\Modules\Finanzas\Entities\Security::TIPOS[$instrumento->kind] ?? '')">
    <div class="xl:grid xl:grid-cols-[minmax(0,1fr)_340px] xl:items-start xl:gap-6">
        <div class="space-y-4">
            <section class="v-tarjeta space-y-4" aria-label="Posición">
                @if ($p && $p['tieneTitulos'])
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <span class="v-etiqueta">Valor actual</span>
                            <x-money :cents="$p['valor']" class="mt-2 block text-[34px] font-bold leading-tight text-ink" />
                        </div>
                        <span class="pb-1 text-base font-bold {{ $p['noRealizada'] >= 0 ? 'text-gain' : 'text-loss' }}">
                            {{ Dinero::formato($p['noRealizada'], true) }}@if ($p['porcentaje'] !== null) · {{ $p['noRealizada'] >= 0 ? '+' : '' }}{{ $p['porcentaje'] }}%@endif
                        </span>
                    </div>
                    <dl class="grid grid-cols-2 gap-2 md:grid-cols-4">
                        <div class="rounded-xl bg-soft/50 px-3 py-2"><dt class="text-[12px] font-semibold text-muted">Títulos</dt><dd class="cifra m-0 text-base font-bold text-ink">{{ $p['titulos'] }}</dd></div>
                        <div class="rounded-xl bg-soft/50 px-3 py-2"><dt class="text-[12px] font-semibold text-muted">Costo promedio</dt><dd class="cifra m-0 text-base font-bold text-ink">{{ $precio($p['costoPromedio']) }}</dd></div>
                        <div class="rounded-xl bg-soft/50 px-3 py-2"><dt class="text-[12px] font-semibold text-muted">Costo total</dt><dd class="m-0"><x-money :cents="$p['costo']" class="text-base font-bold text-ink" /></dd></div>
                        <div class="rounded-xl bg-soft/50 px-3 py-2"><dt class="text-[12px] font-semibold text-muted">Último precio</dt><dd class="m-0 text-base font-bold text-ink"><span class="cifra">{{ $precio($p['precio']) }}</span> <span class="block text-[11px] font-semibold text-muted">{{ $p['fechaPrecio'] ? $fecha($p['fechaPrecio'], 'D MMM') : 'sin capturar' }}</span></dd></div>
                    </dl>
                @else
                    <p class="m-0 text-sm text-muted">No tienes títulos de {{ $instrumento->ticker }} ahora.</p>
                @endif
                @if ($p && ($p['realizada'] || $p['dividendos']))
                    <p class="m-0 text-sm text-muted">
                        Ganancia realizada <x-money :cents="$p['realizada']" signo color class="font-bold" /> · Dividendos <x-money :cents="$p['dividendos']" class="font-bold text-gain" />
                    </p>
                @endif
                <div class="grid grid-cols-3 gap-2" x-data>
                    <button type="button" @click="window.dispatchEvent(new CustomEvent('acciones:operar', { detail: { side: 'buy', security_id: {{ $instrumento->id }} } }))" class="v-btn-secundario justify-center"><x-lucide-plus class="h-4 w-4" /> Comprar</button>
                    <button type="button" @click="window.dispatchEvent(new CustomEvent('acciones:operar', { detail: { side: 'sell', security_id: {{ $instrumento->id }} } }))" class="v-btn-secundario justify-center"><x-lucide-minus class="h-4 w-4" /> Vender</button>
                    <button type="button" @click="window.abrirHoja('dividendo')" class="v-btn-secundario justify-center"><x-lucide-coins class="h-4 w-4" /> Dividendo</button>
                </div>
            </section>

            <section class="v-tarjeta" aria-label="Operaciones">
                <span class="v-etiqueta mb-2">Operaciones</span>
                @forelse ($operaciones as $op)
                    @php
                        $editar = ['id' => $op->id, 'side' => $op->side, 'security_id' => (int) $op->security_id, 'account_id' => (int) $op->account_id,
                            'quantity' => $titulos($op->quantity), 'price' => rtrim(rtrim((string) $op->price, '0'), '.'),
                            'commission' => Dinero::aTexto((int) $op->commission_cents), 'traded_on' => $op->traded_on->toDateString()];
                    @endphp
                    <div class="flex items-center gap-2 border-b border-soft last:border-0" x-data="{ seguro: false }">
                        <button type="button" @click="window.dispatchEvent(new CustomEvent('acciones:operar', { detail: @js($editar) }))"
                            class="flex min-h-[56px] flex-1 items-center gap-3 py-2 text-left">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg {{ $op->side === 'buy' ? 'bg-soft text-ink' : 'bg-gain/15 text-gain' }}">
                                @if ($op->side === 'buy') <x-lucide-plus class="h-4 w-4" /> @else <x-lucide-minus class="h-4 w-4" /> @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[15px] font-semibold text-ink">{{ $op->side === 'buy' ? 'Compra' : 'Venta' }} de {{ $titulos($op->quantity) }} a {{ $precio($op->price) }}</span>
                                <span class="block text-[13px] text-muted">{{ $fecha($op->traded_on) }} · comisión {{ Dinero::formato((int) $op->commission_cents) }} · {{ $op->account?->name }}</span>
                            </span>
                            @if ($op->side === 'sell' && $op->realized_gain_cents !== null)
                                <x-money :cents="$op->realized_gain_cents" signo color class="text-[15px] font-bold" />
                            @endif
                        </button>
                        <form method="POST" action="{{ route('finanzas.operaciones.destroy', $op) }}" @submit="if (!seguro) { $event.preventDefault(); seguro = true; setTimeout(() => seguro = false, 4000) }">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="flex h-10 min-w-[40px] items-center justify-center rounded-lg px-2 text-sm font-bold transition-colors" :class="seguro ? 'bg-loss text-white' : 'text-muted hover:text-loss'">
                                <span x-show="seguro" x-cloak>¿Borrar?</span>
                                <span x-show="!seguro"><x-lucide-trash-2 class="h-4 w-4" /><span class="sr-only">Borrar operación</span></span>
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-muted">Aún no hay operaciones.</p>
                @endforelse
            </section>

            @if ($dividendos->isNotEmpty())
                <section class="v-tarjeta" aria-label="Dividendos">
                    <span class="v-etiqueta mb-2">Dividendos</span>
                    <ul class="divide-y divide-soft">
                        @foreach ($dividendos as $dv)
                            <li class="flex min-h-[48px] items-center justify-between gap-3 py-2" x-data="{ seguro: false }">
                                <span>
                                    <span class="block text-[15px] font-semibold text-ink">{{ $fecha($dv->occurred_on) }}</span>
                                    <span class="block text-[13px] text-muted">{{ $dv->account?->name }}</span>
                                </span>
                                <span class="flex items-center gap-2">
                                    <x-money :cents="$dv->amount_cents" signo color class="font-bold" />
                                    <form method="POST" action="{{ route('finanzas.movimientos.destroy', $dv) }}" @submit="if (!seguro) { $event.preventDefault(); seguro = true; setTimeout(() => seguro = false, 4000) }">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="flex h-10 min-w-[40px] items-center justify-center rounded-lg px-2 text-sm font-bold" :class="seguro ? 'bg-loss text-white' : 'text-muted hover:text-loss'">
                                            <span x-show="seguro" x-cloak>¿Borrar?</span>
                                            <span x-show="!seguro"><x-lucide-trash-2 class="h-4 w-4" /><span class="sr-only">Borrar dividendo</span></span>
                                        </button>
                                    </form>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <aside class="mt-4 space-y-4 xl:mt-0">
            <section class="v-tarjeta space-y-3" aria-label="Historial de precios">
                <div class="flex items-center justify-between gap-2">
                    <span class="v-etiqueta">Precio</span>
                    <a href="{{ route('finanzas.precios') }}" class="text-sm font-bold text-ink">Capturar</a>
                </div>
                <x-grafica-linea :puntos="$puntos" formato="precio" :etiqueta="'Precio de ' . $instrumento->ticker" class="h-36" />
                @if ($precios->isNotEmpty())
                    <ul class="max-h-56 space-y-1 overflow-y-auto text-sm">
                        @foreach ($precios->sortByDesc('priced_on') as $pr)
                            <li class="flex justify-between gap-2"><span class="text-muted">{{ $fecha($pr->priced_on) }}</span><span class="cifra font-semibold text-ink">{{ $precio($pr->price) }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <a href="{{ route('finanzas.acciones') }}" class="block text-sm font-bold text-ink">Todo el portafolio</a>
        </aside>
    </div>

    @include('finanzas::acciones.partials.hojas', ['actual' => $instrumento])
</x-vitae-layout>
