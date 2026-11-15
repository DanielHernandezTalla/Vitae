{{--
    Mascota de GSK: el cerdito Kowi en SVG (mismos colores que el paquete de stickers "Cerditos Kowi").
    Se usa en estados vacíos, bienvenidas y avisos de las apps (Chat, Notas, Archivos…), no en el flujo de trabajo.

    <x-mascota pose="saluda" class="h-24 w-24" />

    Poses: normal, saluda (levanta la pezuña), feliz (ojos cerrados de gusto), duerme (zzz),
    libreta (lápiz en la oreja y libreta: Notas), caja (asomado en una caja de cartón: Archivos),
    come (boca abierta: zona para soltar archivos).
    El tamaño lo da la clase; los colores son fijos (se leen igual en tema claro y oscuro).
--}}
@props(['pose' => 'normal'])

@php
    $rosa = '#F9A8C4';
    $contorno = '#E36F99';
    $hocico = '#F48BB0';
    $ojo = '#3B2A33';
    $rubor = '#F57FA6';
@endphp

<svg {{ $attributes->merge(['class' => 'shrink-0']) }} viewBox="0 0 120 120" fill="none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    {{-- Orejas --}}
    <path d="M30 40 L26 14 L50 28 Z" fill="{{ $rosa }}" stroke="{{ $contorno }}" stroke-width="3" stroke-linejoin="round"/>
    <path d="M90 40 L94 14 L70 28 Z" fill="{{ $rosa }}" stroke="{{ $contorno }}" stroke-width="3" stroke-linejoin="round"/>
    <path d="M32 34 L30 21 L42 28 Z" fill="{{ $hocico }}"/>
    <path d="M88 34 L90 21 L78 28 Z" fill="{{ $hocico }}"/>

    {{-- Cara --}}
    <circle cx="60" cy="64" r="38" fill="{{ $rosa }}" stroke="{{ $contorno }}" stroke-width="3"/>
    <ellipse cx="36" cy="74" rx="6" ry="4" fill="{{ $rubor }}" opacity=".55"/>
    <ellipse cx="84" cy="74" rx="6" ry="4" fill="{{ $rubor }}" opacity=".55"/>

    {{-- Ojos --}}
    @if ($pose === 'feliz')
        <path d="M40 58 q6 -7 12 0 M68 58 q6 -7 12 0" stroke="{{ $ojo }}" stroke-width="3.5" stroke-linecap="round"/>
    @elseif ($pose === 'duerme')
        <path d="M40 58 q6 6 12 0 M68 58 q6 6 12 0" stroke="{{ $ojo }}" stroke-width="3.5" stroke-linecap="round"/>
    @else
        <circle cx="46" cy="56" r="4.5" fill="{{ $ojo }}"/>
        <circle cx="74" cy="56" r="4.5" fill="{{ $ojo }}"/>
        <circle cx="47.5" cy="54.5" r="1.4" fill="#fff"/>
        <circle cx="75.5" cy="54.5" r="1.4" fill="#fff"/>
    @endif

    {{-- Hocico y boca --}}
    <ellipse cx="60" cy="74" rx="15" ry="10.5" fill="{{ $hocico }}" stroke="{{ $contorno }}" stroke-width="2.5"/>
    <ellipse cx="54.5" cy="74" rx="2.6" ry="3.8" fill="{{ $contorno }}"/>
    <ellipse cx="65.5" cy="74" rx="2.6" ry="3.8" fill="{{ $contorno }}"/>
    @if ($pose === 'duerme')
        <ellipse cx="60" cy="91" rx="3" ry="2.2" fill="{{ $ojo }}" opacity=".75"/>
    @elseif ($pose === 'come')
        <ellipse cx="60" cy="92.5" rx="8" ry="6" fill="#9D174D" stroke="{{ $ojo }}" stroke-width="2"/>
        <ellipse cx="60" cy="95.5" rx="4.5" ry="2.4" fill="#F48BB0"/>
    @else
        <path d="M53 89 q7 {{ $pose === 'feliz' ? 7 : 4 }} 14 0" stroke="{{ $ojo }}" stroke-width="3" stroke-linecap="round"/>
    @endif

    {{-- Extras de la pose --}}
    @if ($pose === 'saluda')
        <g transform="rotate(-24 104 62)">
            <rect x="96" y="44" width="16" height="30" rx="8" fill="{{ $rosa }}" stroke="{{ $contorno }}" stroke-width="3"/>
            <path d="M104 44 v7" stroke="{{ $contorno }}" stroke-width="2.5" stroke-linecap="round"/>
        </g>
        <path d="M110 30 q5 4 4 10 M116 24 q7 6 6 15" stroke="{{ $contorno }}" stroke-width="2.5" stroke-linecap="round"/>
    @elseif ($pose === 'duerme')
        <text x="92" y="30" font-family="system-ui, sans-serif" font-weight="800" font-size="15" fill="{{ $contorno }}">z</text>
        <text x="103" y="18" font-family="system-ui, sans-serif" font-weight="800" font-size="11" fill="{{ $contorno }}" opacity=".7">z</text>
    @elseif ($pose === 'libreta')
        {{-- Lápiz detrás de la oreja y libreta en las pezuñas --}}
        <g transform="rotate(-32 92 16)">
            <rect x="78" y="12" width="30" height="7" rx="1.5" fill="#FAC775" stroke="#BA7517" stroke-width="1.8"/>
            <path d="M108 12 l7 3.5 -7 3.5z" fill="#F7DDB6" stroke="#BA7517" stroke-width="1.8" stroke-linejoin="round"/>
            <rect x="74" y="12" width="5" height="7" rx="1.5" fill="#F48BB0" stroke="#BA7517" stroke-width="1.8"/>
        </g>
        <g transform="rotate(-6 60 102)">
            <rect x="34" y="86" width="52" height="30" rx="4" fill="#fff" stroke="#8EB55A" stroke-width="2.5"/>
            <path d="M42 96h36M42 104h26" stroke="#C5DFA3" stroke-width="2.5" stroke-linecap="round"/>
            <rect x="26" y="96" width="14" height="12" rx="6" fill="{{ $rosa }}" stroke="{{ $contorno }}" stroke-width="2.5"/>
            <rect x="80" y="96" width="14" height="12" rx="6" fill="{{ $rosa }}" stroke="{{ $contorno }}" stroke-width="2.5"/>
        </g>
    @elseif ($pose === 'caja')
        {{-- Asomado dentro de una caja de cartón --}}
        <path d="M14 84 L2 70 H44 L52 84 Z M106 84 L118 70 H76 L68 84 Z" fill="#E7CFA6" stroke="#A8865A" stroke-width="2.5" stroke-linejoin="round"/>
        <rect x="14" y="84" width="92" height="34" rx="3" fill="#D6B98C" stroke="#A8865A" stroke-width="2.5"/>
        <path d="M48 84v12" stroke="#A8865A" stroke-width="2" stroke-linecap="round" opacity=".5"/>
        <rect x="30" y="77" width="14" height="13" rx="6" fill="{{ $rosa }}" stroke="{{ $contorno }}" stroke-width="2.5"/>
        <rect x="76" y="77" width="14" height="13" rx="6" fill="{{ $rosa }}" stroke="{{ $contorno }}" stroke-width="2.5"/>
    @elseif ($pose === 'feliz')
        <path d="M100 20 l2.5 5.5 5.5 2.5 -5.5 2.5 -2.5 5.5 -2.5 -5.5 -5.5 -2.5 5.5 -2.5z" fill="#FAC775"/>
        <path d="M16 30 l1.8 4 4 1.8 -4 1.8 -1.8 4 -1.8 -4 -4 -1.8 4 -1.8z" fill="#FAC775"/>
    @endif
</svg>
