{{--
    Reparto de una fuente de ingreso (fase R4): cuánto llega y cada cuándo, la barra de cómo se reparte, cada destino
    (porcentaje o cantidad, con lo que le toca de lo que llega normalmente), lo que se queda en la cuenta y la vista
    previa de cómo se propondrá. Tocar un destino abre la hoja para cambiarlo o quitarlo.
    Recibe $fuente, $propuesta (Reparto::propuesta sobre $base), $base, $destinos y $catalogo.
--}}
@php
    use App\Support\Dinero;
    use Modules\Finanzas\Entities\IncomeSource;

    $paleta = ['#2D6BE4', '#2F8F5B', '#B9731F', '#6A54B8', '#C2410C', '#0E7490', '#8E4450'];
    $lineas = collect($propuesta['lineas'])->values()->map(fn ($l, $i) => $l + ['tono' => $paleta[$i % count($paleta)]])->all();
    $cuenta = $fuente->account->name;
    $mal = $base > 0 && $propuesta['queda'] < 0;
    $datosFuente = ['id' => $fuente->id, 'name' => $fuente->name, 'account_id' => (int) $fuente->account_id, 'category_id' => (int) $fuente->category_id, 'frequency' => $fuente->frequency, 'amount' => Dinero::aTexto($fuente->amount_cents)];
    $vista = [
        'id' => 0, 'fuente' => $fuente->name, 'monto' => $base, 'cuenta' => $cuenta, 'cuando' => 'hoy', 'url' => '#', 'prueba' => true,
        'lineas' => array_map(fn ($l) => array_merge($l, ['color' => $l['tono']]), $lineas),
    ];
    $libre = ['week' => 'Libre para tus gastos de la semana', 'fortnight' => 'Libre para tus gastos de la quincena', 'month' => 'Libre para tus gastos del mes', 'other' => 'Libre para tus gastos'][$fuente->frequency];
@endphp

