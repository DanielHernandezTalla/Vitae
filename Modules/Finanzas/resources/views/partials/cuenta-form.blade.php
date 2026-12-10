{{--
    Hoja para crear o editar una cuenta (formulario normal: POST/PUT y redirect, funciona sin JS).
    $cuenta (Account|null), $hoy. Los campos de tarjeta y crédito aparecen según el tipo (cuentaForm).
--}}
@php
    use App\Support\Dinero;
    use Modules\Finanzas\Entities\Account;

    $cuenta = $cuenta ?? null;
    $esDeuda = $cuenta?->isDebt();
    $inicial = $cuenta ? ($esDeuda ? -$cuenta->opening_balance_cents : $cuenta->opening_balance_cents) : null;
    $colores = ['#1E2A44', '#2E9BD6', '#2FA37C', '#E5A93B', '#E0566B', '#8B6FD6', '#E08A4F', '#8A94A6'];
    $hoja = $cuenta ? 'editar-cuenta' : 'nueva-cuenta';
@endphp

<x-bottom-sheet :nombre="$hoja" :titulo="$cuenta ? 'Editar cuenta' : 'Nueva cuenta'">
    <form method="POST" action="{{ $cuenta ? route('finanzas.cuentas.update', $cuenta) : route('finanzas.cuentas.store') }}"
        x-data="cuentaForm(@js(['kind' => old('kind', $cuenta?->kind ?? 'bank')]))" class="space-y-4">
        @csrf
        @if ($cuenta)
            @method('PUT')
        @endif

        @unless ($cuenta)
            <div>
                <label for="{{ $hoja }}-tipo" class="mb-1.5 block text-sm font-bold text-ink">Tipo</label>
                <select id="{{ $hoja }}-tipo" name="kind" x-model="kind" class="v-campo" required>
                    @foreach (Account::TIPOS as $clave => $texto)
                        <option value="{{ $clave }}" @selected(old('kind', 'bank') === $clave)>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>
        @endunless

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="{{ $hoja }}-nombre" class="mb-1.5 block text-sm font-bold text-ink">Nombre</label>
                <input id="{{ $hoja }}-nombre" name="name" value="{{ old('name', $cuenta?->name) }}" maxlength="60" required class="v-campo" placeholder="Ej. Nómina, Cartera, Nu">
            </div>
            <div>
                <label for="{{ $hoja }}-institucion" class="mb-1.5 block text-sm font-bold text-ink">Institución <span class="font-normal text-muted">(opcional)</span></label>
                <input id="{{ $hoja }}-institucion" name="institution" value="{{ old('institution', $cuenta?->institution) }}" maxlength="60" class="v-campo" placeholder="Ej. BBVA">
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="{{ $hoja }}-inicial" class="mb-1.5 block text-sm font-bold text-ink" x-text="esDeuda ? 'Lo que debías al empezar' : 'Saldo inicial'">Saldo inicial</label>
                <input id="{{ $hoja }}-inicial" name="opening_balance" value="{{ old('opening_balance', Dinero::aTexto($inicial)) }}" inputmode="decimal" class="v-campo cifra" placeholder="0.00">
            </div>
            <div>
                <label for="{{ $hoja }}-apertura" class="mb-1.5 block text-sm font-bold text-ink">Desde</label>
                <input id="{{ $hoja }}-apertura" type="date" name="opened_on" value="{{ old('opened_on', $cuenta?->opened_on?->toDateString() ?? $hoy) }}" required class="v-campo">
            </div>
        </div>

        {{-- Tarjeta de crédito --}}
        <div x-show="esTarjeta" x-cloak class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <div class="col-span-2 sm:col-span-1">
                <label for="{{ $hoja }}-limite" class="mb-1.5 block text-sm font-bold text-ink">Límite</label>
                <input id="{{ $hoja }}-limite" name="credit_limit" value="{{ old('credit_limit', Dinero::aTexto($cuenta?->credit_limit_cents)) }}" inputmode="decimal" class="v-campo cifra" placeholder="0.00">
            </div>
            <div>
                <label for="{{ $hoja }}-corte" class="mb-1.5 block text-sm font-bold text-ink">Día de corte</label>
                <input id="{{ $hoja }}-corte" type="number" min="1" max="31" name="statement_day" value="{{ old('statement_day', $cuenta?->statement_day) }}" class="v-campo">
            </div>
            <div>
                <label for="{{ $hoja }}-pago" class="mb-1.5 block text-sm font-bold text-ink">Día de pago</label>
                <input id="{{ $hoja }}-pago" type="number" min="1" max="31" name="due_day" value="{{ old('due_day', $cuenta?->due_day) }}" class="v-campo">
            </div>
        </div>

        {{-- Crédito personal: con tasa, frecuencia, pago fijo y primer pago se arma la tabla de pagos --}}
        <div x-show="esCredito" x-cloak class="space-y-3">
            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label for="{{ $hoja }}-original" class="mb-1.5 block text-sm font-bold text-ink">Monto del crédito</label>
                    <input id="{{ $hoja }}-original" name="loan_original" value="{{ old('loan_original', Dinero::aTexto($cuenta?->loan_original_cents)) }}" inputmode="decimal" class="v-campo cifra" placeholder="0.00">
                </div>
                <div>
                    <label for="{{ $hoja }}-tasa" class="mb-1.5 block text-sm font-bold text-ink">Tasa mensual (%)</label>
                    <input id="{{ $hoja }}-tasa" name="loan_monthly_rate" value="{{ old('loan_monthly_rate', $cuenta?->loan_monthly_rate !== null ? rtrim(rtrim($cuenta->loan_monthly_rate, '0'), '.') : '') }}" inputmode="decimal" class="v-campo cifra" placeholder="Ej. 2.999">
                </div>
                <div>
                    <label for="{{ $hoja }}-frecuencia" class="mb-1.5 block text-sm font-bold text-ink">Pagas cada</label>
                    <select id="{{ $hoja }}-frecuencia" name="loan_frequency" class="v-campo">
                        <option value="">—</option>
                        <option value="biweekly" @selected(old('loan_frequency', $cuenta?->loan_frequency) === 'biweekly')>Quincena</option>
                        <option value="monthly" @selected(old('loan_frequency', $cuenta?->loan_frequency) === 'monthly')>Mes</option>
                    </select>
                </div>
                <div>
                    <label for="{{ $hoja }}-mensual" class="mb-1.5 block text-sm font-bold text-ink">Pago fijo</label>
                    <input id="{{ $hoja }}-mensual" name="loan_monthly_payment" value="{{ old('loan_monthly_payment', Dinero::aTexto($cuenta?->loan_monthly_payment_cents)) }}" inputmode="decimal" class="v-campo cifra" placeholder="0.00">
                </div>
                <div>
                    <label for="{{ $hoja }}-primero" class="mb-1.5 block text-sm font-bold text-ink">Primer pago</label>
                    <input id="{{ $hoja }}-primero" type="date" name="loan_first_payment_on" value="{{ old('loan_first_payment_on', $cuenta?->loan_first_payment_on?->toDateString()) }}" class="v-campo">
                </div>
                <div>
                    <label for="{{ $hoja }}-pagos" class="mb-1.5 block text-sm font-bold text-ink">Número de pagos</label>
                    <input id="{{ $hoja }}-pagos" type="number" min="1" max="960" name="loan_payments" value="{{ old('loan_payments', $cuenta?->loan_payments) }}" class="v-campo" placeholder="Ej. 120">
                </div>
            </div>
            <p class="m-0 text-xs text-muted">La tasa va mensual, como la da el banco (si te dan la anual, divídela entre 12). En quincenal, el interés de cada pago es saldo × tasa ÷ 2.</p>
            <div class="sm:w-1/3">
                <label for="{{ $hoja }}-termina" class="mb-1.5 block text-sm font-bold text-ink">Termina <span class="font-normal text-muted">(sin tasa)</span></label>
                <input id="{{ $hoja }}-termina" type="date" name="loan_ends_on" value="{{ old('loan_ends_on', $cuenta?->loan_ends_on?->toDateString()) }}" class="v-campo">
            </div>
        </div>

        <fieldset>
            <legend class="mb-1.5 block text-sm font-bold text-ink">Color</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($colores as $color)
                    <label class="cursor-pointer">
                        <input type="radio" name="color" value="{{ $color }}" class="peer sr-only" @checked(old('color', $cuenta?->color ?? $colores[0]) === $color)>
                        <span class="block h-10 w-10 rounded-full ring-offset-2 ring-offset-surface peer-checked:ring-2 peer-checked:ring-gold peer-focus-visible:ring-2 peer-focus-visible:ring-gold" style="background-color: {{ $color }}"></span>
                        <span class="sr-only">{{ $color }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="flex justify-end pt-1">
            <button type="submit" class="v-btn-principal min-h-[48px] w-full justify-center sm:w-auto">{{ $cuenta ? 'Guardar cambios' : 'Crear cuenta' }}</button>
        </div>
    </form>
</x-bottom-sheet>
