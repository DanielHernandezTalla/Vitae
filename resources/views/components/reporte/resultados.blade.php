{{--
    Tarjeta de resultados de un reporte: encabezado (título, pestañas, buscador, chips de filtros y exportar) + la tabla en el slot.
    Es la pareja de x-catalogo.listado para los reportes.

    Uso mínimo:
        <x-reporte.resultados titulo="Recepciones con guía" :chips="$chips">
            <div class="dsh-table-wrap"> …tabla… </div>
        </x-reporte.resultados>

    Opcionales:
    - icono: ícono del título (bi-*). Con pestañas no se muestra el título: las pestañas hacen de título.
    - pestanas: ['general' => 'Embarques', 'totales' => ['texto' => 'Totales por granja', 'icono' => 'bi-house']].
      Cambian el parámetro de la URL (parametro, por defecto "tipo") conservando los demás filtros. La activa es la que
      coincide con request(parametro) o, si no viene, la primera. Muestra `conteo` en la pestaña activa.
    - buscador: true o el texto del placeholder. Crea `q` (Alpine) para que los renglones se filtren solos con
      x-show="!q || @js($texto).includes(q.toLowerCase())", donde $texto es el texto del renglón en minúsculas.
    - exportar: botones PDF y Excel (x-molecules.exportar; envían el form-filter). exportar="excel" solo Excel.
--}}
@props([
    'titulo' => null,
    'icono' => 'bi-table',
    'chips' => [],
    'pestanas' => [],
    'parametro' => 'tipo',
    'conteo' => null,
    'buscador' => false,
    'exportar' => false,
])

@php
    $chips = array_filter((array) $chips);
    $pestanas = collect($pestanas)->map(fn ($p) => is_array($p) ? $p + ['icono' => null] : ['texto' => $p, 'icono' => null]);
    $activa = request($parametro, $pestanas->keys()->first());
    $placeholder = is_string($buscador) ? $buscador : 'Buscar…';
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0 rounded-2xl border border-slate-300/70 bg-white p-4 shadow-sm']) }}
    @if ($buscador) x-data="{ q: '' }" @endif>
    <div class="mb-3 flex flex-wrap items-center gap-2">
        @if ($pestanas->isNotEmpty())
            <nav class="flex gap-0.5 rounded-lg bg-slate-100 p-0.5" aria-label="Vista del reporte">
                @foreach ($pestanas as $valor => $p)
                    @php $esActiva = (string) $activa === (string) $valor; @endphp
                    <a href="{{ request()->fullUrlWithQuery([$parametro => $valor]) }}"
                        @class([
                            'inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-[13px] no-underline transition',
                            'bg-white font-semibold text-indigo-700 shadow-sm' => $esActiva,
                            'font-medium text-slate-500 hover:text-slate-800' => !$esActiva,
                        ])
                        @if ($esActiva) aria-current="page" @endif>
                        @if ($p['icono'])<i class="bi {{ $p['icono'] }}"></i>@endif
                        {{ $p['texto'] }}
                        @if ($esActiva && $conteo !== null)
                            <span class="text-xs font-medium text-slate-400">{{ is_numeric($conteo) ? number_format($conteo) : $conteo }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        @elseif ($titulo)
            <h2 class="m-0 flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600"><i class="bi {{ $icono }} text-sm"></i></span>
                {{ $titulo }}
            </h2>
        @endif

        {{-- Buscador rápido: filtra los renglones ya cargados (no recarga) --}}
        @if ($buscador)
            <label class="relative m-0 w-full sm:ml-1 sm:w-64">
                <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                <input type="search" x-model.debounce.150ms="q" placeholder="{{ $placeholder }}"
                    class="h-9 w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 text-sm text-gray-800 placeholder:text-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </label>
        @endif

        @if ($chips || $exportar)
            <div class="flex flex-wrap items-center gap-1.5 sm:ml-auto">
                @foreach ($chips as $chip)
                    <span class="rounded-full border border-kowi-200 bg-kowi-50 px-2.5 py-0.5 text-xs font-semibold text-kowi-700">{{ $chip }}</span>
                @endforeach
                @if ($exportar)
                    <x-molecules.exportar class="ml-1" :pdf="$exportar !== 'excel'" :excel="$exportar !== 'pdf'" />
                @endif
            </div>
        @endif
    </div>

    {{ $slot }}
</div>
