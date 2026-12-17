{{--
    Finanzas en el celular (docs/diseno-visual.md, "Diseño móvil"): patrimonio con su evolución, las cuentas apiladas como
    en una cartera (tocar una la abre; "Abrir" lleva a su detalle), todo el dinero por grupo, lo que pide atención, el mes
    y los últimos movimientos. Recibe lo mismo que index.blade.php más $pila, $ocultas y $recientes.
--}}
@php
    use App\Support\Dinero;

    $iconosGrupo = ['available' => 'wallet', 'passive' => 'trending-up', 'stocks' => 'chart-candlestick', 'debts' => 'credit-card'];
    $avisos = [];
    foreach ($porLiquidar as $i) {
        $avisos[] = ['icono' => 'badge-check', 'color' => '#B9731F', 'texto' => 'Liquidar ' . $i['nombre'], 'sub' => 'Venció el ' . $fecha($i['vence'], 'D [de] MMMM'), 'monto' => $i['capital'], 'href' => route('finanzas.plazos.show', $i['id'])];
    }
    foreach ($pagos as $p) {
        $avisos[] = ['icono' => 'credit-card', 'color' => '#8E4450', 'texto' => 'Pagar ' . $p['cuenta']['name'], 'sub' => 'Antes del ' . $fecha($p['pago'], 'D [de] MMMM') . ' · ' . $cuando($p['diasParaPago']), 'monto' => $p['deuda'], 'href' => route('finanzas.cuentas.show', $p['cuenta']['id'])];
    }
@endphp

