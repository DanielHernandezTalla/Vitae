{{--
    Logo de Vitae: isotipo (el anillo del día) + "Vitae" escrito a mano (Caveat 700) con el destello como punto de la i.
    Los SVG los genera resources/brand/vitae-marca.mjs (npm run marca).

    <x-vitae-logo />                          sobre fondo oscuro (anillo y letras claras)
    <x-vitae-logo tono="oscuro" />            sobre fondo claro (anillo y letras marino)
    <x-vitae-logo :texto="false" />           solo el isotipo
    tam = alto del isotipo en px; las letras se ajustan a él.
--}}
@props(['tono' => 'claro', 'tam' => 40, 'texto' => true])

@php
    $claro = $tono === 'claro';
    $isotipo = asset('images/brand/' . ($claro ? 'vitae-isotipo-claro.svg' : 'vitae-isotipo.svg'));
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 leading-none']) }}>
    <img src="{{ $isotipo }}" alt="{{ $texto ? '' : 'Vitae' }}" width="{{ $tam }}" height="{{ $tam }}" style="width: {{ $tam }}px; height: {{ $tam }}px">
    @if ($texto)
        <span class="inline-flex items-baseline font-mano font-bold leading-none {{ $claro ? 'text-[#E6EBF3]' : 'text-[#1E2A44]' }}"
            style="font-size: {{ round($tam * 1.05) }}px" aria-label="Vitae">
            <span aria-hidden="true">V</span><span class="relative inline-block" aria-hidden="true">ı<svg viewBox="0 0 40 40" class="absolute left-1/2 top-[.01em] h-[.27em] w-[.27em] -translate-x-[46%]"><path d="M18 6 C19 15 22 18 31 19 C22 20 19 23 18 32 C17 23 14 20 5 19 C14 18 17 15 18 6Z" fill="{{ $claro ? '#F0BC55' : '#E5A93B' }}"/></svg></span><span aria-hidden="true">tae</span>
        </span>
    @endif
</span>
