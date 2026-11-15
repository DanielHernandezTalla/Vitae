@props([
    'entries' => [],
    'exportPdf' => false,
    'exportExcel' => false,
    'layout' => 'responsive',
    'title' => 'Filtros',
    'subtitle' => 'Filtra los resultados por múltiples criterios',
    'icon' => 'funnel',
    'clearUrl' => null,
    // Filtros opcionales: clave con la que se recuerda la selección (p. ej. "inventarioti.reporte.equipos"). Los campos
    // con 'opcional' => true empiezan ocultos y se muestran desde "Más filtros" (o se quitan con su ✕); uno con valor en
    // la URL siempre se ve y uno oculto no se envía (ni a la exportación). 'campos' => [...] si usa otros parámetros.
    // Sin esta clave el formulario funciona igual que siempre.
    'opcionales' => null,
])

@php
    // 'sidebar'    -> campos apilados (columna izquierda en pantallas grandes)
    // 'responsive' -> campos en fila (flex-wrap) en anchos amplios
    // 'grid'       -> tarjeta con header + campos en grid responsive (estilo histórico)
    $isSidebar = $layout === 'sidebar';
    $isGrid = $layout === 'grid';
    $fieldsWrapperClass = match ($layout) {
        'sidebar' => 'grid gap-3 grid-cols-1',
        'grid' => 'grid grid-cols-1 items-end gap-x-3 gap-y-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6',
        default => 'flex flex-wrap items-end gap-3',
    };

    // En 'grid' (reportes): etiqueta en texto normal con ícono opcional, campos de 40px y el campo con valor
    // marcado (data-lleno, lo pone el script de abajo) para ver de un vistazo qué filtros están aplicados.
    $claseEtiqueta = $isGrid
        ? 'mb-1 flex items-center gap-1.5 text-xs font-medium text-gray-600'
        : 'mb-0.5 block text-xs font-semibold uppercase tracking-wide text-gray-500';
    $claseCampo = $isGrid
        ? 'filtro-campo h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition placeholder:text-gray-400 hover:border-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 data-[lleno]:border-indigo-300 data-[lleno]:bg-indigo-50/60'
        : 'w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-indigo-400 focus:outline-none focus:ring-1 focus:ring-indigo-200';
    $claseError = '!border-red-400';
@endphp

