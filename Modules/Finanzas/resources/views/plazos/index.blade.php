{{--
    Inversiones a plazo: por liquidar, intereses por cobrar, las vivas con su avance e historial de liquidadas con la
    ganancia real contra la estimada. "Nueva inversión" abre la hoja (?nueva=1 también).
    Celular (Diseño móvil): el total invertido arriba y las inversiones como lista con su avance.
--}}
@php
    use Carbon\CarbonImmutable;

    $fecha = fn ($f, $formato = 'D MMM YYYY') => CarbonImmutable::parse($f)->locale('es_MX')->isoFormat($formato);
@endphp

<x-vitae-layout titulo="Inversiones" seccion="finanzas" subtitulo="CETES, pagarés y lo que tienes a plazo"
    :botones="[['name' => 'Nueva inversión', 'icon' => 'plus-lg', 'href' => route('finanzas.plazos', ['nueva' => 1]), 'onclick' => 'event.preventDefault(); window.abrirHoja(\'nueva-inversion\')']]">

    <div x-data x-init="@if (request()->boolean('nueva') || ($errors->any() && old('term_days'))) $nextTick(() => window.abrirHoja('nueva-inversion')) @endif" class="mx-auto max-w-3xl space-y-4">

        {{-- ===== Celular ===== --}}
        @if (count($vivas) || count($porLiquidar))
            <div class="lg:hidden">
                <section class="v-tarjeta" aria-label="Total a plazo">
                    <span class="v-secundario block">Invertido a plazo</span>
                    <x-money :cents="collect($vivas)->sum('capital')" class="block text-[34px] font-semibold leading-tight tracking-tight text-ink" />
                    <span class="text-[15px] text-muted">Llevas <x-money :cents="collect($vivas)->sum('ganadoALaFecha')" class="text-gain" /> de <x-money :cents="collect($vivas)->sum('estimado')" /> estimado</span>
                </section>

                @if (count($porLiquidar) || count($porCobrar))
                    <div class="v-seccion"><h2>Por atender</h2></div>
                    <ul class="v-lista">
                        @foreach ($porLiquidar as $i)
                            <li>
                                <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="v-fila">
                                    <span class="v-teja bg-gold text-[#1E2A44]"><x-lucide-calendar-check class="h-[18px] w-[18px]" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate">{{ $i['nombre'] }}</span>
                                        <span class="v-secundario block truncate">Venció el {{ $fecha($i['vence'], 'D MMM') }} · {{ $i['cuenta'] }}</span>
                                    </span>
                                    <span class="text-[15px] text-azul">Liquidar</span>
                                </a>
                            </li>
                        @endforeach
                        @foreach ($porCobrar as $i)
                            <li>
                                <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="v-fila">
                                    <span class="v-teja bg-gain text-white"><x-lucide-hand-coins class="h-[18px] w-[18px]" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate">{{ $i['nombre'] }}</span>
                                        <span class="v-secundario block truncate">Interés del {{ $fecha($i['mensual']['siguiente'], 'D MMM') }}</span>
                                    </span>
                                    <span class="text-[15px] text-azul">Cobrar</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if (count($vivas))
                    <div class="v-seccion"><h2>Vigentes</h2></div>
                    <ul class="v-lista">
                        @foreach ($vivas as $i)
                            <li>
                                <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="v-fila !py-2.5">
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-baseline justify-between gap-3">
                                            <span class="truncate">{{ $i['nombre'] }}</span>
                                            <x-money :cents="$i['capital']" class="shrink-0" />
                                        </span>
                                        <span class="v-secundario flex justify-between gap-3">
                                            <span class="truncate">{{ $i['cuenta'] }} · {{ $i['tasaTexto'] }}</span>
                                            <span class="shrink-0 text-gain">+{{ \App\Support\Dinero::formato($i['ganadoALaFecha']) }}</span>
                                        </span>
                                        <span class="mt-1.5 block h-1 overflow-hidden rounded-full bg-soft dark:bg-[#2C2C2E]"><span class="block h-full rounded-full bg-azul" style="width: {{ $i['avance'] }}%"></span></span>
                                        <span class="v-secundario mt-1 block !text-[13px]">Vence el {{ $fecha($i['vence'], 'D MMM') }} · {{ $i['diasRestantes'] === 1 ? 'falta 1 día' : 'faltan ' . $i['diasRestantes'] . ' días' }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        @if (count($porLiquidar) || count($porCobrar))
            <section class="v-tarjeta border-gold/60 max-lg:!hidden" aria-label="Por atender">
                <span class="v-etiqueta mb-2"><x-lucide-sparkle class="h-3.5 w-3.5 text-gold" /> Por atender</span>
                <ul class="space-y-1">
                    @foreach ($porLiquidar as $i)
                        <li>
                            <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="flex min-h-[56px] items-center gap-3 rounded-xl px-2 no-underline hover:bg-soft/50">
                                <x-lucide-calendar-check class="h-5 w-5 shrink-0 text-gold" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[15px] font-semibold text-ink">{{ $i['nombre'] }}</span>
                                    <span class="block text-[13px] text-muted">Por liquidar · venció el {{ $fecha($i['vence'], 'D MMM') }} · {{ $i['cuenta'] }}</span>
                                </span>
                                <span class="v-btn-suave !min-h-[36px] !px-3 !text-sm">Liquidar</span>
                            </a>
                        </li>
                    @endforeach
                    @foreach ($porCobrar as $i)
                        <li>
                            <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="flex min-h-[56px] items-center gap-3 rounded-xl px-2 no-underline hover:bg-soft/50">
                                <x-lucide-hand-coins class="h-5 w-5 shrink-0 text-gain" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[15px] font-semibold text-ink">{{ $i['nombre'] }}</span>
                                    <span class="block text-[13px] text-muted">Interés por cobrar del {{ $fecha($i['mensual']['siguiente'], 'D MMM') }}</span>
                                </span>
                                <span class="v-btn-suave !min-h-[36px] !px-3 !text-sm">Cobrar</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section aria-label="Inversiones vivas" class="space-y-3 {{ count($vivas) ? 'max-lg:hidden' : '' }}">
            @forelse ($vivas as $i)
                <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="v-tarjeta block space-y-3 no-underline transition-colors hover:border-ink/30">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="block truncate text-base font-bold text-ink">{{ $i['nombre'] }}</span>
                            <span class="block text-[13px] text-muted">{{ $i['cuenta'] }} · {{ $i['tasaTexto'] }} · {{ $i['dias'] }} días · {{ $i['pagoTexto'] }}</span>
                        </div>
                        <x-money :cents="$i['capital']" class="text-lg font-bold text-ink" />
                    </div>
                    <div>
                        <div class="v-avance"><span style="width: {{ $i['avance'] }}%"></span></div>
                        <div class="mt-1.5 flex flex-wrap justify-between gap-x-3 text-[13px] text-muted">
                            <span>Vence el {{ $fecha($i['vence'], 'D MMM') }} · faltan {{ $i['diasRestantes'] }} días</span>
                            <span>Llevas <x-money :cents="$i['ganadoALaFecha']" class="font-bold text-gain" /> de <x-money :cents="$i['estimado']" class="font-semibold text-ink" /> estimado</span>
                        </div>
                    </div>
                </a>
            @empty
                @if (! count($porLiquidar))
                    <div class="v-tarjeta">
                        <x-estado-vacio ilustracion titulo="Sin inversiones a plazo"
                            texto="Agrega tus CETES o pagarés: verás cuándo vencen, cuánto llevas ganado y cuánto ganarás." />
                        <div class="flex justify-center pb-4">
                            <button type="button" @click="window.abrirHoja('nueva-inversion')" class="v-btn-secundario">Nueva inversión</button>
                        </div>
                    </div>
                @endif
            @endforelse
        </section>

        @if (count($liquidadas))
            <details class="v-tarjeta group max-lg:!mt-6">
                <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink">
                    <span>Historial de liquidadas ({{ count($liquidadas) }})</span>
                    <x-lucide-chevron-down class="h-5 w-5 text-muted transition-transform group-open:rotate-180" />
                </summary>
                <ul class="mt-2 divide-y divide-soft">
                    @foreach ($liquidadas as $i)
                        <li>
                            <a href="{{ route('finanzas.plazos.show', $i['id']) }}" class="flex min-h-[56px] items-center gap-3 py-2 no-underline">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[15px] font-semibold text-ink">{{ $i['nombre'] }}</span>
                                    <span class="block text-[13px] text-muted">{{ $fecha($i['inicio'], 'D MMM') }} – {{ $fecha($i['liquidada'] ?? $i['vence']) }} · <x-money :cents="$i['capital']" /></span>
                                </span>
                                <span class="text-right text-[13px]">
                                    <span class="block">Real <x-money :cents="$i['real'] ?? 0" class="font-bold text-gain" /></span>
                                    <span class="block text-muted">Estimado <x-money :cents="$i['estimado']" /></span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>

    {{-- ===== Nueva inversión ===== --}}
    <x-bottom-sheet nombre="nueva-inversion" titulo="Nueva inversión">
        @if ($instituciones->isEmpty())
            <div class="space-y-3 pb-2 text-center">
                <p class="text-sm text-muted">Primero agrega la institución como cuenta de tipo “Inversión a plazo” (por ejemplo, CETES Directo o tu Sofipo).</p>
                <a href="{{ route('finanzas.cuentas', ['nueva' => 1]) }}" class="v-btn-principal inline-flex">Agregar cuenta</a>
            </div>
        @else
            <form method="POST" action="{{ route('finanzas.plazos.store') }}" class="space-y-4">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="plazo-institucion" class="mb-1.5 block text-sm font-bold text-ink">Institución</label>
                        <select id="plazo-institucion" name="account_id" class="v-campo" required>
                            @foreach ($instituciones as $c)
                                <option value="{{ $c->id }}" @selected((int) old('account_id') === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="plazo-nombre" class="mb-1.5 block text-sm font-bold text-ink">Nombre <span class="font-normal text-muted">(opcional)</span></label>
                        <input id="plazo-nombre" name="name" value="{{ old('name') }}" maxlength="60" class="v-campo" placeholder="Ej. CETES 91">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="plazo-capital" class="mb-1.5 block text-sm font-bold text-ink">Capital</label>
                        <input id="plazo-capital" name="principal" value="{{ old('principal') }}" inputmode="decimal" required class="v-campo cifra" placeholder="0.00">
                    </div>
                    <div>
                        <label for="plazo-tasa" class="mb-1.5 block text-sm font-bold text-ink">Tasa anual (%)</label>
                        <input id="plazo-tasa" name="rate" value="{{ old('rate') }}" inputmode="decimal" required class="v-campo cifra" placeholder="10.50">
                    </div>
                    <div>
                        <label for="plazo-inicio" class="mb-1.5 block text-sm font-bold text-ink">Inicio</label>
                        <input id="plazo-inicio" type="date" name="started_on" value="{{ old('started_on', $hoy) }}" required class="v-campo">
                    </div>
                    <div>
                        <label for="plazo-dias" class="mb-1.5 block text-sm font-bold text-ink">Plazo (días)</label>
                        <input id="plazo-dias" type="number" min="1" max="3650" name="term_days" value="{{ old('term_days', 28) }}" required class="v-campo cifra" list="plazos-comunes">
                        <datalist id="plazos-comunes"><option value="28"><option value="91"><option value="182"><option value="364"><option value="365"></datalist>
                    </div>
                </div>
                <fieldset>
                    <legend class="mb-1.5 block text-sm font-bold text-ink">Paga los intereses</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (\Modules\Finanzas\Entities\TermDeposit::PAGOS as $valor => $texto)
                            <label class="cursor-pointer">
                                <input type="radio" name="payout" value="{{ $valor }}" class="peer sr-only" @checked(old('payout', 'at_maturity') === $valor)>
                                <span class="flex min-h-[48px] items-center justify-center rounded-xl border border-soft text-sm font-bold text-muted peer-checked:border-ink peer-checked:bg-ink peer-checked:text-canvas peer-focus-visible:ring-2 peer-focus-visible:ring-gold">{{ $texto }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div>
                    <label for="plazo-desde" class="mb-1.5 block text-sm font-bold text-ink">El dinero sale de</label>
                    <select id="plazo-desde" name="from_account_id" class="v-campo">
                        <option value="">Lo que ya está disponible en la institución</option>
                        @foreach ($cuentas->where('kind', '!=', 'fixed_term')->reject(fn ($c) => $c->isDebt()) as $c)
                            <option value="{{ $c->id }}" @selected((int) old('from_account_id') === $c->id)>{{ $c->name }} (se transfiere)</option>
                        @endforeach
                    </select>
                </div>
                <p class="m-0 text-[13px] text-muted">La ganancia estimada es bruta: capital × tasa × días / 360. Lo que cuenta es el interés real que captures al cobrar.</p>
                <div class="flex justify-end">
                    <button type="submit" class="v-btn-principal min-h-[48px] w-full justify-center sm:w-auto">Crear inversión</button>
                </div>
            </form>
        @endif
    </x-bottom-sheet>
</x-vitae-layout>
