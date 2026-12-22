{{--
    Acciones: resultado total arriba (gain/loss), luego una tarjeta por posición (celular) o tabla (escritorio) con
    títulos, costo, valor, plusvalía y fecha del precio. Acciones: Comprar, Vender, Dividendo, Capturar precios.
    Mismo estilo en celular y computadora: valor y resultado arriba, botones en fila y el desglose como lista (en
    computadora a la derecha). Posiciones: lista en el celular, tabla en computadora.
--}}
@php
    use App\Support\Dinero;
    use Carbon\CarbonImmutable;

    $activas = array_values(array_filter($posiciones, fn ($p) => $p['tieneTitulos']));
    $cerradas = array_values(array_filter($posiciones, fn ($p) => ! $p['tieneTitulos']));
    $fechaPrecio = fn ($f) => $f ? CarbonImmutable::parse($f)->locale('es_MX')->isoFormat('D MMM') : 'sin precio';
    $precio = fn ($p) => $p === null ? '—' : '$' . number_format((float) $p, 2);
@endphp

<x-vitae-layout titulo="Acciones" seccion="finanzas" subtitulo="Tus ETFs y acciones a valor de hoy"
    :botones="[['name' => 'Capturar precios', 'icon' => 'pencil-square', 'href' => route('finanzas.precios')]]">

    <div class="space-y-4">
        {{-- ===== Valor, botones y resultado (en computadora, el resultado a la derecha) ===== --}}
        <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start lg:gap-x-7" x-data>
            <div>
            <section class="v-tarjeta" aria-label="Valor del portafolio">
                <span class="v-secundario block">Valor actual</span>
                <x-money :cents="$total['valor']" class="block text-[34px] font-semibold leading-tight tracking-tight text-ink lg:text-[40px]" />
                <span class="text-[15px] {{ $total['resultado'] >= 0 ? 'text-gain' : 'text-loss' }}">
                    {{ $total['resultado'] >= 0 ? 'Le vas ganando' : 'Le vas perdiendo' }} {{ Dinero::formato(abs($total['resultado'])) }}@if ($total['porcentaje'] !== null) · {{ $total['resultado'] >= 0 ? '+' : '' }}{{ $total['porcentaje'] }}%@endif
                </span>
            </section>
            <div class="mt-2.5 grid grid-cols-4 gap-2.5">
                <button type="button" @click="window.dispatchEvent(new CustomEvent('acciones:operar', { detail: { side: 'buy' } }))" class="flex min-h-[64px] flex-col items-center justify-center gap-1 rounded-[20px] bg-surface text-[13px] font-medium text-azul active:scale-95">
                    <x-lucide-plus class="h-5 w-5" /> Comprar
                </button>
                <button type="button" @click="window.dispatchEvent(new CustomEvent('acciones:operar', { detail: { side: 'sell' } }))" class="flex min-h-[64px] flex-col items-center justify-center gap-1 rounded-[20px] bg-surface text-[13px] font-medium text-azul active:scale-95">
                    <x-lucide-minus class="h-5 w-5" /> Vender
                </button>
                <button type="button" @click="window.abrirHoja('dividendo')" class="flex min-h-[64px] flex-col items-center justify-center gap-1 rounded-[20px] bg-surface text-[13px] font-medium text-azul active:scale-95">
                    <x-lucide-coins class="h-5 w-5" /> Dividendo
                </button>
                <button type="button" @click="window.abrirHoja('instrumento')" class="flex min-h-[64px] flex-col items-center justify-center gap-1 rounded-[20px] bg-surface text-[13px] font-medium text-azul active:scale-95">
                    <x-lucide-tag class="h-5 w-5" /> Instrumento
                </button>
            </div>
            </div>
            <div class="lg:-mt-[26px]">
            <div class="v-seccion"><h2>Resultado</h2></div>
            <ul class="v-lista">
                @foreach ([['No realizada', $total['noRealizada'], true], ['Realizada', $total['realizada'], true], ['Dividendos', $total['dividendos'], true], ['Comisiones pagadas', $total['comisiones'], false]] as [$texto, $valor, $color])
                    <li class="v-fila !min-h-[46px]"><span class="flex-1">{{ $texto }}</span><x-money :cents="$valor" :signo="$color" :color="$color" /></li>
                @endforeach
            </ul>
            <p class="v-secundario m-0 mt-2 px-4">Resultado = no realizada + realizada + dividendos. Las comisiones ya van en el costo de tus compras y en lo que recibiste al vender.</p>
            </div>
        </div>

        {{-- ===== Posiciones ===== --}}
        @if (count($activas))
            {{-- Celular: lista --}}
            <div class="lg:hidden">
                <div class="v-seccion !mt-2"><h2>Posiciones</h2></div>
                <ul class="v-lista">
                    @foreach ($activas as $p)
                        <li>
                            <a href="{{ route('finanzas.acciones.show', $p['id']) }}" class="v-fila">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate">{{ $p['ticker'] }}</span>
                                    <span class="v-secundario block truncate">{{ $p['nombre'] }} · {{ $p['titulos'] }} títulos</span>
                                </span>
                                <span class="text-right">
                                    <x-money :cents="$p['valor']" class="block" />
                                    <span class="block text-sm {{ $p['noRealizada'] >= 0 ? 'text-gain' : 'text-loss' }}">{{ Dinero::formato($p['noRealizada'], true) }}@if ($p['porcentaje'] !== null) · {{ $p['noRealizada'] >= 0 ? '+' : '' }}{{ $p['porcentaje'] }}%@endif</span>
                                </span>
                                <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-muted/60" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="v-secundario m-0 mt-2 px-4">Precios del {{ $fechaPrecio(collect($activas)->pluck('fechaPrecio')->filter()->min()) }} · <a href="{{ route('finanzas.precios') }}" class="text-azul no-underline">Capturar precios</a></p>
            </div>

            {{-- Escritorio: tabla --}}
            <div class="v-seccion !mt-6 hidden lg:flex"><h2>Posiciones</h2><a href="{{ route('finanzas.precios') }}" class="v-liga">Capturar precios</a></div>
            <section class="v-tarjeta hidden !p-0 lg:block" aria-label="Posiciones">
                <table class="w-full text-[15px]">
                    <thead class="border-b border-linea text-left text-[13px] font-normal text-muted">
                        <tr>
                            <th class="px-4 py-3 font-normal">Instrumento</th>
                            <th class="px-4 py-3 font-normal text-right">Títulos</th>
                            <th class="px-4 py-3 font-normal text-right">Costo prom.</th>
                            <th class="px-4 py-3 font-normal text-right">Costo total</th>
                            <th class="px-4 py-3 font-normal text-right">Precio</th>
                            <th class="px-4 py-3 font-normal text-right">Valor</th>
                            <th class="px-4 py-3 font-normal text-right">Plusvalía</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea">
                        @foreach ($activas as $p)
                            <tr class="cursor-pointer hover:bg-soft/50" onclick="window.location='{{ route('finanzas.acciones.show', $p['id']) }}'">
                                <td class="px-4 py-3">
                                    <a href="{{ route('finanzas.acciones.show', $p['id']) }}" class="font-medium text-ink no-underline">{{ $p['ticker'] }}</a>
                                    <span class="block text-[12px] text-muted">{{ $p['nombre'] }}</span>
                                </td>
                                <td class="cifra px-4 py-3 text-right">{{ $p['titulos'] }}</td>
                                <td class="cifra px-4 py-3 text-right">{{ $precio($p['costoPromedio']) }}</td>
                                <td class="px-4 py-3 text-right"><x-money :cents="$p['costo']" /></td>
                                <td class="px-4 py-3 text-right">
                                    <span class="cifra">{{ $precio($p['precio']) }}</span>
                                    <span class="block text-[12px] text-muted">{{ $fechaPrecio($p['fechaPrecio']) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium"><x-money :cents="$p['valor']" /></td>
                                <td class="px-4 py-3 text-right {{ $p['noRealizada'] >= 0 ? 'text-gain' : 'text-loss' }}">
                                    <span class="cifra">{{ Dinero::formato($p['noRealizada'], true) }}</span>
                                    @if ($p['porcentaje'] !== null)
                                        <span class="block text-[12px]">{{ $p['noRealizada'] >= 0 ? '+' : '' }}{{ $p['porcentaje'] }}%</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @else
            <div class="v-tarjeta">
                <x-estado-vacio ilustracion titulo="Sin posiciones"
                    texto="Agrega un instrumento (ej. VOO) y registra tu primera compra para ver cuánto le vas ganando." />
            </div>
        @endif

        @if (count($cerradas))
            <details class="v-tarjeta group">
                <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink">
                    <span>Sin títulos ({{ count($cerradas) }})</span>
                    <x-lucide-chevron-down class="h-5 w-5 text-muted transition-transform group-open:rotate-180" />
                </summary>
                <ul class="mt-2 divide-y divide-soft">
                    @foreach ($cerradas as $p)
                        <li>
                            <a href="{{ route('finanzas.acciones.show', $p['id']) }}" class="flex min-h-[52px] items-center justify-between gap-3 py-2 no-underline">
                                <span><span class="font-bold text-ink">{{ $p['ticker'] }}</span> <span class="text-[13px] text-muted">{{ $p['nombre'] }}</span></span>
                                <span class="text-[13px] text-muted">Realizada <x-money :cents="$p['realizada']" signo color class="font-bold" /></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>

    @include('finanzas::acciones.partials.hojas', ['actual' => null])
</x-vitae-layout>
