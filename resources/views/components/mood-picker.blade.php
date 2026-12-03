{{--
    Ánimo del día: 5 botones (Muy mal → Excelente) con los colores de la escala. Un toque guarda; tocar el mismo
    otra vez lo quita. Usa del x-data del padre: `mood` (1–5 o null) y `elegirAnimo(n)`.
    <x-mood-picker />   (Diario y Hoy)
--}}
@props(['tam' => 'normal'])

@php
    $animos = \Modules\Diario\Entities\JournalEntry::ANIMOS;
    // Caritas simples en SVG propio: la boca va de triste a contenta
    $bocas = [1 => 'M8 17c1.2-2 2.6-3 4-3s2.8 1 4 3', 2 => 'M8.5 16.5c1-1.2 2.2-1.7 3.5-1.7s2.5.5 3.5 1.7', 3 => 'M8.5 15.5h7',
        4 => 'M8.5 14.5c1 1.2 2.2 1.7 3.5 1.7s2.5-.5 3.5-1.7', 5 => 'M8 14c1.2 2 2.6 3 4 3s2.8-1 4-3'];
@endphp

<div {{ $attributes->merge(['class' => 'grid grid-cols-5 gap-2']) }} role="group" aria-label="Estado de ánimo">
    @foreach ($animos as $n => [$nombre, $color])
        <button type="button" @click="elegirAnimo({{ $n }})" :aria-pressed="mood === {{ $n }}" title="{{ $nombre }}"
            class="flex flex-col items-center gap-1 rounded-2xl border px-1 py-2 transition-all duration-150 {{ $tam === 'chico' ? 'min-h-[52px]' : 'min-h-[68px]' }}"
            :class="mood === {{ $n }} ? 'scale-[1.03] border-transparent' : 'border-soft hover:bg-soft/40'"
            :style="mood === {{ $n }} ? 'background: {{ $color }}26; box-shadow: inset 0 0 0 2px {{ $color }}' : ''">
            <svg viewBox="0 0 24 24" class="{{ $tam === 'chico' ? 'h-6 w-6' : 'h-8 w-8' }}" aria-hidden="true">
                <circle cx="12" cy="12" r="10" fill="{{ $color }}" :fill-opacity="mood === null || mood === {{ $n }} ? 1 : .45" />
                <circle cx="9" cy="10" r="1.2" fill="#1E2A44" />
                <circle cx="15" cy="10" r="1.2" fill="#1E2A44" />
                <path d="{{ $bocas[$n] }}" fill="none" stroke="#1E2A44" stroke-width="1.6" stroke-linecap="round" />
            </svg>
            <span class="text-[11px] font-bold leading-tight text-ink {{ $tam === 'chico' ? 'sr-only' : '' }}">{{ $nombre }}</span>
        </button>
    @endforeach
</div>
