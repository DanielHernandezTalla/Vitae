{{--
    Hojas de Acciones: operación (compra o venta), dividendo e instrumento nuevo. Formularios normales (POST y redirect).
    Abrir: window.dispatchEvent(new CustomEvent('acciones:operar', { detail: { side: 'buy', security: 3 } })) o
    window.abrirHoja('dividendo') / window.abrirHoja('instrumento').
    $casas, $instrumentos, $hoy; $actual (Security|null) para preseleccionarlo.
--}}
@php $actual = $actual ?? null; @endphp

<div x-data="{ op: { id: null, side: 'buy', security_id: @js($actual?->id ?? $instrumentos->first()?->id), account_id: @js($casas->first()?->id), quantity: '', price: '', commission: '', traded_on: @js($hoy) } }"
    @acciones:operar.window="op = { id: null, side: 'buy', security_id: @js($actual?->id ?? $instrumentos->first()?->id), account_id: @js($casas->first()?->id), quantity: '', price: '', commission: '', traded_on: @js($hoy), ...$event.detail }; window.abrirHoja('operacion')">

    <x-bottom-sheet nombre="operacion">
        <div class="flex items-center justify-between gap-3 pb-4 lg:pt-6">
            <h2 class="font-titulo text-2xl leading-tight text-ink" x-text="op.id ? 'Editar operación' : (op.side === 'buy' ? 'Comprar' : 'Vender')"></h2>
            <button type="button" data-cerrar-hoja class="flex h-11 w-11 items-center justify-center rounded-xl text-muted hover:bg-soft/60 hover:text-ink">
                <x-lucide-x class="h-5 w-5" /><span class="sr-only">Cerrar</span>
            </button>
        </div>

        @if ($casas->isEmpty() || $instrumentos->isEmpty())
            <p class="pb-4 text-sm text-muted">
                {{ $casas->isEmpty() ? 'Primero agrega tu casa de bolsa como cuenta (tipo “Casa de bolsa”).' : 'Primero agrega un instrumento (por ejemplo VOO).' }}
            </p>
        @else
            <form method="POST" :action="op.id ? @js(url('/finanzas/operaciones')) + '/' + op.id : @js(route('finanzas.operaciones.store'))" class="space-y-4">
                @csrf
                <input type="hidden" name="_method" :value="op.id ? 'PUT' : 'POST'">
                <div class="grid grid-cols-2 gap-1 rounded-2xl bg-soft/70 p-1" role="radiogroup" aria-label="Operación">
                    @foreach (['buy' => 'Compra', 'sell' => 'Venta'] as $valor => $texto)
                        <label class="cursor-pointer">
                            <input type="radio" name="side" value="{{ $valor }}" x-model="op.side" class="peer sr-only">
                            <span class="flex min-h-[44px] items-center justify-center rounded-xl text-sm font-bold text-muted peer-checked:bg-surface peer-checked:text-ink peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-gold">{{ $texto }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="op-instrumento" class="mb-1.5 block text-sm font-bold text-ink">Instrumento</label>
                        <select id="op-instrumento" name="security_id" x-model.number="op.security_id" class="v-campo">
                            @foreach ($instrumentos as $s)
                                <option value="{{ $s->id }}">{{ $s->ticker }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="op-casa" class="mb-1.5 block text-sm font-bold text-ink">Casa de bolsa</label>
                        <select id="op-casa" name="account_id" x-model.number="op.account_id" class="v-campo">
                            @foreach ($casas as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="op-titulos" class="mb-1.5 block text-sm font-bold text-ink">Títulos</label>
                        <input id="op-titulos" name="quantity" x-model="op.quantity" inputmode="decimal" required class="v-campo cifra" placeholder="Ej. 1.5">
                    </div>
                    <div>
                        <label for="op-precio" class="mb-1.5 block text-sm font-bold text-ink">Precio por título</label>
                        <input id="op-precio" name="price" x-model="op.price" inputmode="decimal" required class="v-campo cifra" placeholder="0.00">
                    </div>
                    <div>
                        <label for="op-comision" class="mb-1.5 block text-sm font-bold text-ink">Comisión con IVA</label>
                        <input id="op-comision" name="commission" x-model="op.commission" inputmode="decimal" class="v-campo cifra" placeholder="0.00">
                    </div>
                    <div>
                        <label for="op-fecha" class="mb-1.5 block text-sm font-bold text-ink">Fecha</label>
                        <input id="op-fecha" type="date" name="traded_on" x-model="op.traded_on" max="{{ $hoy }}" required class="v-campo">
                    </div>
                </div>
                <p class="m-0 text-[13px] text-muted" x-text="op.side === 'buy' ? 'Sale del efectivo de la casa de bolsa: precio × títulos + comisión.' : 'Entra al efectivo de la casa de bolsa: precio × títulos − comisión. La ganancia se calcula con tu costo promedio.'"></p>
                <div class="flex justify-end">
                    <button type="submit" class="v-btn-principal min-h-[48px] w-full justify-center sm:w-auto">Guardar</button>
                </div>
            </form>
        @endif
    </x-bottom-sheet>
</div>

<x-bottom-sheet nombre="dividendo" titulo="Dividendo">
    @if ($casas->isEmpty() || $instrumentos->isEmpty())
        <p class="pb-4 text-sm text-muted">Necesitas una casa de bolsa y al menos un instrumento.</p>
    @else
        <form method="POST" action="{{ route('finanzas.dividendos.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="div-instrumento" class="mb-1.5 block text-sm font-bold text-ink">Instrumento</label>
                    <select id="div-instrumento" name="security_id" class="v-campo">
                        @foreach ($instrumentos as $s)
                            <option value="{{ $s->id }}" @selected($actual?->id === $s->id)>{{ $s->ticker }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="div-casa" class="mb-1.5 block text-sm font-bold text-ink">Casa de bolsa</label>
                    <select id="div-casa" name="account_id" class="v-campo">
                        @foreach ($casas as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="div-monto" class="mb-1.5 block text-sm font-bold text-ink">Monto neto</label>
                    <input id="div-monto" name="amount" inputmode="decimal" required class="v-campo cifra" placeholder="0.00">
                </div>
                <div>
                    <label for="div-fecha" class="mb-1.5 block text-sm font-bold text-ink">Fecha</label>
                    <input id="div-fecha" type="date" name="occurred_on" value="{{ $hoy }}" max="{{ $hoy }}" required class="v-campo">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="v-btn-principal min-h-[48px] w-full justify-center sm:w-auto">Guardar dividendo</button>
            </div>
        </form>
    @endif
</x-bottom-sheet>

<x-bottom-sheet nombre="instrumento" titulo="Nuevo instrumento">
    <form method="POST" action="{{ route('finanzas.instrumentos.store') }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-[120px_minmax(0,1fr)] gap-3">
            <div>
                <label for="ins-clave" class="mb-1.5 block text-sm font-bold text-ink">Clave</label>
                <input id="ins-clave" name="ticker" value="{{ old('ticker') }}" maxlength="20" required class="v-campo uppercase" placeholder="VOO">
            </div>
            <div>
                <label for="ins-nombre" class="mb-1.5 block text-sm font-bold text-ink">Nombre</label>
                <input id="ins-nombre" name="name" value="{{ old('name') }}" maxlength="100" required class="v-campo" placeholder="Vanguard S&P 500">
            </div>
        </div>
        <fieldset>
            <legend class="mb-1.5 block text-sm font-bold text-ink">Tipo</legend>
            <div class="grid grid-cols-2 gap-2">
                @foreach (\Modules\Finanzas\Entities\Security::TIPOS as $valor => $texto)
                    <label class="cursor-pointer">
                        <input type="radio" name="kind" value="{{ $valor }}" class="peer sr-only" @checked(old('kind', 'etf') === $valor)>
                        <span class="flex min-h-[48px] items-center justify-center rounded-xl border border-soft text-sm font-bold text-muted peer-checked:border-ink peer-checked:bg-ink peer-checked:text-canvas peer-focus-visible:ring-2 peer-focus-visible:ring-gold">{{ $texto }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="flex justify-end">
            <button type="submit" class="v-btn-principal min-h-[48px] w-full justify-center sm:w-auto">Agregar</button>
        </div>
    </form>
</x-bottom-sheet>
