{{--
    Gráfica de línea en SVG (sin librerías): línea de 2 px en ink, área debajo al 8%, sin cuadrícula y el último punto
    en dorado (docs/diseno-visual.md, "Gráficas"). Los floats solo sirven para dibujar; las cifras se muestran aparte.

    <x-grafica-linea :puntos="[['fecha' => '2026-12-01', 'valor' => 123450], ...]" class="h-40" etiqueta="Patrimonio" />
    - puntos: en orden, con 'fecha' (Y-m-d) y 'valor' (número).
    - formato: 'dinero' (centavos → $) o 'precio' (texto decimal) para los títulos de cada punto.
--}}
@props(['puntos' => [], 'etiqueta' => 'Gráfica', 'formato' => 'dinero'])

@php
    $ancho = 600;
    $alto = 200;
    $margen = 8;
    $n = count($puntos);
    $valores = array_map(fn ($p) => (float) $p['valor'], $puntos);
    $min = $n ? min($valores) : 0;
    $max = $n ? max($valores) : 0;
    if ($max === $min) {
        $max += 1;
        $min -= 1;
    }
    $coord = [];
    foreach ($puntos as $i => $p) {
        $x = $n > 1 ? $margen + $i * ($ancho - 2 * $margen) / ($n - 1) : $ancho / 2;
        $y = $margen + ($max - (float) $p['valor']) * ($alto - 2 * $margen) / ($max - $min);
        $coord[] = [round($x, 1), round($y, 1)];
    }
    $linea = implode(' ', array_map(fn ($c) => $c[0] . ',' . $c[1], $coord));
    $area = $n > 1 ? 'M' . $coord[0][0] . ',' . $alto . ' L' . implode(' L', array_map(fn ($c) => $c[0] . ',' . $c[1], $coord)) . ' L' . end($coord)[0] . ',' . $alto . ' Z' : '';
    $texto = fn ($p) => \Carbon\CarbonImmutable::parse($p['fecha'])->locale('es_MX')->isoFormat('D MMM YYYY') . ': '
        . ($formato === 'dinero' ? \App\Support\Dinero::formato((int) $p['valor']) : '$' . number_format((float) $p['valor'], 2));
@endphp

@if ($n >= 2)
    <svg viewBox="0 0 {{ $ancho }} {{ $alto }}" preserveAspectRatio="none" role="img" aria-label="{{ $etiqueta }}"
        {{ $attributes->merge(['class' => 'block w-full text-ink']) }}>
        <path d="{{ $area }}" fill="currentColor" fill-opacity="0.08" />
        <polyline points="{{ $linea }}" fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round" />
        @foreach ($coord as $i => $c)
            <circle cx="{{ $c[0] }}" cy="{{ $c[1] }}" r="{{ $i === $n - 1 ? 5 : 10 }}" fill="{{ $i === $n - 1 ? '#F0BC55' : 'transparent' }}" vector-effect="non-scaling-stroke">
                <title>{{ $texto($puntos[$i]) }}</title>
            </circle>
        @endforeach
    </svg>
@else
    <p {{ $attributes->merge(['class' => 'flex items-center justify-center rounded-xl bg-soft/40 text-center text-sm text-muted']) }}>
        La gráfica aparece cuando haya al menos dos días guardados.
    </p>
@endif
