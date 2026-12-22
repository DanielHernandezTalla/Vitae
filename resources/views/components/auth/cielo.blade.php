{{--
    Cielo del login: cambia con la hora del aparato. El sol (de noche, la luna) recorre el anillo del logo y el trazo marca
    cuánto va del día. La hora la pone el script de layouts/guest (html[data-cielo] y --grados: 0 = sale, 180 = se mete);
    los colores, resources/css/cielo.css. Sin JavaScript queda el amanecer.
    Llena toda la pantalla, detrás de la tarjeta de vidrio (.v-cristal). Un dibujo por tamaño: en celular el anillo va arriba y
    los cerros bajan por detrás de la tarjeta. Los cerros se estiran a lo ancho; el anillo no.
--}}
@php
    $luna = 'M7.4 -19.7 A21 21 0 1 0 19.7 7.4 A16.4 16.4 0 0 1 7.4 -19.7 Z';
    $dibujos = [
        [
            'clase' => 'lg:hidden', 'vb' => '0 0 390 330', 'vbCerros' => '0 0 390 844', 'encaje' => 'xMidYMax meet',
            'cx' => 195, 'cy' => 262, 'r' => 138, 'escala' => 1, 'pista' => 2.5, 'trazo' => 4,
            'cerros' => ['M0 236 C70 212 130 214 200 236 S330 262 390 232 V4000 H0 Z', 'M0 430 C90 380 170 400 240 450 S350 500 390 470 V4000 H0 Z'],
            'estrellas' => [[40, 118, 1.3, .6], [92, 150, 1, .4], [66, 66, 1.4, .7], [300, 104, 1.1, .5], [352, 60, 1, .4], [340, 160, 1.4, .6], [196, 178, 1, .4], [268, 196, 1, .4]],
        ],
        [
            'clase' => 'hidden lg:block', 'vb' => '0 0 800 800', 'vbCerros' => '0 0 1280 800', 'encaje' => 'xMinYMax meet',
            'cx' => 305, 'cy' => 650, 'r' => 222, 'escala' => 1.75, 'pista' => 4, 'trazo' => 7,
            'cerros' => ['M0 622 C190 560 380 575 600 625 S1010 610 1280 520 V800 H0 Z', 'M0 706 C220 650 430 690 660 722 S1060 700 1280 640 V800 H0 Z'],
            'estrellas' => [[70, 430, 1.8, .6], [190, 490, 1.4, .4], [300, 520, 1.3, .4], [420, 470, 1.6, .5], [520, 520, 1.4, .4], [600, 90, 1.8, .6], [560, 330, 1.6, .5], [660, 210, 1.4, .5], [840, 70, 1.8, .6], [980, 130, 1.4, .5], [1120, 60, 1.6, .5], [1230, 210, 1.8, .6], [1240, 420, 1.4, .5]],
        ],
    ];
@endphp

<div class="v-cielo" aria-hidden="true">
    @foreach ($dibujos as $d)
        @php $arco = 'M' . ($d['cx'] - $d['r']) . " {$d['cy']} A{$d['r']} {$d['r']} 0 0 1 " . ($d['cx'] + $d['r']) . " {$d['cy']}"; @endphp
        <svg viewBox="{{ $d['vb'] }}" preserveAspectRatio="{{ $d['encaje'] }}" class="{{ $d['clase'] }}">
            <g class="v-cielo-noche" fill="#E6EBF3">
                @foreach ($d['estrellas'] as [$x, $y, $radio, $opacidad])
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $radio }}" fill-opacity="{{ $opacidad }}" />
                @endforeach
            </g>
            <path d="{{ $arco }}" class="v-cielo-pista" stroke-width="{{ $d['pista'] }}" />
            <path d="{{ $arco }}" class="v-cielo-trazo" stroke-width="{{ $d['trazo'] }}" pathLength="180" />
            <g transform="translate({{ $d['cx'] }} {{ $d['cy'] }})">
                <g class="v-cielo-giro">
                    <g transform="translate({{ -$d['r'] }} 0)">
                        <g class="v-cielo-derecho">
                            <g transform="scale({{ $d['escala'] }})">
                                <g class="v-cielo-sol">
                                    <circle r="36" fill-opacity=".14" />
                                    <circle r="25" fill-opacity=".24" />
                                    <circle r="17" />
                                </g>
                                <g class="v-cielo-noche">
                                    <circle r="36" fill="#C9D6EE" fill-opacity=".08" />
                                    <path d="{{ $luna }}" fill="#E6EBF3" />
                                </g>
                            </g>
                        </g>
                    </g>
                </g>
            </g>
        </svg>
        <svg viewBox="{{ $d['vbCerros'] }}" preserveAspectRatio="none" class="v-cielo-cerros {{ $d['clase'] }}">
            <path d="{{ $d['cerros'][0] }}" class="v-cielo-cerro1" />
            <path d="{{ $d['cerros'][1] }}" class="v-cielo-cerro2" />
        </svg>
    @endforeach
</div>
