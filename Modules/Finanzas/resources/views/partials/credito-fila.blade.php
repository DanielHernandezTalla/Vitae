{{--
    Un renglón de la tabla de pagos de un crédito. $fila: {fecha, tipo, pago, interes, capital, saldo}; $estimado: true en
    los pagos que faltan. En celular: fecha y pago, con interés, capital y saldo abajo; en escritorio, cinco columnas.
--}}
@php
    $fecha = \Carbon\CarbonImmutable::parse($fila['fecha'])->locale('es_MX')->isoFormat('D MMM YYYY');
    $tipo = $fila['tipo'] ?? 'pago';
    $esPago = $tipo === 'pago';
    $monto = $esPago ? $fila['pago'] : $fila['capital'];
@endphp
<li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 py-2.5 lg:grid-cols-[minmax(0,1.3fr)_repeat(4,minmax(0,1fr))] {{ $estimado ? 'text-muted' : 'text-ink' }}">
    <span class="min-w-0">
        <span class="block text-[15px] font-semibold">
            {{ $fecha }}
            @if (! $esPago)
                <span class="ml-1 rounded-full bg-soft px-2 py-0.5 text-[11px] font-bold text-muted">{{ $tipo === 'ajuste' ? 'Ajuste' : 'Cargo' }}</span>
            @endif
        </span>
        @if ($esPago)
            <span class="block text-[12px] text-muted lg:hidden">
                Interés <x-money :cents="$fila['interes']" /> · Capital <x-money :cents="$fila['capital']" />
            </span>
        @endif
    </span>
    <span class="text-right">
        <x-money :cents="abs($monto)" class="block text-[15px] font-bold {{ $esPago ? '' : ($monto < 0 ? 'text-loss' : 'text-gain') }}" />
        <span class="block text-[12px] text-muted lg:hidden">Saldo <x-money :cents="$fila['saldo']" /></span>
    </span>
    <x-money :cents="$fila['interes']" class="hidden text-right text-[14px] lg:block" />
    <x-money :cents="$fila['capital']" class="hidden text-right text-[14px] lg:block" />
    <x-money :cents="$fila['saldo']" class="hidden text-right text-[14px] font-semibold lg:block" />
</li>