<div class="{{ $isGrid ? 'mb-4 rounded-xl border border-gray-200 bg-white shadow-sm' : 'w-full' }}" @if ($opcionales) x-data="filtrosOpcionales(@js($opcionales))" @endif>
    @if ($opcionales && !$isGrid)
        <div class="mb-2 flex justify-end"><x-catalogo.menu-filtros /></div>
    @endif
    @if ($isGrid)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-t-xl border-b border-indigo-100 bg-gradient-to-r from-indigo-50 to-blue-50 px-4 py-2">
            <div class="flex items-center gap-3">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-600 text-sm text-white shadow-sm">
                    <i class="bi bi-{{ $icon }}"></i>
                </span>
                <div>
                    <h5 class="m-0 text-sm font-bold text-gray-800">{{ $title }}</h5>
                    <small class="block text-xs leading-4 text-gray-500">{{ $subtitle }}</small>
                </div>
            </div>

            @if ($exportPdf || $exportExcel || $opcionales)
                <div class="flex items-center gap-2">
                    @if ($opcionales)
                        <x-catalogo.menu-filtros />
                    @endif
                    @if ($exportPdf)
                        <button id="button-export-pdf" type="button"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-red-200 bg-red-50 px-2.5 text-xs font-semibold text-red-700 transition-colors hover:bg-red-100"
                            title="Exportar a PDF">
                            <i class="bi bi-file-earmark-pdf"></i> PDF
                        </button>
                    @endif
                    @if ($exportExcel)
                        <button id="button-export-excel" type="button"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-emerald-200 bg-green-50 px-2.5 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-100"
                            title="Exportar a Excel">
                            <i class="bi bi-file-earmark-excel"></i> Excel
                        </button>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <div class="{{ $isGrid ? 'rounded-b-xl bg-gray-50/60 px-4 py-3' : '' }}">
    <form id="form-filter" action="" class="m-0 flex flex-col gap-3" method="GET">
        @if (($exportPdf || $exportExcel) && !$isGrid)
            <div class="flex items-center justify-end gap-2">
                @csrf
                @if ($exportPdf)
                    <button id="button-export-pdf" type="button"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-red-200 bg-red-50 px-2.5 text-xs font-semibold text-red-700 transition-colors hover:bg-red-100"
                        title="Exportar a PDF">
                        <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 17v-5h1.5a1.5 1.5 0 1 1 0 3H5m12 2v-5h2m-2 3h2M5 10V7.914a1 1 0 0 1 .293-.707l3.914-3.914A1 1 0 0 1 9.914 3H18a1 1 0 0 1 1 1v6M5 19v1a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-1M10 3v4a1 1 0 0 1-1 1H5m6 4v5h1.375A1.627 1.627 0 0 0 14 15.375v-1.75A1.627 1.627 0 0 0 12.375 12H11Z" />
                        </svg>
                        PDF
                    </button>
                @endif
                @if ($exportExcel)
                    <button id="button-export-excel" type="button"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-100"
                        title="Exportar a Excel">
                        <svg class="h-4 w-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 10V7.914a1 1 0 0 1 .293-.707l3.914-3.914A1 1 0 0 1 9.914 3H18a1 1 0 0 1 1 1v6M5 19v1a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-1M10 3v4a1 1 0 0 1-1 1H5m2.665 9H6.647A1.647 1.647 0 0 1 5 15.353v-1.706A1.647 1.647 0 0 1 6.647 12h1.018M16 12l1.443 4.773L19 12m-6.057-.152-.943-.02a1.34 1.34 0 0 0-1.359 1.22 1.32 1.32 0 0 0 1.172 1.421l.536.059a1.273 1.273 0 0 1 1.226 1.718c-.2.571-.636.754-1.337.754h-1.13" />
                        </svg>
                        Excel
                    </button>
                @endif
            </div>
        @else
            @csrf
        @endif

        <div class="{{ $fieldsWrapperClass }}">
            @foreach ($entries as $key => $entry)
                @php
                    // Columnas que ocupa el campo en el layout grid: 1 por defecto; 'span' => 2|3 lo amplía
                    // (p. ej. radios con varias opciones). Desde sm (con 1 columna no aplica).
                    $span = (int) ($entry['span'] ?? 1);
                    // Filtro opcional: oculto hasta elegirlo en "Más filtros", salvo que venga aplicado en la URL
                    $opcional = $opcionales && !empty($entry['opcional']) && ($entry['type'] ?? null) !== 'hidden';
                    $aplicado = $opcional && collect($entry['campos'] ?? [$entry['name']])->contains(fn ($campo) => request()->filled($campo));
                    // Ícono de la etiqueta (solo grid): 'icon' => 'upc-scan' en el campo; fechas y horas lo traen solo
                    $icono = $isGrid ? ($entry['icon'] ?? match ($entry['type'] ?? null) {
                        'date' => 'calendar3',
                        'time' => 'clock',
                        default => null,
                    }) : null;
                @endphp
                <div @class([
                    'w-full' => $isGrid && ($entry['type'] ?? null) !== 'hidden',
                    // sm tiene 2 columnas y lg 3: un span mayor crearía columnas de más
                    'min-[640px]:col-span-2' => $isGrid && $span >= 2,
                    'min-[1024px]:col-span-3' => $isGrid && $span >= 3,
                    'hidden' => ($entry['type'] ?? null) === 'hidden',
                    'w-full min-w-48 sm:w-auto' => !$isGrid && !$isSidebar,
                    'relative' => $opcional,
                ])
                    @if ($opcional)
                        data-filtro-opcional="{{ $entry['name'] }}" data-etiqueta="{{ ucfirst($entry['label']) }}" data-aplicado="{{ $aplicado ? '1' : '0' }}"
                        x-show="visible(@js($entry['name']))" @unless ($aplicado) x-cloak @endunless
                    @endif
                >
                    @if ($opcional)
                        <button type="button" class="absolute right-0 top-0 rounded px-1 text-gray-400 hover:bg-red-50 hover:text-red-600"
                            title="Quitar el filtro {{ $entry['label'] }}" @click="quitar(@js($entry['name']))">
                            <i class="bi bi-x-lg text-[11px]"></i>
                        </button>
                    @endif

                    @if ($entry['type'] == 'select')
                        <label for="{{ $entry['name'] }}"
                            class="{{ $claseEtiqueta }}">
                            @if ($icono)<i class="bi bi-{{ $icono }} text-gray-400" aria-hidden="true"></i>@endif
                            {{ ucfirst($entry['label']) }}
                        </label>
                        <select name="{{ $entry['name'] }}" id="{{ $entry['name'] }}"
                            class="{{ $claseCampo }} @error($entry['name']) {{ $claseError }} @enderror"
                            {{ $key == 0 ? 'autofocus' : '' }}>
                            <option value="">{{ $entry['placeholder'] }}</option>
                            @isset($entry['filtroId'])
                                @foreach ($entry['options'] as $optKey => $option)
                                    <option class="hidden" value="{{ $option->name }}"
                                        {{ $option->name == old($entry['name'], $entry['value']) ? 'selected' : '' }}
                                        data-select-options='{{ $entry['filtroId'] }}' data-filter='{{ $option->filter }}'>
                                        {{ $option->value }}</option>
                                @endforeach
                            @else
                                @foreach ($entry['options'] as $optKey => $option)
                                    <option value="{{ $option->name }}"
                                        {{ $option->name == old($entry['name'], $entry['value']) ? 'selected' : '' }}>
                                        {{ $option->value }}</option>
                                @endforeach
                            @endisset
                        </select>
                        @error($entry['name'])
                            <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    @elseif ($entry['type'] == 'checkbox')
                        <div @class([
                            'flex items-center gap-2 bg-white px-3',
                            'h-9 rounded-lg border border-slate-300 shadow-sm transition hover:border-slate-400 has-[:checked]:border-indigo-300 has-[:checked]:bg-indigo-50/60' => $isGrid,
                            'h-[2.375rem] rounded-md border border-gray-300' => !$isGrid,
                        ])>
                            <input id="{{ $entry['name'] }}" name="{{ $entry['name'] }}" type="checkbox"
                                value="on"
                                class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-200"
                                {{ $entry['value'] == 'on' ? 'checked' : '' }}>
                            <label for="{{ $entry['name'] }}"
                                class="cursor-pointer whitespace-nowrap text-sm text-gray-700">{{ $entry['label'] }}</label>
                        </div>
                    @elseif ($entry['type'] == 'radio')
                        <div>
                            <label class="{{ $claseEtiqueta }}">
                                @if ($icono)<i class="bi bi-{{ $icono }} text-gray-400" aria-hidden="true"></i>@endif
                                {{ ucfirst($entry['label']) }}
                            </label>
                            @if ($isGrid)
                                {{-- Botones segmentados: siguen siendo radios (mismo name/value), la opción elegida se rellena.
                                     Si las opciones no caben en una columna, textos cortos o 'span' => 2 en el campo --}}
                                <div class="flex h-9 gap-1 overflow-x-auto rounded-lg border border-slate-300 bg-white p-0.5 shadow-sm">
                                    @foreach ($entry['options'] as $optKey => $option)
                                        <label for="{{ $entry['name'] . '_' . $optKey }}" class="relative flex min-w-fit flex-1 cursor-pointer">
                                            <input type="radio" id="{{ $entry['name'] . '_' . $optKey }}"
                                                name="{{ $entry['name'] }}" value="{{ $option['value'] }}"
                                                {{ old($entry['name'], request()->input($entry['name'], $entry['value'] ?? null)) == $option['value'] ? 'checked' : '' }}
                                                class="peer sr-only">
                                            <span class="flex w-full items-center justify-center whitespace-nowrap rounded-md px-2.5 text-[13px] text-gray-600 transition hover:bg-gray-100 peer-checked:bg-indigo-100 peer-checked:font-semibold peer-checked:text-indigo-700 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500/30">
                                                {{ $option['label'] }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                            {{-- Una sola línea con la altura de los demás inputs; si las opciones no caben en una
                                 columna, usar textos cortos o 'span' => 2 en el campo --}}
                            <div class="flex h-[2.375rem] items-center gap-2.5 overflow-x-auto rounded-md border border-gray-300 bg-white px-2.5">
                                @foreach ($entry['options'] as $optKey => $option)
                                    <div class="flex shrink-0 items-center gap-1">
                                        <input type="radio" id="{{ $entry['name'] . '_' . $optKey }}"
                                            name="{{ $entry['name'] }}" value="{{ $option['value'] }}"
                                            {{ old($entry['name'], request()->input($entry['name'], $entry['value'] ?? null)) == $option['value'] ? 'checked' : '' }}
                                            class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-200">
                                        <label for="{{ $entry['name'] . '_' . $optKey }}"
                                            class="cursor-pointer whitespace-nowrap text-[13px] text-gray-700">
                                            {{ $option['label'] }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    @elseif ($entry['type'] == 'hidden')
                        <input type="{{ $entry['type'] }}" name="{{ $entry['name'] }}"
                            id="{{ $entry['name'] }}" value="{{ old($entry['name'], $entry['value']) }}" />
                    @elseif ($entry['type'] == 'dynamic_packages')
                        <label class="{{ $claseEtiqueta }}">
                            @if ($icono)<i class="bi bi-{{ $icono }} text-gray-400" aria-hidden="true"></i>@endif
                            {{ ucfirst($entry['label']) }}
                        </label>
                        <div id="dynamic-{{ $entry['name'] }}-container">
                            @php
                                $oldValues = old($entry['name']);
                                $values = is_array($oldValues)
                                    ? $oldValues
                                    : (isset($entry['value']) && is_array($entry['value'])
                                        ? $entry['value']
                                        : ['']);
                            @endphp
                            @foreach ($values as $index => $value)
                                <div class="package-input-group mb-2 flex items-center gap-2">
                                    <input type="text" name="{{ $entry['name'] }}[]"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 focus:border-indigo-400 focus:outline-none focus:ring-1 focus:ring-indigo-200 @error($entry['name'] . '.' . $index) border-red-400 @enderror"
                                        value="{{ $value }}" placeholder="{{ $entry['placeholder'] }}">
                                    <button type="button"
                                        class="btn-remove-package inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-red-200 bg-red-50 text-red-600 transition-colors hover:bg-red-100"
                                        title="Eliminar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                                @error($entry['name'] . '.' . $index)
                                    <div class="mb-2 text-xs text-red-600">{{ $message }}</div>
                                @enderror
                            @endforeach
                        </div>
                        <button type="button" id="add-{{ $entry['name'] }}-btn"
                            class="dsh-btn dsh-btn-secondary mt-1">
                            <i class="bi bi-plus-lg"></i> Agregar {{ strtolower($entry['label']) }}
                        </button>
                    @else
                        <label for="{{ $entry['name'] }}"
                            class="{{ $claseEtiqueta }}">
                            @if ($icono)<i class="bi bi-{{ $icono }} text-gray-400" aria-hidden="true"></i>@endif
                            {{ ucfirst($entry['label']) }}
                        </label>
                        <input type="{{ $entry['type'] }}" name="{{ $entry['name'] }}"
                            id="{{ $entry['name'] }}"
                            class="{{ $claseCampo }} @error($entry['name']) {{ $claseError }} @enderror"
                            placeholder="{{ $entry['placeholder'] }}"
                            value="{{ old($entry['name'], $entry['value']) }}"
                            {{ $key == 0 ? 'autofocus' : '' }} />
                        @error($entry['name'])
                            <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    @endif
                </div>
            @endforeach

            @if (!$isSidebar)
                <div class="flex items-center gap-2">
                    <button id="button-filter-submit" type="submit" class="dsh-btn dsh-btn-primary {{ $isGrid ? 'h-9' : 'h-[2.375rem]' }} justify-center px-4 text-sm">
                        <i class="bi bi-search"></i> {{ $isGrid ? 'Buscar' : 'Filtrar' }}
                    </button>
                    @if ($isGrid)
                        @if ($clearUrl)
                            <a href="{{ $clearUrl }}" class="dsh-btn dsh-btn-secondary h-9 whitespace-nowrap px-4 text-sm">
                                <i class="bi bi-x-circle"></i> Limpiar
                            </a>
                        @else
                            <button type="reset" class="dsh-btn dsh-btn-secondary h-9 whitespace-nowrap px-4 text-sm">
                                <i class="bi bi-x-circle"></i> Limpiar
                            </button>
                        @endif
                    @endif
                </div>
            @endif
        </div>

        @if ($isSidebar)
            <div class="flex-1"></div>
            <button id="button-filter-submit" type="submit" class="dsh-btn dsh-btn-primary w-full justify-center">
                <i class="bi bi-funnel"></i> Filtrar
            </button>
        @endif
    </form>
    </div>
</div>


<script>
    document.addEventListener('DOMContentLoaded', e => {
        const queryString = window.location.search;
        const urlParams = new URLSearchParams(queryString);
        const entries = urlParams.entries();

        for (const entry of entries) {
            const selectElement = document.getElementById(entry[0]);
            if (selectElement) {
                selectElement.value = entry[1];
            }
        }

        const selectElements = document.querySelectorAll('select');
        selectElements.forEach(select => {
            const name = select.name;
            const value = select.value;
            document.querySelectorAll(`[data-select-options='${name}']`).forEach(element => {
                if (element.getAttribute('data-filter') == value) {
                    element.classList.remove('hidden');
                } else {
                    element.classList.add('hidden');
                    element.selected = false;
                }
            });
        });

        // SECCION PARA dynamic_packages
        document.querySelectorAll('[id^="add-"][id$="-btn"]').forEach(addBtn => {
            const name = addBtn.id.replace('add-', '').replace('-btn', '');
            const container = document.getElementById(`dynamic-${name}-container`);

            addBtn.addEventListener('click', () => {
                const div = document.createElement('div');
                div.className = 'package-input-group mb-2 flex gap-2';

                const input = document.createElement('input');
                input.type = 'text';
                input.name = `${name}[]`;
                input.className = 'w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 focus:border-indigo-400 focus:outline-none focus:ring-1 focus:ring-indigo-200 grow';
                input.placeholder = `Ingrese ${name}`;

                const btnRemove = document.createElement('button');
                btnRemove.type = 'button';
                btnRemove.className =
                    'btn-remove-package inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-red-200 bg-red-50 text-red-600 transition-colors hover:bg-red-100';
                btnRemove.innerHTML = '<i class="bi bi-trash"></i>';

                btnRemove.addEventListener('click', () => div.remove());

                div.appendChild(input);
                div.appendChild(btnRemove);
                container.appendChild(div);
            });

            container.querySelectorAll('.btn-remove-package').forEach(button => {
                button.addEventListener('click', (e) => {
                    e.target.closest('.package-input-group').remove();
                });
            });
        });

        // Campos con valor (layout grid): data-lleno los resalta; se evalúa después de copiar los valores de la URL
        document.querySelectorAll('#form-filter .filtro-campo').forEach(campo => {
            const marcar = () => campo.toggleAttribute('data-lleno', campo.value !== '');
            marcar();
            campo.addEventListener('input', marcar);
            campo.addEventListener('change', marcar);
        });
    })

    document.addEventListener('change', e => {
        if (e.target.matches('select')) {
            const name = e.target.name;
            const value = e.target.value;

            document.querySelectorAll(`[data-select-options='${name}']`).forEach(element => {
                if (element.getAttribute('data-filter') == value) {
                    element.classList.remove('hidden');
                } else {
                    element.classList.add('hidden');
                    element.selected = false;
                }
            });
        }
    })

    // Botón exportar Excel: cambia el form a POST y acción /excel
    document.getElementById('button-export-excel')?.addEventListener('click', function(e) {
        e.preventDefault();

        let form = document.getElementById('form-filter');
        let originalAction = form.action;
        let originalMethod = form.method;

        form.action = originalAction.split('?')[0] + '/excel';
        form.method = 'POST';
        form.submit();

        form.action = originalAction;
        form.method = originalMethod;
    });

    // Botón exportar PDF: cambia el form a POST y acción /pdf
    document.getElementById('button-export-pdf')?.addEventListener('click', function(e) {
        e.preventDefault();

        let form = document.getElementById('form-filter');
        let originalAction = form.action;
        let originalMethod = form.method;

        form.action = originalAction.split('?')[0] + '/pdf';
        form.method = 'POST';
        form.submit();

        form.action = originalAction;
        form.method = originalMethod;
    });

    document.querySelectorAll('input[type="radio"]').forEach((radio) => {
        radio.addEventListener('change', function() {
            const groupName = this.name;
            if (this.checked) {
                document.querySelectorAll(`input[type="radio"][name="${groupName}"]`).forEach(r => {
                    r.dataset.waschecked = 'false';
                });
                this.dataset.waschecked = 'true';
            }
        });
    });
</script>
