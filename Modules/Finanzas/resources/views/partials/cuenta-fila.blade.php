{{-- Una cuenta en una lista: color, nombre, tipo e institución, saldo (deudas: lo que debes) y, si es tarjeta, cuándo pagar. $c = Cuentas::json(), $activa (opcional) --}}
@php
    $activa = $activa ?? false;
    $saldo = $c['esDeuda'] ? -$c['saldo'] : $c['saldo'];
@endphp
<a href="{{ route('finanzas.cuentas.show', $c['id']) }}" @if ($activa) aria-current="page" @endif
    class="flex min-h-[60px] items-center gap-3 rounded-xl px-3 py-2 no-underline transition-colors {{ $activa ? 'bg-soft' : 'hover:bg-soft/50' }}">
    <span class="h-9 w-1.5 shrink-0 rounded-full" style="background-color: {{ $c['color'] ?? '#8A94A6' }}"></span>
    <span class="min-w-0 flex-1">
        <span class="block truncate text-[15px] font-semibold text-ink">{{ $c['name'] }}</span>
        <span class="block truncate text-[13px] text-muted">
            {{ $c['institution'] ?: $c['kindLabel'] }}
            @if ($c['tarjeta'] && $c['tarjeta']['pago'] && $c['tarjeta']['deuda'] > 0)
                · paga antes del {{ \Carbon\CarbonImmutable::parse($c['tarjeta']['pago'])->locale('es_MX')->isoFormat('D MMM') }}
            @endif
        </span>
    </span>
    <span class="text-right">
        <x-money :cents="$saldo" class="block text-[15px] font-bold {{ $c['esDeuda'] && $saldo > 0 ? 'text-loss' : 'text-ink' }}" />
        @if ($c['esDeuda'])
            <span class="block text-[11px] font-semibold uppercase tracking-wide text-muted">{{ $saldo >= 0 ? 'Debes' : 'A favor' }}</span>
        @endif
    </span>
</a>
