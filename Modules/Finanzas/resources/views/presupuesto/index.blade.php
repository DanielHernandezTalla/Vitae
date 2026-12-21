{{--
    Presupuesto por categoría (fase R4): cuánto queda hasta fin de mes, el historial y cada categoría agrupada por su
    periodo (semana, quincena o mes) con su barra. Tocar una abre la hoja para cambiar el monto o el periodo, o quitarlo.
    Los formularios funcionan sin JS (PUT/DELETE y redirect); Alpine solo abre la hoja con los datos de la fila.
    Recibe $p (Presupuesto::actual) y $historial (Presupuesto::historial).
--}}
@php
    use App\Support\Dinero;
    use Carbon\CarbonImmutable;
    use Modules\Finanzas\Entities\CategoryBudget;
    use Modules\Finanzas\Services\Presupuesto;

    $dia = fn ($f) => CarbonImmutable::parse($f)->locale('es_MX')->isoFormat('dddd D');
    $reinicia = fn ($g) => $g['periodo'] === 'week'
        ? 'Se reinicia el ' . $dia($g['reinicia'])
        : 'Se reinicia el ' . CarbonImmutable::parse($g['reinicia'])->locale('es_MX')->isoFormat('D [de] MMMM');
    $finMes = $p['hoy']->endOfMonth()->locale('es_MX')->isoFormat('D [de] MMMM');
    $vuelta = 201;
@endphp

