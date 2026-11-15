<?php
// Genera el logo GSK (hexágono segmentado + cerdo en espacio negativo) como SVG.
// Uso: php resources/brand/generar-logo.php public/images/brand
$out = $argv[1];
@mkdir($out, 0777, true);

const C = 256;
function f($n) { return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.'); }
function hex($R) { // hexágono con vértice arriba
    $p = [];
    for ($k = 0; $k < 6; $k++) { $a = deg2rad(-90 + 60 * $k); $p[] = f(C + $R * cos($a)) . ' ' . f(C + $R * sin($a)); }
    return 'M' . implode('L', $p) . 'Z';
}
function apo2R($a) { return $a / cos(deg2rad(30)); }

// Cerdo trazado sobre la imagen de referencia (1024 px, centro 518,530, radio 455)
$pigSrc = [[398,462],[472,416],[515,393],[615,445],[760,385],[724,466],[752,486],[792,540],[836,545],[830,612],[760,650],[662,678],[575,662],[515,688],[440,634],[398,607]];
$eyeSrc = [712, 537, 18];

function mark($opt) {
    global $pigSrc, $eyeSrc;
    $R1 = 240; $s = $R1 / 455;
    $map = fn($x, $y) => [C + ($x - 518) * $s, C + ($y - 530) * $s];
    $a1 = $R1 * cos(deg2rad(30));
    $a1i = $a1 - $opt['ring'];
    $a2 = $a1i - $opt['gap'];
    $d = hex($R1) . hex(apo2R($a1i)) . hex(apo2R($a2));

    $pig = '';
    foreach ($pigSrc as $i => [$x, $y]) { [$X, $Y] = $map($x, $y); $pig .= ($i ? 'L' : 'M') . f($X) . ' ' . f($Y); }
    $pig .= 'Z';
    [$ex, $ey] = $map($eyeSrc[0], $eyeSrc[1]); $er = $opt['eye'];
    $eye = 'M' . f($ex - $er) . ' ' . f($ey) . 'a' . f($er) . ' ' . f($er) . ' 0 1 0 ' . f(2 * $er) . ' 0a' . f($er) . ' ' . f($er) . ' 0 1 0 ' . f(-2 * $er) . ' 0Z';

    $lines = '';
    foreach ([-120, -60, 0, 60, 120, 180] as $deg) {
        $a = deg2rad($deg);
        $r0 = $opt['lineStart'] ?? 0; $lines .= 'M' . f(C + $r0 * cos($a)) . ' ' . f(C + $r0 * sin($a)) . 'L' . f(C + 300 * cos($a)) . ' ' . f(C + 300 * sin($a));
    }
    return compact('d', 'pig', 'eye', 'lines');
}

function svgMark($color, $opt, $id, $transform = null) {
    $m = mark($opt);
    $t = $transform ? " transform=\"$transform\"" : '';
    return <<<SVG
<defs><mask id="$id" maskUnits="userSpaceOnUse" x="0" y="0" width="512" height="512"><rect width="512" height="512" fill="#fff"/><path d="{$m['lines']}" stroke="#000" stroke-width="{$opt['gap']}" fill="none"/><path d="{$m['pig']}" fill="#000" stroke="#000" stroke-width="{$opt['pigGap']}" stroke-linejoin="round"/></mask></defs>
<g fill="$color"$t><path fill-rule="evenodd" mask="url(#$id)" d="{$m['d']}"/><path fill-rule="evenodd" stroke="$color" stroke-width="{$opt['pigSoft']}" stroke-linejoin="round" d="{$m['pig']}{$m['eye']}"/></g>
SVG;
}

$full = ['ring' => 62, 'gap' => 18, 'pigGap' => 34, 'pigSoft' => 0, 'eye' => 10];
$small = ['ring' => 70, 'gap' => 30, 'pigGap' => 52, 'pigSoft' => 0, 'eye' => 16, 'lineStart' => 150];

$wrap = fn($body, $title) => "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 512 512\" role=\"img\" aria-label=\"$title\">\n$body\n</svg>\n";

$files = [
    'gsk-mark.svg'       => $wrap(svgMark('#4338CA', $full, 'gsk-m'), 'GSK'),
    'gsk-mark-white.svg' => $wrap(svgMark('#FFFFFF', $full, 'gsk-mw'), 'GSK'),
    'gsk-mark-dark.svg'  => $wrap(svgMark('#1E293B', $full, 'gsk-md'), 'GSK'),
    // Símbolo simplificado en blanco, sin fondo: lo usan los íconos de las apps (resources/brand/iconos.mjs)
    'gsk-mark-white-simple.svg' => $wrap(svgMark('#FFFFFF', $small, 'gsk-mws'), 'GSK'),
    // Ícono: fondo pizarra redondeado + símbolo simplificado en blanco
    'gsk-icon.svg'       => $wrap('<rect width="512" height="512" rx="112" fill="#1E293B"/>' . "\n" . svgMark('#FFFFFF', $small, 'gsk-i', 'translate(56 56) scale(.78125)'), 'GSK'),
    // Maskable (PWA): fondo completo, símbolo dentro de la zona segura
    'gsk-icon-maskable.svg' => $wrap('<rect width="512" height="512" fill="#1E293B"/>' . "\n" . svgMark('#FFFFFF', $small, 'gsk-im', 'translate(99 99) scale(.6133)'), 'GSK'),
];
foreach ($files as $name => $svg) file_put_contents("$out/$name", $svg);
echo implode("\n", array_keys($files)), "\n";
