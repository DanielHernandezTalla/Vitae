{{-- Capturar precios: todas tus posiciones con un campo cada una, una sola fecha y un botón. Los vacíos se ignoran. --}}
@php
    use Carbon\CarbonImmutable;

    $conTitulos = array_values(array_filter($posiciones, fn ($p) => $p['tieneTitulos']));
@endphp

<x-vitae-layout titulo="Capturar precios" seccion="finanzas" subtitulo="El precio de hoy de cada posición, como lo ves en tu casa de bolsa">
    <form method="POST" action="{{ route('finanzas.precios.store') }}" class="v-tarjeta mx-auto max-w-xl space-y-4">
        @csrf
        <div class="max-w-[200px]">
            <label for="precios-fecha" class="mb-1.5 block text-sm font-bold text-ink">Fecha</label>
            <input id="precios-fecha" type="date" name="priced_on" value="{{ $hoy }}" max="{{ $hoy }}" required class="v-campo">
        </div>

        @forelse ($conTitulos as $p)
            <div class="flex items-center gap-3 border-t border-soft pt-3">
                <label for="precio-{{ $p['id'] }}" class="min-w-0 flex-1">
                    <span class="block font-bold text-ink">{{ $p['ticker'] }}</span>
                    <span class="block truncate text-[13px] text-muted">
                        {{ $p['titulos'] }} títulos · último {{ $p['precio'] !== null ? '$' . number_format((float) $p['precio'], 2) . ' el ' . CarbonImmutable::parse($p['fechaPrecio'])->locale('es_MX')->isoFormat('D MMM') : 'sin capturar' }}
                    </span>
                </label>
                <input id="precio-{{ $p['id'] }}" name="prices[{{ $p['id'] }}]" inputmode="decimal" class="v-campo cifra w-36 text-right" placeholder="0.00">
            </div>
        @empty
            <p class="text-sm text-muted">No tienes posiciones con títulos. Registra una compra en Acciones.</p>
        @endforelse

        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('finanzas.acciones') }}" class="text-sm font-bold text-ink">Volver a Acciones</a>
            @if (count($conTitulos))
                <button type="submit" class="v-btn-principal min-h-[48px]">Guardar precios</button>
            @endif
        </div>
    </form>
</x-vitae-layout>
