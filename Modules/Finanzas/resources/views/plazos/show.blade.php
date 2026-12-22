{{--
    Una inversión a plazo: barra de avance del plazo, días restantes, ganado a la fecha y estimado al vencer; con pago
    mensual, sus cobros. Acciones: Cobrar interés (mensual), Liquidar (con o sin reinversión) y Borrar (sin cobros).
--}}
@php
    use App\Support\Dinero;
    use Carbon\CarbonImmutable;

    $d = $datos;
    $fecha = fn ($f, $formato = 'D [de] MMMM YYYY') => CarbonImmutable::parse($f)->locale('es_MX')->isoFormat($formato);
    $liquidada = $d['estado'] === 'settled';
    $m = $d['mensual'] ?? null;
@endphp

<x-vitae-layout :titulo="$d['nombre']" seccion="finanzas" :subtitulo="$d['cuenta'] . ' · ' . $d['tasaTexto'] . ' anual · ' . $d['pagoTexto']">
    <div class="max-w-3xl space-y-4">
        <section class="v-tarjeta space-y-4" aria-label="Avance">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="v-secundario block !text-[15px] {{ $d['estado'] === 'matured' ? '!text-[#8F5A12] dark:!text-[#E9B36C]' : '' }}">{{ $d['estadoTexto'] }}</span>
                    <x-money :cents="$d['capital']" class="mt-1 block text-[34px] font-semibold leading-tight tracking-tight text-ink" />
                    <span class="text-[13px] text-muted">Capital · {{ $d['dias'] }} días, del {{ $fecha($d['inicio'], 'D MMM') }} al {{ $fecha($d['vence'], 'D MMM YYYY') }}</span>
                </div>
            </div>

            @unless ($liquidada)
                <div>
                    <div class="v-avance v-avance-azul"><span style="width: {{ $d['avance'] }}%"></span></div>
                    <div class="mt-1.5 flex justify-between text-[13px] text-muted">
                        <span>{{ $d['avance'] }}% del plazo</span>
                        <span>{{ $d['diasRestantes'] === 0 ? 'Vence hoy o ya venció' : 'Faltan ' . $d['diasRestantes'] . ' días' }}</span>
                    </div>
                </div>
            @endunless

            <dl class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                @if ($liquidada)
                    <div class="rounded-xl bg-soft/50 px-3 py-2">
                        <dt class="text-[12px] font-semibold text-muted">Ganancia real</dt>
                        <dd class="m-0"><x-money :cents="$d['real'] ?? 0" class="text-base font-bold text-gain" /></dd>
                    </div>
                @else
                    <div class="rounded-xl bg-soft/50 px-3 py-2">
                        <dt class="text-[12px] font-semibold text-muted">Llevas ganado</dt>
                        <dd class="m-0"><x-money :cents="$d['ganadoALaFecha']" class="text-base font-bold text-gain" /> <span class="text-[11px] text-muted">estimado</span></dd>
                    </div>
                @endif
                <div class="rounded-xl bg-soft/50 px-3 py-2">
                    <dt class="text-[12px] font-semibold text-muted">Estimado al vencer</dt>
                    <dd class="m-0"><x-money :cents="$d['estimado']" class="text-base font-bold text-ink" /> <span class="text-[11px] text-muted">bruto</span></dd>
                </div>
                @if ($m)
                    <div class="rounded-xl bg-soft/50 px-3 py-2">
                        <dt class="text-[12px] font-semibold text-muted">Pagos</dt>
                        <dd class="m-0 text-base font-bold text-ink">{{ $m['cobrados'] }} de {{ $m['pagos'] }} <span class="text-[11px] font-semibold text-muted">· <x-money :cents="$d['cobrado']" /> cobrado</span></dd>
                    </div>
                @endif
            </dl>

            @unless ($liquidada)
                <div class="flex flex-wrap gap-2">
                    @if ($m && $m['siguiente'] && $d['estado'] === 'active')
                        <button type="button" x-data @click="window.abrirHoja('cobrar')" class="{{ $m['porCobrar'] ? 'v-btn-principal' : 'v-btn-secundario' }} min-h-[48px]">
                            <x-lucide-hand-coins class="h-4 w-4" /> Cobrar interés{{ $m['porCobrar'] ? ' del ' . $fecha($m['siguiente'], 'D MMM') : '' }}
                        </button>
                    @endif
                    <button type="button" x-data @click="window.abrirHoja('liquidar')" class="{{ $d['estado'] === 'matured' ? 'v-btn-principal' : 'v-btn-secundario' }} min-h-[48px]">
                        <x-lucide-calendar-check class="h-4 w-4" /> Liquidar
                    </button>
                </div>
            @endunless
        </section>

        @if ($cobros->isNotEmpty())
            <section class="v-tarjeta" aria-label="Cobros">
                <span class="v-etiqueta mb-2">Intereses cobrados</span>
                <ul class="divide-y divide-soft">
                    @foreach ($cobros as $c)
                        <li class="flex min-h-[48px] items-center justify-between gap-3 py-2 text-[15px]">
                            <span>
                                <span class="block font-semibold text-ink">{{ $fecha($c->occurred_on, 'D MMM YYYY') }}</span>
                                <span class="block text-[13px] text-muted">{{ $c->account?->name }}</span>
                            </span>
                            <x-money :cents="$c->amount_cents" signo color class="font-bold" />
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($inversion->renewed_from_id || $renovaciones->isNotEmpty())
            <section class="v-tarjeta space-y-1 text-sm" aria-label="Renovaciones">
                @if ($inversion->renewed_from_id)
                    <a href="{{ route('finanzas.plazos.show', $inversion->renewed_from_id) }}" class="flex items-center gap-2 font-bold text-ink"><x-lucide-history class="h-4 w-4" /> Viene de una reinversión</a>
                @endif
                @foreach ($renovaciones as $r)
                    <a href="{{ route('finanzas.plazos.show', $r) }}" class="flex items-center gap-2 font-bold text-ink"><x-lucide-repeat class="h-4 w-4" /> Se reinvirtió el {{ $fecha($r->started_on, 'D MMM YYYY') }}</a>
                @endforeach
            </section>
        @endif

        <div class="flex items-center justify-between gap-2 pt-2">
            <a href="{{ route('finanzas.plazos') }}" class="text-sm font-bold text-ink">Todas las inversiones</a>
            @if (! $liquidada && $cobros->isEmpty())
                <form method="POST" action="{{ route('finanzas.plazos.destroy', $inversion) }}" x-data="{ seguro: false }" @submit="if (!seguro) { $event.preventDefault(); seguro = true; setTimeout(() => seguro = false, 4000) }">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="min-h-[44px] rounded-xl px-3 text-sm font-bold transition-colors" :class="seguro ? 'bg-loss text-white' : 'text-loss hover:bg-loss/10'">
                        <span x-text="seguro ? '¿Borrar?' : 'Borrar inversión'">Borrar inversión</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    @unless ($liquidada)
        {{-- ===== Cobrar interés mensual ===== --}}
        @if ($m)
            <x-bottom-sheet nombre="cobrar" titulo="Cobrar interés">
                <form method="POST" action="{{ route('finanzas.plazos.cobrar', $inversion) }}" class="space-y-4">
                    @csrf
                    <p class="m-0 text-sm text-muted">Escribe el interés neto que te depositaron. El capital sigue invertido.</p>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="cobrar-interes" class="mb-1.5 block text-sm font-bold text-ink">Interés real</label>
                            <input id="cobrar-interes" name="interest" inputmode="decimal" required class="v-campo cifra" placeholder="0.00">
                        </div>
                        <div>
                            <label for="cobrar-fecha" class="mb-1.5 block text-sm font-bold text-ink">Fecha</label>
                            <input id="cobrar-fecha" type="date" name="occurred_on" value="{{ $m['siguiente'] && $m['siguiente'] <= $hoy ? $m['siguiente'] : $hoy }}" max="{{ $hoy }}" required class="v-campo">
                        </div>
                    </div>
                    <div>
                        <label for="cobrar-cuenta" class="mb-1.5 block text-sm font-bold text-ink">Queda disponible en</label>
                        <select id="cobrar-cuenta" name="to_account_id" class="v-campo">
                            @foreach ($cuentas->reject(fn ($c) => $c->isDebt()) as $c)
                                <option value="{{ $c->id }}" @selected($c->id === (int) $inversion->account_id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="v-btn-principal min-h-[48px] w-full justify-center sm:w-auto">Guardar cobro</button>
                    </div>
                </form>
            </x-bottom-sheet>
        @endif

        {{-- ===== Liquidar ===== --}}
        <x-bottom-sheet nombre="liquidar" titulo="Liquidar inversión">
            <form method="POST" action="{{ route('finanzas.plazos.liquidar', $inversion) }}" class="space-y-4" x-data="{ destino: 'disponible' }">
                @csrf
                <p class="m-0 text-sm text-muted">
                    Regresan <x-money :cents="$d['capital']" class="font-bold text-ink" /> de capital. Escribe el interés neto exacto que te pagaron
                    (estimado bruto: <x-money :cents="max(0, $d['estimado'] - $d['cobrado'])" />).
                </p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="liquidar-interes" class="mb-1.5 block text-sm font-bold text-ink">Interés real</label>
                        <input id="liquidar-interes" name="interest" inputmode="decimal" required class="v-campo cifra" placeholder="0.00">
                    </div>
                    <div>
                        <label for="liquidar-fecha" class="mb-1.5 block text-sm font-bold text-ink">Fecha</label>
                        <input id="liquidar-fecha" type="date" name="occurred_on" value="{{ min($d['vence'], $hoy) }}" max="{{ $hoy }}" required class="v-campo">
                    </div>
                </div>
                <fieldset>
                    <legend class="mb-1.5 block text-sm font-bold text-ink">¿Qué hago con el dinero?</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach (['reinvertir_todo' => 'Reinvertir capital + intereses', 'reinvertir_capital' => 'Reinvertir solo el capital', 'disponible' => 'Dejarlo disponible en ' . $d['cuenta'], 'transferir' => 'Transferirlo a otra cuenta'] as $valor => $texto)
                            <label class="cursor-pointer">
                                <input type="radio" name="destino" value="{{ $valor }}" x-model="destino" class="peer sr-only">
                                <span class="flex min-h-[48px] items-center rounded-xl border border-soft px-3 text-sm font-bold text-muted peer-checked:border-ink peer-checked:bg-ink peer-checked:text-canvas peer-focus-visible:ring-2 peer-focus-visible:ring-azul">{{ $texto }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div x-show="destino === 'transferir'" x-cloak>
                    <label for="liquidar-cuenta" class="mb-1.5 block text-sm font-bold text-ink">¿A qué cuenta?</label>
                    <select id="liquidar-cuenta" name="to_account_id" class="v-campo" :disabled="destino !== 'transferir'">
                        @foreach ($cuentas->reject(fn ($c) => $c->id === (int) $inversion->account_id) as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="destino.startsWith('reinvertir')" x-cloak class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="liquidar-tasa" class="mb-1.5 block text-sm font-bold text-ink">Nueva tasa (%)</label>
                        <input id="liquidar-tasa" name="rate" value="{{ rtrim(rtrim((string) \Brick\Math\BigDecimal::of($d['tasa'])->multipliedBy(100), '0'), '.') }}" inputmode="decimal" class="v-campo cifra" :disabled="!destino.startsWith('reinvertir')">
                    </div>
                    <div>
                        <label for="liquidar-dias" class="mb-1.5 block text-sm font-bold text-ink">Plazo (días)</label>
                        <input id="liquidar-dias" type="number" min="1" max="3650" name="term_days" value="{{ $d['dias'] }}" class="v-campo cifra" :disabled="!destino.startsWith('reinvertir')">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="v-btn-principal min-h-[48px] w-full justify-center sm:w-auto">Liquidar</button>
                </div>
            </form>
        </x-bottom-sheet>
    @endunless
</x-vitae-layout>
