{{--
    Ingresos (fase R4): lo que entró este mes, lo que falta por repartir (con su botón Repartir), tus fuentes de ingreso
    (cada una abre su reparto) y los recientes. ?repartir=<id> abre la hoja de ese ingreso (al anotarlo desde la captura).
    Recibe $mes, $nombreMes, $pendientes (Reparto::pendienteJson), $abrir, $fuentes, $recientes y $catalogo.
--}}
@php
    use App\Support\Dinero;

    $porRepartir = array_sum(array_column($pendientes, 'monto'));
@endphp

<x-vitae-layout titulo="Ingresos" seccion="finanzas" subtitulo="De dónde te llega dinero y a dónde va cada parte"
    :botones="[['name' => 'Agregar ingreso', 'icon' => 'plus-lg', 'href' => '#agregar', 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'ingresos:fuente\'))']]">

    <div class="mx-auto max-w-3xl" x-data x-init="@if ($abrir) $nextTick(() => window.dispatchEvent(new CustomEvent('ingresos:repartir', { detail: @js(collect($pendientes)->firstWhere('id', $abrir)) }))) @endif">
        <section class="v-tarjeta">
            <span class="v-secundario block !text-[15px]">En {{ $nombreMes }} te han entrado</span>
            <x-money :cents="$mes" class="block text-[34px] font-semibold leading-tight tracking-tight" />
            <span class="v-secundario {{ $porRepartir ? '!text-[#8F5A12] dark:!text-[#E9B36C]' : '' }}">
                {{ $porRepartir ? 'Por repartir: ' . Dinero::formato($porRepartir) : ($fuentes ? 'Todo repartido' : 'Agrega de dónde te llega dinero y te propongo a dónde va cada parte') }}
            </span>
        </section>

        @if ($pendientes)
            <div class="v-seccion"><h2>Por repartir</h2></div>
            <ul class="v-lista v-lista-teja">
                @foreach ($pendientes as $p)
                    <li class="v-fila min-h-[64px]">
                        <span class="v-teja text-base" style="background: {{ $p['color'] ?? '#2E7D5B' }}33">{{ $p['icono'] ?: '💰' }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate">{{ $p['fuente'] }}</span>
                            <span class="v-secundario cifra block truncate">{{ Dinero::formato($p['monto']) }} · entró {{ $p['cuando'] }}</span>
                        </span>
                        <button type="button" class="v-btn-principal !min-h-[36px] !px-4 !text-[15px]"
                            @click="window.dispatchEvent(new CustomEvent('ingresos:repartir', { detail: @js($p) }))">Repartir</button>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="v-seccion"><h2>Tus ingresos</h2></div>
        <ul class="v-lista v-lista-teja" id="agregar">
            @foreach ($fuentes as $f)
                <li>
                    <a href="{{ $f['url'] }}" class="v-fila min-h-[60px]">
                        <span class="v-teja text-base" style="background: {{ $f['color'] ?? '#2E7D5B' }}33">{{ $f['icono'] ?: '💰' }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate">{{ $f['nombre'] }}</span>
                            <span class="v-secundario block truncate">{{ $f['sub'] }}</span>
                        </span>
                        @if ($f['monto'])
                            <x-money :cents="$f['monto']" class="text-muted" />
                        @endif
                        <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-muted" />
                    </a>
                </li>
            @endforeach
            <li>
                <button type="button" class="v-fila text-azul" @click="window.dispatchEvent(new CustomEvent('ingresos:fuente'))">
                    <span class="grid h-8 w-8 place-items-center"><x-lucide-plus class="h-5 w-5" /></span>
                    <span class="flex-1 text-left">Agregar ingreso</span>
                </button>
            </li>
        </ul>
        <p class="v-secundario m-0 mt-2.5 px-4">Cuando anotas uno de estos ingresos te propongo a dónde va cada parte, y nada se mueve hasta que lo apruebas.</p>

        @if ($recientes)
            <div class="v-seccion"><h2>Recientes</h2></div>
            <ul class="v-lista v-lista-teja">
                @foreach ($recientes as $m)
                    <li class="v-fila">
                        <span class="v-teja text-base" style="background: {{ $m['color'] ?? '#2E7D5B' }}33">{{ $m['icono'] ?: '💰' }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate">{{ $m['fuente'] }}</span>
                            <span class="v-secundario block truncate">{{ $m['sub'] }}</span>
                        </span>
                        <x-money :cents="$m['monto']" signo class="text-gain" />
                    </li>
                @endforeach
            </ul>
        @endif

        @include('finanzas::ingresos.partials.hoja-repartir')
        @include('finanzas::ingresos.partials.hoja-fuente')
    </div>
</x-vitae-layout>