<x-vitae-layout :titulo="$fuente->name" seccion="finanzas" subtitulo="A dónde va cada parte de este ingreso"
    :botones="[['name' => 'Editar ingreso', 'icon' => 'pencil', 'href' => '#editar', 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'ingresos:fuente\', { detail: ' . json_encode($datosFuente) . ' }))']]">

    <div class="mx-auto max-w-3xl" x-data="{
            r: null,
            base: @js($base),
            editar(r) { this.r = { ...r }; window.abrirHoja('regla') },
            nueva() { this.r = { id: null, destino: @js(collect($destinos)->first(fn ($d) => $d['cuenta'] !== (int) $fuente->account_id)['clave'] ?? ($destinos[0]['clave'] ?? '')), kind: 'percent', texto: '' }; window.abrirHoja('regla') },
            get valor() { const v = parseFloat(String(this.r?.texto ?? '').replace(/[,$%\s]/g, '')); return isNaN(v) ? 0 : v },
            get aviso() {
                if (!this.r) return '';
                if (this.r.kind === 'percent') {
                    if (this.valor > 100) return 'Máximo 100 %';
                    return this.valor && this.base ? 'Son ' + dinero(Math.round(this.base * this.valor / 100)) + ' de cada pago de ' + dinero(this.base) : 'Un porcentaje de lo que llegue cada vez';
                }
                if (!this.valor) return 'La misma cantidad cada vez';
                return this.base ? (Math.round(this.valor * 100) > this.base ? 'Es más de lo que llega normalmente (' + dinero(this.base) + ')' : 'Es el ' + Math.round(this.valor * 10000 / this.base) + ' % de ' + dinero(this.base)) : 'La misma cantidad cada vez';
            },
        }">

        <section class="v-tarjeta">
            <span class="v-secundario block !text-[15px]">{{ IncomeSource::FRECUENCIAS[$fuente->frequency] }}, entra a {{ $cuenta }}</span>
            @if ($base)
                <x-money :cents="$base" class="block text-[34px] font-semibold leading-tight tracking-tight" />
                <div class="mb-2.5 mt-3 flex h-2 gap-[3px]" aria-hidden="true">
                    @foreach ($lineas as $l)
                        @if ($l['monto'] > 0)
                            <span class="rounded" style="flex: {{ $l['monto'] }} 1 0; background: {{ $l['tono'] }}"></span>
                        @endif
                    @endforeach
                    @if ($propuesta['queda'] > 0)
                        <span class="rounded bg-soft" style="flex: {{ $propuesta['queda'] }} 1 0"></span>
                    @endif
                </div>
                <span class="v-secundario">Si llega otra cantidad, los porcentajes se ajustan solos.</span>
            @else
                <p class="m-0 text-[28px] font-semibold leading-tight tracking-tight">Cada vez es distinto</p>
                <span class="v-secundario">Los porcentajes se calculan con lo que llegue. Si casi siempre es lo mismo, <button type="button" class="v-liga !text-[15px]" @click="window.dispatchEvent(new CustomEvent('ingresos:fuente', { detail: @js($datosFuente) }))">escribe cuánto</button>.</span>
            @endif
        </section>

        <div class="v-seccion">
            <h2>A dónde va</h2>
            @if ($base && $lineas)
                <span class="v-secundario cifra">{{ Dinero::formato($propuesta['usado']) }} de {{ Dinero::formato($base) }}</span>
            @endif
        </div>
        <ul class="v-lista v-lista-teja">
            @foreach ($lineas as $l)
                <li>
                    <button type="button" class="v-fila min-h-[62px]" @click="editar(@js(['id' => $l['id'], 'destino' => $l['clave'], 'kind' => $l['kind'], 'texto' => $l['texto'], 'url' => route('finanzas.ingresos.reglas.update', $l['id'])]))">
                        <span class="v-teja text-white" style="background: {{ $l['tono'] }}">
                            @if (str_starts_with($l['clave'], 'ap:'))
                                <x-lucide-piggy-bank class="h-[18px] w-[18px]" />
                            @else
                                <x-lucide-arrow-left-right class="h-[18px] w-[18px]" />
                            @endif
                        </span>
                        <span class="min-w-0 flex-1 text-left">
                            <span class="block truncate">{{ $l['nombre'] }}</span>
                            <span class="v-secundario block truncate {{ $l['activa'] ? '' : '!text-loss' }}">{{ $l['sub'] }}</span>
                        </span>
                        <span class="text-right">
                            <span class="cifra block">{{ $l['valor'] }}</span>
                            <span class="v-secundario cifra block !text-[13px]">{{ $l['kind'] === 'percent' ? ($base ? Dinero::formato($l['monto']) : 'de lo que llegue') : 'Fija' }}</span>
                        </span>
                    </button>
                </li>
            @endforeach
            <li>
                <button type="button" class="v-fila text-azul" @click="nueva()" @disabled(! $destinos)>
                    <span class="grid h-8 w-8 place-items-center"><x-lucide-plus class="h-5 w-5" /></span>
                    <span class="flex-1 text-left">Agregar destino</span>
                </button>
            </li>
        </ul>

        <ul class="v-lista mt-3">
            <li class="v-fila min-h-[62px]">
                <span class="min-w-0 flex-1">
                    <span class="block">Se queda en {{ $cuenta }}</span>
                    <span class="v-secundario block {{ $mal ? '!text-loss' : '' }}">{{ $mal ? 'Repartes más de lo que llega. Baja algún destino.' : $libre }}</span>
                </span>
                @if ($base)
                    <x-money :cents="$propuesta['queda']" class="font-semibold {{ $mal ? 'text-loss' : '' }}" />
                @endif
            </li>
        </ul>
        @if ($lineas && $base)
            <button type="button" class="v-liga mx-4 mt-2 block" @click="window.dispatchEvent(new CustomEvent('ingresos:repartir', { detail: @js($vista) }))">Ver cómo te lo voy a proponer</button>
        @endif
        <p class="v-secundario m-0 mt-2.5 px-4">Cuando anotes {{ $fuente->name }} como ingreso, eliges en la captura “Es de {{ $fuente->name }}” y te propongo este reparto. Nada se mueve hasta que lo apruebas.</p>

        {{-- Hoja de un destino del reparto --}}
        <x-bottom-sheet nombre="regla" titulo="Destino">
            <template x-if="r">
                <div class="space-y-4">
                    <form method="POST" :action="r.id ? r.url : '{{ route('finanzas.ingresos.reglas.store', $fuente) }}'" class="space-y-4">
                        @csrf
                        <template x-if="r.id"><input type="hidden" name="_method" value="PUT"></template>
                        <h2 class="m-0 text-center text-[17px] font-semibold" x-text="r.id ? 'Cambiar destino' : 'Agregar destino'"></h2>
                        <div>
                            <label for="regla-destino" class="mb-1.5 block text-sm font-bold text-ink">A dónde va</label>
                            <select id="regla-destino" name="destino" x-model="r.destino" class="v-campo">
                                @foreach (collect($destinos)->groupBy('grupo') as $grupo => $lista)
                                    <optgroup label="{{ $grupo }}">
                                        @foreach ($lista as $d)
                                            <option value="{{ $d['clave'] }}" @disabled($d['clave'] === 'c:' . $fuente->account_id)>{{ $d['nombre'] }}{{ $d['esDeuda'] ? ' (pago)' : '' }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div class="v-selector" role="radiogroup" aria-label="Cómo se calcula">
                            <button type="button" role="radio" :aria-checked="r.kind === 'percent'" :aria-selected="r.kind === 'percent'" @click="r.kind = 'percent'">Porcentaje</button>
                            <button type="button" role="radio" :aria-checked="r.kind === 'fixed'" :aria-selected="r.kind === 'fixed'" @click="r.kind = 'fixed'">Cantidad</button>
                        </div>
                        <input type="hidden" name="kind" :value="r.kind">
                        <div>
                            <label for="regla-valor" class="mb-1.5 block text-sm font-bold text-ink" x-text="r.kind === 'percent' ? '¿Qué porcentaje?' : '¿Cuánto cada vez?'"></label>
                            <div class="relative">
                                <input id="regla-valor" name="value" x-model="r.texto" inputmode="decimal" required class="v-campo cifra !text-2xl" :class="r.kind === 'percent' ? 'pr-10' : 'pl-8'" placeholder="0">
                                <span class="pointer-events-none absolute top-1/2 -translate-y-1/2 text-xl text-muted" :class="r.kind === 'percent' ? 'right-4' : 'left-4'" x-text="r.kind === 'percent' ? '%' : '$'"></span>
                            </div>
                            <p class="m-0 mt-1.5 text-[13px]" :class="aviso.startsWith('Máximo') || aviso.startsWith('Es más') ? 'text-loss' : 'text-muted'" x-text="aviso"></p>
                        </div>
                        <button type="submit" class="v-btn-principal w-full" x-text="r.id ? 'Guardar' : 'Agregar'"></button>
                    </form>
                    <template x-if="r.id">
                        <form method="POST" :action="r.url" class="text-center">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="v-liga !text-loss">Quitar de este reparto</button>
                        </form>
                    </template>
                </div>
            </template>
        </x-bottom-sheet>

        @include('finanzas::ingresos.partials.hoja-repartir')
        @include('finanzas::ingresos.partials.hoja-fuente')
    </div>
</x-vitae-layout>