<div class="lg:hidden" x-data="{ abierta: @js($pila[0]['id'] ?? null) }">
    {{-- Patrimonio --}}
    <section class="v-tarjeta" aria-label="Patrimonio neto">
        <span class="v-secundario !text-[15px]">Patrimonio neto</span>
        <x-money :cents="$total['neto']" class="mt-1 block text-[34px] font-semibold leading-tight tracking-tight text-ink" />
        @if ($cambio !== null)
            <p class="m-0 text-[15px]"><x-money :cents="$cambio" signo color /> <span class="text-muted">este mes</span></p>
        @endif
        <x-grafica-linea :puntos="$evolucion" etiqueta="Evolución del patrimonio neto" class="mt-3 h-24" />
    </section>

    {{-- Cuentas apiladas --}}
    @if (count($pila))
        <div class="v-seccion">
            <h2>Cuentas</h2>
            <a href="{{ route('finanzas.cuentas', ['organizar' => 1]) }}" class="v-liga">Organizar</a>
        </div>
        <div class="overflow-hidden rounded-[24px]">
            @foreach ($pila as $i => $c)
                <div class="relative text-white transition-[height] duration-300 ease-out {{ $i ? '-mt-4' : '' }}"
                    style="background: {{ $c['color'] }}; border-radius: 24px 24px 0 0; box-shadow: 0 -2px 10px rgba(0,0,0,.16)"
                    :style="{ height: (abierta === {{ $c['id'] }} ? 176 : {{ $i === count($pila) - 1 ? 84 : 80 }}) + 'px' }">
                    <button type="button" class="absolute inset-0 w-full" @click="abierta = abierta === {{ $c['id'] }} ? null : {{ $c['id'] }}"
                        :aria-expanded="abierta === {{ $c['id'] }}" aria-label="{{ $c['nombre'] }}"></button>
                    <div class="pointer-events-none absolute inset-x-4 top-0 flex h-16 items-center gap-3">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium leading-5">{{ $c['nombre'] }}</span>
                            <span class="block truncate text-[13px] opacity-85">{{ $c['rotulo'] }}</span>
                        </span>
                        <x-money :cents="$c['esDeuda'] ? $c['valor'] : $c['disponible']" class="text-[17px] font-semibold" />
                    </div>
                    <div class="pointer-events-none absolute inset-x-4 top-[68px]" x-show="abierta === {{ $c['id'] }}" x-transition.opacity>
                        @if ($c['apartado'] > 0 && $c['valor'] > 0)
                            <div class="mb-2 flex h-1.5 gap-[3px]" aria-hidden="true">
                                <span class="rounded-full bg-white" style="flex: {{ max(0, $c['disponible']) }} 1 0"></span>
                                <span class="rounded-full bg-white/45" style="flex: {{ $c['apartado'] }} 1 0"></span>
                            </div>
                        @endif
                        <span class="block truncate text-[13px] opacity-90">{{ $c['pie'] }}</span>
                    </div>
                    <a href="{{ route('finanzas.cuentas.show', $c['id']) }}" x-show="abierta === {{ $c['id'] }}" x-transition.opacity
                        class="absolute bottom-4 right-4 rounded-full bg-white/20 px-4 py-1.5 text-[15px] font-medium text-white no-underline backdrop-blur">Abrir</a>
                </div>
            @endforeach
        </div>
        @if ($ocultas)
            <a href="{{ route('finanzas.cuentas', ['organizar' => 1]) }}" class="v-liga ml-4">{{ $ocultas === 1 ? '1 cuenta oculta' : $ocultas . ' cuentas ocultas' }}</a>
        @endif
    @endif

    {{-- Todo el dinero por grupo --}}
    <div class="v-seccion"><h2>Todo tu dinero</h2></div>
    <ul class="v-lista">
        @foreach ($total['grupos'] as $g)
            <li>
                <a href="{{ $g['clave'] === 'stocks' ? route('finanzas.acciones') : ($g['clave'] === 'passive' ? route('finanzas.plazos') : route('finanzas.cuentas')) }}" class="v-fila">
                    <span class="v-teja" style="background: {{ $colores[$g['clave']] }}"><x-dynamic-component :component="'lucide-' . $iconosGrupo[$g['clave']]" class="h-[18px] w-[18px]" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block">{{ $g['nombre'] }}</span>
                        <span class="v-secundario block">{{ count($g['cuentas']) === 1 ? '1 cuenta' : count($g['cuentas']) . ' cuentas' }}{{ $g['peso'] !== null ? ' · ' . $g['peso'] . ' %' : '' }}</span>
                    </span>
                    <x-money :cents="$g['total']" class="{{ $g['clave'] === 'debts' && $g['total'] > 0 ? 'text-loss' : '' }}" />
                    <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-muted" />
                </a>
            </li>
        @endforeach
    </ul>

    {{-- Lo que pide atención --}}
    @if ($avisos)
        <div class="v-seccion"><h2>Pendiente</h2></div>
        <ul class="v-lista">
            @foreach ($avisos as $a)
                <li>
                    <a href="{{ $a['href'] }}" class="v-fila">
                        <span class="v-teja" style="background: {{ $a['color'] }}"><x-dynamic-component :component="'lucide-' . $a['icono']" class="h-[18px] w-[18px]" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate">{{ $a['texto'] }}</span>
                            <span class="v-secundario block truncate">{{ $a['sub'] }}</span>
                        </span>
                        <x-money :cents="$a['monto']" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Este mes --}}
    <div class="v-seccion">
        <h2>Este mes</h2>
        <a href="{{ route('finanzas.movimientos') }}" class="v-liga">Ver todo</a>
    </div>
    <section class="v-tarjeta grid grid-cols-2 gap-4">
        <div>
            <span class="v-secundario">Gastaste</span>
            <x-money :cents="$resumen['gastos']" class="block text-[22px] font-semibold" />
        </div>
        <div>
            <span class="v-secundario">Entró</span>
            <x-money :cents="$resumen['ingresos']" class="block text-[22px] font-semibold text-gain" />
        </div>
        @if (count($resumen['categoriasGasto']))
            <div class="col-span-2">
                <div class="flex h-2 gap-[3px]" aria-hidden="true">
                    @foreach (array_slice($resumen['categoriasGasto'], 0, 5) as $cat)
                        <span class="rounded-full" style="flex: {{ max(1, $cat['total']) }} 1 0; background: {{ $cat['color'] }}"></span>
                    @endforeach
                </div>
                <p class="v-secundario m-0 mt-2">
                    @foreach (array_slice($resumen['categoriasGasto'], 0, 3) as $cat){{ $loop->first ? '' : ' · ' }}{{ $cat['name'] }} {{ $cat['porcentaje'] }} %@endforeach
                </p>
            </div>
        @endif
    </section>

    {{-- Últimos movimientos --}}
    @if (count($recientes))
        <div class="v-seccion">
            <h2>Últimos movimientos</h2>
            <a href="{{ route('finanzas.movimientos') }}" class="v-liga">Ver todos</a>
        </div>
        <ul class="v-lista">
            @foreach ($recientes as $m)
                <li class="v-fila">
                    {{-- El ícono de la categoría es un emoji --}}
                    <span class="v-teja text-base" style="background: {{ ($m['color'] ?? '#8E8E93') }}33">
                        @if ($m['icono'])
                            {{ $m['icono'] }}
                        @else
                            <x-dynamic-component :component="'lucide-' . ($m['monto'] > 0 ? 'arrow-down-left' : 'receipt')" class="h-[18px] w-[18px] text-ink" />
                        @endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate">{{ $m['note'] ?: ($m['categoria'] ?? $m['tipo']) }}</span>
                        <span class="v-secundario block truncate">{{ $fecha($m['fecha'], 'D [de] MMMM') }} · {{ $m['cuenta'] }}</span>
                    </span>
                    <x-money :cents="$m['monto']" signo class="{{ $m['monto'] > 0 ? 'text-gain' : '' }}" />
                </li>
            @endforeach
        </ul>
    @endif
</div>
