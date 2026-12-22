{{--
    Patrimonio, una sola vista para celular y computadora: patrimonio con su evolución, las cuentas como tarjetas
    (en el celular en fila con scroll horizontal; en computadora en cuadrícula), todo el dinero por grupo, lo que pide
    atención, el mes y los últimos movimientos. Computadora: dos columnas (izquierda patrimonio, cuentas, todo tu dinero
    y últimos movimientos; derecha pendiente, el mes, presupuesto y próximos vencimientos). En el celular las columnas se
    deshacen (max-lg:contents) y el orden lo ponen las clases order-*.
    Recibe lo mismo que index.blade.php más $pila, $ocultas y $recientes.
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
    // Intereses por cobrar: solo en computadora (en el celular viven en Inversiones)
    foreach ($porCobrar as $i) {
        $avisos[] = ['icono' => 'hand-coins', 'color' => '#2E7D5B', 'texto' => 'Cobrar interés de ' . $i['nombre'], 'sub' => 'Del ' . $fecha($i['mensual']['siguiente'], 'D [de] MMMM'), 'monto' => null, 'href' => route('finanzas.plazos.show', $i['id']), 'escritorio' => true];
    }
    $avisosCelular = array_filter($avisos, fn ($a) => empty($a['escritorio']));
@endphp

<div class="flex flex-col lg:grid lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start lg:gap-x-7">
<div class="max-lg:contents">
    {{-- Patrimonio --}}
    <section class="v-tarjeta max-lg:order-1" aria-label="Patrimonio neto">
        <span class="v-secundario !text-[15px]">Patrimonio neto</span>
        <x-money :cents="$total['neto']" class="mt-1 block text-[34px] font-semibold leading-tight tracking-tight text-ink lg:text-[40px]" />
        @if ($cambio !== null)
            <p class="m-0 text-[15px]"><x-money :cents="$cambio" signo color /> <span class="text-muted">este mes</span></p>
        @endif
        <x-grafica-linea :puntos="$evolucion" etiqueta="Evolución del patrimonio neto" class="mt-3 h-24 lg:h-36" />
    </section>

    {{-- Cuentas apiladas --}}
    @if (count($pila))
        <div class="max-lg:order-2">
        <div class="v-seccion">
            <h2>Cuentas</h2>
            <a href="{{ route('finanzas.cuentas', ['organizar' => 1]) }}" class="v-liga">Organizar</a>
        </div>
        {{-- Tarjetas en fila con scroll horizontal; tocar una abre su detalle. Al final, las ocultas y "Organizar". --}}
        <div class="-mx-4 flex snap-x snap-mandatory scroll-px-4 gap-2.5 overflow-x-auto px-4 pb-1 [scrollbar-width:none] lg:mx-0 lg:grid lg:grid-cols-3 lg:overflow-visible lg:px-0 [&::-webkit-scrollbar]:hidden">
            @foreach ($pila as $c)
                <a href="{{ route('finanzas.cuentas.show', $c['id']) }}"
                    class="relative flex h-[104px] w-[158px] shrink-0 snap-start lg:w-auto flex-col justify-between overflow-hidden rounded-[20px] p-3.5 text-white no-underline active:scale-[.98] transition-transform"
                    style="background: {{ $c['color'] }}">
                    <span class="block truncate text-[14px] font-medium leading-tight">{{ $c['nombre'] }}</span>
                    <span class="block">
                        <x-money :cents="$c['esDeuda'] ? $c['valor'] : $c['disponible']" class="block text-[18px] font-semibold leading-tight" />
                        @if ($c['apartado'] > 0 && $c['valor'] > 0)
                            <span class="mt-1.5 flex h-1 gap-[3px]" aria-hidden="true">
                                <span class="rounded-full bg-white" style="flex: {{ max(0, $c['disponible']) }} 1 0"></span>
                                <span class="rounded-full bg-white/45" style="flex: {{ $c['apartado'] }} 1 0"></span>
                            </span>
                        @else
                            <span class="block truncate text-[12px] opacity-80">{{ $c['rotulo'] }}</span>
                        @endif
                    </span>
                </a>
            @endforeach
            <a href="{{ route('finanzas.cuentas', ['organizar' => 1]) }}"
                class="{{ $ocultas ? '' : 'lg:hidden' }} flex h-[104px] w-[104px] shrink-0 snap-start flex-col items-center justify-center gap-1.5 rounded-[20px] bg-surface lg:w-auto text-center text-[13px] text-azul no-underline">
                <x-lucide-arrow-up-down class="h-5 w-5" />
                <span>{{ $ocultas ? ($ocultas === 1 ? '1 oculta' : $ocultas . ' ocultas') : 'Organizar' }}</span>
            </a>
        </div>
        </div>
    @endif

    {{-- Todo el dinero por grupo --}}
    <div class="max-lg:order-3">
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
    </div>

    {{-- Últimos movimientos --}}
    @if (count($recientes))
        <div class="max-lg:order-7">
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
        </div>
    @endif
</div>

<div class="max-lg:contents lg:-mt-[26px]">
    {{-- Lo que pide atención --}}
    @if ($avisos)
        <div @class(['max-lg:order-4', 'max-lg:hidden' => ! $avisosCelular])>
        <div class="v-seccion"><h2>Pendiente</h2></div>
        <ul class="v-lista">
            @foreach ($avisos as $a)
                <li @class(['lg:block hidden' => ! empty($a['escritorio'])])>
                    <a href="{{ $a['href'] }}" class="v-fila">
                        <span class="v-teja" style="background: {{ $a['color'] }}"><x-dynamic-component :component="'lucide-' . $a['icono']" class="h-[18px] w-[18px]" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate">{{ $a['texto'] }}</span>
                            <span class="v-secundario block truncate">{{ $a['sub'] }}</span>
                        </span>
                        @if ($a['monto'] !== null)
                            <x-money :cents="$a['monto']" />
                        @else
                            <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-muted" />
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
        </div>
    @endif

    {{-- Este mes --}}
    <div class="max-lg:order-5">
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

    </div>

    {{-- Presupuesto: lo que queda hasta fin de mes y en qué cuidarse --}}
    <ul class="v-lista v-lista-teja mt-3 max-lg:order-6">
        <li>
            <a href="{{ route('finanzas.presupuesto') }}" class="v-fila min-h-[60px]">
                <span class="v-teja bg-[#B9731F]"><x-lucide-chart-pie class="h-[18px] w-[18px]" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block">Presupuesto</span>
                    @if ($presupuesto['items'])
                        <span class="v-secundario block truncate">Te quedan <x-money :cents="$presupuesto['quedaMes']" /> hasta fin de mes</span>
                        @if ($presupuesto['nota'])
                            <span class="v-secundario block truncate {{ $presupuesto['notaPasado'] ? '!text-loss' : '!text-[#8F5A12] dark:!text-[#E9B36C]' }}">{{ $presupuesto['nota'] }}</span>
                        @endif
                    @else
                        <span class="v-secundario block truncate">Dale un monto a cada categoría</span>
                    @endif
                </span>
                <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-muted" />
            </a>
        </li>
        <li>
            <a href="{{ route('finanzas.ingresos') }}" class="v-fila min-h-[60px]">
                <span class="v-teja bg-[#2E7D5B]"><x-lucide-arrow-down-left class="h-[18px] w-[18px]" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block">Ingresos</span>
                    <span class="v-secundario block truncate {{ $ingresos['pendientes'] ? '!text-[#8F5A12] dark:!text-[#E9B36C]' : '' }}">
                        {{ $ingresos['pendientes'] ? 'Por repartir: ' . implode(', ', $ingresos['pendientes']) : ($ingresos['fuentes'] ? 'Todo repartido' : 'De dónde te llega y a dónde va') }}
                    </span>
                </span>
                <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-muted" />
            </a>
        </li>
        <li>
            <a href="{{ route('finanzas.fijos') }}" class="v-fila min-h-[60px]">
                <span class="v-teja bg-[#5D6472]"><x-lucide-repeat class="h-[18px] w-[18px]" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block">Gastos fijos</span>
                    <span class="v-secundario block truncate">{{ $fijos['pie'] ?? 'Lo que pagas cada mes' }}</span>
                    @if ($fijos['aviso'])
                        <span class="v-secundario block truncate !text-[#8F5A12] dark:!text-[#E9B36C]">{{ $fijos['aviso'] }}</span>
                    @endif
                </span>
                <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-muted" />
            </a>
        </li>
    </ul>

    {{-- Próximos vencimientos de las inversiones (solo computadora) --}}
    @if (count($vencimientos))
        <div class="hidden lg:block">
        <div class="v-seccion">
            <h2>Próximos vencimientos</h2>
            <a href="{{ route('finanzas.plazos') }}" class="v-liga">Inversiones</a>
        </div>
        <ul class="v-lista">
            @foreach ($vencimientos as $i)
                <li>
                    <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="v-fila">
                        <span class="flex h-[30px] w-[30px] shrink-0 flex-col items-center justify-center rounded-[8px] bg-soft text-ink">
                            <span class="cifra text-[13px] font-semibold leading-none">{{ \Carbon\CarbonImmutable::parse($i['vence'])->day }}</span>
                            <span class="text-[9px] uppercase leading-none text-muted">{{ $fecha($i['vence'], 'MMM') }}</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate">{{ $i['nombre'] }}</span>
                            <span class="v-secundario block truncate">{{ ucfirst($cuando($i['diasRestantes'])) }} · {{ $i['tasaTexto'] }}</span>
                        </span>
                        <x-money :cents="$i['capital']" />
                    </a>
                </li>
            @endforeach
        </ul>
        </div>
    @endif
</div>
</div>
