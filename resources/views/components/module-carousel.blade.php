@props([
    'modulos' => collect(),
    'actual' => null,
    // 'claro' (barra blanca fija bajo el topbar) | 'oscuro' (integrada sobre un fondo oscuro, p. ej. la franja del inicio)
    'variante' => 'claro',
    // true: los chips no navegan; llaman a seleccionarModulo(id) del x-data que los contiene y el
    // activo se toma de "moduloSel". Ctrl/Cmd/Shift + clic siguen abriendo el módulo normal.
    'dinamico' => false,
    // Solo con dinamico: clave del módulo activo al cargar (null = Inicio). Se pinta desde el servidor
    // para que el chip correcto ya salga marcado antes de que arranque Alpine.
    'inicial' => null,
])

@php
    $moduloActualId = $actual->id ?? null;
    $esInicio = is_null($moduloActualId);
    $oscuro = $variante === 'oscuro';

    $contenedor = $oscuro
        ? 'relative z-10 border-b border-transparent'
        : 'sticky top-0 z-30 border-b border-gray-200 bg-white/95 backdrop-blur';
    $separador = $oscuro ? 'bg-white/20' : 'bg-gray-200';

    // [chip, ícono] según esté activo o no
    $estilos = $oscuro
        ? [
            'activo' => ['border-white bg-white text-indigo-700 shadow-sm', 'bg-indigo-50 text-indigo-600'],
            'normal' => ['border-white/15 bg-white/10 text-white/90 backdrop-blur hover:border-white/30 hover:bg-white/20 hover:text-white', 'bg-white/10 text-white/80 group-hover:text-white'],
        ]
        : [
            'activo' => ['border-indigo-500 bg-indigo-500 text-white shadow-sm', 'bg-white/20'],
            'normal' => ['border-gray-200 bg-white text-gray-600 shadow-sm hover:border-indigo-200 hover:text-indigo-600', 'bg-gray-100 text-gray-500 group-hover:bg-indigo-50 group-hover:text-indigo-500'],
        ];
    $baseChip = 'group flex shrink-0 items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold no-underline transition-all hover:-translate-y-0.5';
    $baseIcono = 'flex h-6 w-6 items-center justify-center rounded-full';

    // Atributos de un chip: estáticos (navegación normal) o dinámicos (Alpine)
    // $clave: nombre del módulo en minúsculas (igual que su URL, p. ej. 'core'); null = Inicio
    $attrs = function ($activo, $clave) use ($dinamico, $estilos, $baseChip, $baseIcono, $inicial) {
        if (!$dinamico) {
            return [
                'chip' => 'class="' . $baseChip . ' ' . $estilos[$activo ? 'activo' : 'normal'][0] . '"' . ($activo ? ' aria-current="page"' : ''),
                'icono' => 'class="' . $baseIcono . ' ' . $estilos[$activo ? 'activo' : 'normal'][1] . '"',
            ];
        }
        $js = $clave === null ? 'null' : "'" . addslashes(e($clave)) . "'";
        $cond = "moduloSel === {$js}";
        $activoAlCargar = $clave === $inicial;

        // El estado inicial va en el class estático (sin parpadeo antes de Alpine) y Alpine alterna
        // solo las clases que cambian: las compartidas por activo/normal quedan fijas, así quitar
        // las de un estado nunca borra una que el otro también necesita.
        $clases = function ($i, $base) use ($estilos, $cond, $activoAlCargar) {
            $activo = preg_split('/\s+/', $estilos['activo'][$i]);
            $normal = preg_split('/\s+/', $estilos['normal'][$i]);
            $comunes = array_intersect($activo, $normal);
            $soloActivo = implode(' ', array_diff($activo, $comunes));
            $soloNormal = implode(' ', array_diff($normal, $comunes));

            return 'class="' . trim($base . ' ' . implode(' ', $comunes) . ' ' . ($activoAlCargar ? $soloActivo : $soloNormal)) . '"'
                . " :class=\"{ '{$soloActivo}': {$cond}, '{$soloNormal}': !({$cond}) }\"";
        };

        return [
            'chip' => $clases(0, $baseChip)
                . ($activoAlCargar ? ' aria-current="page"' : '')
                . " :aria-current=\"{$cond} ? 'page' : null\""
                . " @click=\"if (!(\$event.ctrlKey || \$event.metaKey || \$event.shiftKey)) { \$event.preventDefault(); seleccionarModulo({$js}) }\"",
            'icono' => $clases(1, $baseIcono),
        ];
    };
@endphp

<div class="{{ $contenedor }}">
    <div @class(['flex items-center gap-2 overflow-x-auto px-4 py-2.5', 'mx-auto max-w-7xl sm:px-6' => $oscuro])
        style="scrollbar-width: thin;{{ $oscuro ? ' scrollbar-color: rgba(255,255,255,.25) transparent;' : '' }}">
        {{-- Home general (siempre disponible) --}}
        @php $a = $attrs($esInicio, null); @endphp
        <a href="{{ route('home.home') }}" title="Inicio" {!! $a['chip'] !!}>
            <span {!! $a['icono'] !!}><i class="bi bi-house-door text-sm"></i></span>
            Inicio
        </a>

        <span class="h-5 w-px shrink-0 {{ $separador }}"></span>

        {{-- Módulos --}}
        @foreach ($modulos as $m)
            @php
                $esActual = $moduloActualId && $m->id === $moduloActualId;
                $tieneRuta = !empty($m->route_name) && \Illuminate\Support\Facades\Route::has($m->route_name);
                $href = $tieneRuta ? route($m->route_name) : 'javascript:void(0)';
                $a = $attrs($esActual, mb_strtolower($m->name));
            @endphp
            <a href="{{ $href }}" title="{{ $m->name }}" @if (!$tieneRuta && !$dinamico) onclick="return false;" @endif {!! $a['chip'] !!}>
                <x-modulo-sello :de="$m" :icono="true" class="h-6 w-6" tamano-icono="text-[11px]" />
                {{ $m->name }}
            </a>
        @endforeach
    </div>
</div>