<x-vitae-layout titulo="Presupuesto" seccion="finanzas" subtitulo="Cuánto le das a cada categoría y cuánto te queda"
    :botones="$p['sinPresupuesto'] ? [['name' => 'Agregar presupuesto', 'icon' => 'plus-lg', 'href' => '#agregar', 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'presupuesto:nuevo\'))']] : []">

    <div x-data="{
            form: null,
            editar(c) { this.form = { ...c, monto: c.monto }; window.abrirHoja('presupuesto') },
            nuevo() { this.form = { id: @js($p['sinPresupuesto'][0]['id'] ?? null), nombre: null, periodo: 'month', monto: '', nueva: true }; window.abrirHoja('presupuesto') },
        }" @presupuesto:nuevo.window="nuevo()" class="mx-auto max-w-3xl">

        @if ($p['items'])
            <section class="v-tarjeta flex items-center gap-[18px]" aria-label="Lo que te queda">
                <svg width="104" height="104" viewBox="0 0 76 76" class="shrink-0" role="img" aria-label="Llevas {{ $p['porcentaje'] }} % de lo presupuestado en los periodos de hoy">
                    <circle cx="38" cy="38" r="32" fill="none" class="stroke-soft" stroke-width="8" />
                    <circle cx="38" cy="38" r="32" fill="none" class="stroke-azul" stroke-width="8" stroke-linecap="round" stroke-dasharray="{{ $p['porcentaje'] * $vuelta / 100 }} 300" transform="rotate(-90 38 38)" />
                    <text x="38" y="43" text-anchor="middle" font-size="14" font-weight="600" class="fill-ink">{{ $p['porcentaje'] }}%</text>
                </svg>
                <div class="min-w-0">
                    <span class="v-secundario block !text-[15px]">Te quedan</span>
                    <x-money :cents="$p['quedaMes']" class="block text-[32px] font-semibold leading-tight tracking-tight" />
                    <span class="v-secundario">hasta el {{ $finMes }}</span>
                </div>
            </section>
        @else
            <section class="v-tarjeta">
                <x-estado-vacio texto="Dale a cada categoría de gasto un monto por semana, quincena o mes y aquí verás cuánto te queda.">
                    @if ($p['sinPresupuesto'])
                        <button type="button" class="v-btn-secundario" @click="nuevo()">Agregar presupuesto</button>
                    @endif
                </x-estado-vacio>
            </section>
        @endif

        @if ($historial['meses'])
            <ul class="v-lista v-lista-teja mt-3">
                <li>
                    <a href="{{ route('finanzas.presupuesto.historial') }}" class="v-fila min-h-[60px]">
                        <span class="v-teja bg-[#6A54B8]"><x-lucide-chart-column class="h-[18px] w-[18px]" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block">Historial</span>
                            <span class="v-secundario block truncate">
                                @if ($historial['pasados'])
                                    Cumpliste {{ $historial['cumplidos'] }} de {{ $historial['pasados'] }} {{ $historial['pasados'] === 1 ? 'mes' : 'meses' }}
                                @else
                                    Presupuestado contra lo que gastas, mes por mes
                                @endif
                            </span>
                        </span>
                        <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-muted" />
                    </a>
                </li>
            </ul>
        @endif

        @foreach ($p['grupos'] as $g)
            <div class="v-seccion">
                <h2>{{ $g['titulo'] }}</h2>
                <span class="v-secundario">{{ $reinicia($g) }}</span>
            </div>
            <ul class="v-lista v-lista-teja">
                @foreach ($g['items'] as $c)
                    @php
                        $tono = ['pasado' => 'text-loss', 'cerca' => 'text-[#8F5A12] dark:text-[#E9B36C]', 'bien' => 'text-muted'][$c['estado']];
                        $barra = ['pasado' => 'bg-loss', 'cerca' => 'bg-[#C98324] dark:bg-[#D9963C]', 'bien' => 'bg-azul'][$c['estado']];
                        $datos = ['id' => $c['id'], 'nombre' => $c['nombre'], 'periodo' => $c['periodo'], 'monto' => Dinero::aTexto($c['centavos']), 'gastado' => Dinero::formato($c['gastado'])];
                    @endphp
                    <li>
                        <button type="button" class="v-fila !items-start !py-[13px]" @click="editar(@js($datos))" aria-label="Cambiar el presupuesto de {{ $c['nombre'] }}">
                            <span class="v-teja text-base" style="background: {{ $c['color'] ?? '#8E8E93' }}33">{{ $c['icono'] ?: '•' }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline justify-between gap-3">
                                    <span class="truncate">{{ $c['nombre'] }}</span>
                                    <span class="cifra shrink-0 text-[15px] {{ $tono }}">
                                        {{ $c['queda'] < 0 ? 'Te pasaste ' . Dinero::formato(-$c['queda']) : 'Quedan ' . Dinero::formato($c['queda']) }}
                                    </span>
                                </span>
                                <span class="my-[7px] block h-1.5 overflow-hidden rounded-full bg-soft"><span class="block h-full rounded-full {{ $barra }}" style="width: {{ min(100, $c['porcentaje']) }}%"></span></span>
                                <span class="v-secundario cifra block !text-[13px]">
                                    {{ Dinero::formato($c['gastado']) }} de {{ Dinero::formato($c['centavos']) }}{{ $c['estado'] === 'cerca' ? ' · vas en ' . $c['porcentaje'] . ' %' : '' }}
                                </span>
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endforeach

        @if ($p['sinPresupuesto'] && $p['items'])
            <ul class="v-lista mt-3" id="agregar">
                <li>
                    <button type="button" class="v-fila text-azul" @click="nuevo()">
                        <span class="grid h-8 w-8 place-items-center"><x-lucide-plus class="h-5 w-5" /></span>
                        <span class="flex-1">Agregar presupuesto</span>
                    </button>
                </li>
            </ul>
        @endif
        <p class="v-secundario m-0 mt-2.5 px-4">Toca una categoría para cambiar cuánto le das y cada cuándo. Te aviso cuando llegues al {{ Presupuesto::UMBRAL }} % y si te pasas. Las categorías se crean en Ajustes.</p>

        <x-bottom-sheet nombre="presupuesto" titulo="Presupuesto">
            <template x-if="form">
                <div class="space-y-5">
                    <form method="POST" :action="'{{ url('/finanzas/presupuesto') }}/' + form.id" class="space-y-5">
                        @csrf
                        @method('PUT')
                        <h2 class="m-0 text-center text-[17px] font-semibold" x-text="form.nueva ? 'Agregar presupuesto' : 'Presupuesto de ' + form.nombre"></h2>

                        <template x-if="form.nueva">
                            <div>
                                <label for="presupuesto-categoria" class="mb-1.5 block text-sm font-bold text-ink">Categoría</label>
                                <select id="presupuesto-categoria" x-model.number="form.id" class="v-campo">
                                    @foreach ($p['sinPresupuesto'] as $c)
                                        <option value="{{ $c['id'] }}">{{ $c['icono'] }} {{ $c['nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>

                        <div class="v-selector" role="radiogroup" aria-label="Cada cuándo">
                            @foreach (CategoryBudget::PERIODOS as $clave => $texto)
                                <button type="button" role="radio" :aria-selected="form.periodo === '{{ $clave }}'" :aria-checked="form.periodo === '{{ $clave }}'" @click="form.periodo = '{{ $clave }}'">{{ $texto }}</button>
                            @endforeach
                        </div>
                        <input type="hidden" name="period" :value="form.periodo">

                        <div>
                            <label for="presupuesto-monto" class="mb-1.5 block text-sm font-bold text-ink"
                                x-text="{ week: '¿Cuánto por semana?', fortnight: '¿Cuánto por quincena?', month: '¿Cuánto al mes?' }[form.periodo]"></label>
                            <input id="presupuesto-monto" name="amount" x-model="form.monto" inputmode="decimal" required class="v-campo cifra !text-2xl" placeholder="0.00">
                            <p class="m-0 mt-1.5 text-[13px] text-muted" x-show="!form.nueva" x-text="'Llevas ' + form.gastado + ' en el periodo de hoy. El cambio vale desde el inicio de este periodo.'"></p>
                        </div>

                        <button type="submit" class="v-btn-principal w-full" x-text="form.nueva ? 'Agregar' : 'Guardar'"></button>
                    </form>

                    <form method="POST" x-show="!form.nueva" :action="'{{ url('/finanzas/presupuesto') }}/' + form.id" class="text-center">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="v-liga !text-loss">Quitar el presupuesto</button>
                    </form>
                </div>
            </template>
        </x-bottom-sheet>
    </div>
</x-vitae-layout>
