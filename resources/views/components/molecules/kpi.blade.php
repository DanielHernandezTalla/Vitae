{{--
    Tarjeta KPI para reportes (mismo estilo que las de Posweb2: degradado suave y círculos decorativos).
    Uso: <x-molecules.kpi label="Registros" :valor="number_format($n)" icono="bi-list-ol" tono="indigo" nota="..." />
    Tonos: violeta | verde | naranja | indigo | ambar | rosa | cielo
    Opcionales:
    - atenuar (bool): tarjeta en gris para un valor que no pesa, así no compite con las demás. Por defecto se
      atenúa sola cuando el valor es 0 o '—' (0, 0.0, $0, 0%); :atenuar="false" la deja siempre a color.
    - href + accion: la tarjeta es una liga (p. ej. a otra vista del reporte) y muestra "accion →" abajo a la derecha.
--}}
@props([
    'label',
    'valor',
    'icono' => 'bi-bar-chart',
    'tono' => 'indigo',
    'nota' => null,
    'atenuar' => null,
    'href' => null,
    'accion' => null,
])

@php
    $tonos = [
        'violeta' => ['bg' => 'linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%)', 'circulo' => 'rgba(139, 92, 246, .12)', 'texto' => '#7c3aed', 'borde' => '#ddd6fe'],
        'verde' => ['bg' => 'linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%)', 'circulo' => 'rgba(20, 184, 166, .12)', 'texto' => '#0d9488', 'borde' => '#bbf7d0'],
        'naranja' => ['bg' => 'linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%)', 'circulo' => 'rgba(249, 115, 22, .12)', 'texto' => '#ea580c', 'borde' => '#fed7aa'],
        'indigo' => ['bg' => 'linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%)', 'circulo' => 'rgba(99, 102, 241, .12)', 'texto' => '#4f46e5', 'borde' => '#c7d2fe'],
        'ambar' => ['bg' => 'linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%)', 'circulo' => 'rgba(245, 158, 11, .14)', 'texto' => '#b45309', 'borde' => '#fde68a'],
        'rosa' => ['bg' => 'linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%)', 'circulo' => 'rgba(244, 63, 94, .12)', 'texto' => '#e11d48', 'borde' => '#fecdd3'],
        'cielo' => ['bg' => 'linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%)', 'circulo' => 'rgba(14, 165, 233, .12)', 'texto' => '#0284c7', 'borde' => '#bae6fd'],
        'gris' => ['bg' => '#f8fafc', 'circulo' => 'rgba(148, 163, 184, .10)', 'texto' => '#94a3b8', 'borde' => '#e2e8f0'],
    ];
    $atenuar ??= (bool) preg_match('/^(\$\s*)?(0+([.,]0+)?\s*%?|—|-)$/u', trim((string) $valor));
    $c = $atenuar ? $tonos['gris'] : ($tonos[$tono] ?? $tonos['indigo']);
    $etiqueta = $href ? 'a' : 'div';
    $clases = 'relative block min-w-0 overflow-hidden rounded-xl border px-4 py-3 shadow-sm'
        . ($href ? ' no-underline transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40' : '');
@endphp

{{-- Compacta: el ícono va en la esquina para que la etiqueta, el número y la nota queden en tres líneas cortas --}}
<{{ $etiqueta }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => $clases]) }}
    style="background: {{ $c['bg'] }}; border-color: {{ $c['borde'] }};">
    <span class="pointer-events-none absolute -right-6 -top-6 h-20 w-20 rounded-full" style="background: {{ $c['circulo'] }};"></span>
    <span class="absolute right-3 top-3 flex h-8 w-8 items-center justify-center rounded-lg bg-white/70 shadow-sm" style="color: {{ $c['texto'] }};"><i class="bi {{ $icono }}"></i></span>
    <p class="relative m-0 truncate pr-10 text-[11px] font-semibold uppercase tracking-wide" style="color: {{ $c['texto'] }};">{{ $label }}</p>
    <p @class(['relative m-0 mt-1 truncate pr-10 text-xl font-bold tracking-tight', 'text-slate-900' => !$atenuar, 'text-slate-400' => $atenuar]) style="font-variant-numeric: tabular-nums;" title="{{ $valor }}">{{ $valor }}</p>
    @if ($nota || $accion)
        <div class="relative flex items-center gap-2">
            @if ($nota)
                <p @class(['m-0 min-w-0 flex-1 truncate text-xs', 'text-slate-500' => !$atenuar, 'text-slate-400' => $atenuar]) title="{{ $nota }}">{{ $nota }}</p>
            @endif
            @if ($accion)
                <span class="ml-auto shrink-0 text-[11px] font-semibold" style="color: {{ $c['texto'] }};">{{ $accion }} <i class="bi bi-arrow-right"></i></span>
            @endif
        </div>
    @endif
</{{ $etiqueta }}>
