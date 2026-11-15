@props([
    'modulo' => null,
])

@php
    // Paleta (fondo -100 / texto -600) para los colores guardados en BD
    $colores = [
        'slate' => ['#f1f5f9', '#475569'],
        'gray' => ['#f3f4f6', '#4b5563'],
        'zinc' => ['#f4f4f5', '#52525b'],
        'neutral' => ['#f5f5f5', '#525252'],
        'stone' => ['#f5f5f4', '#57534e'],
        'red' => ['#fee2e2', '#dc2626'],
        'orange' => ['#ffedd5', '#ea580c'],
        'amber' => ['#fef3c7', '#d97706'],
        'yellow' => ['#fef9c3', '#ca8a04'],
        'lime' => ['#ecfccb', '#65a30d'],
        'green' => ['#dcfce7', '#16a34a'],
        'emerald' => ['#d1fae5', '#059669'],
        'teal' => ['#ccfbf1', '#0d9488'],
        'cyan' => ['#cffafe', '#0891b2'],
        'sky' => ['#e0f2fe', '#0284c7'],
        'blue' => ['#dbeafe', '#2563eb'],
        'indigo' => ['#e0e7ff', '#4f46e5'],
        'violet' => ['#ede9fe', '#7c3aed'],
        'purple' => ['#f3e8ff', '#9333ea'],
        'fuchsia' => ['#fae8ff', '#c026d3'],
        'pink' => ['#fce7f3', '#db2777'],
        'rose' => ['#ffe4e6', '#e11d48'],
        'brown' => ['#f5ebe0', '#8d5524'],
    ];
@endphp

@if ($modulo && $modulo->categorias && $modulo->categorias->count() > 0)
    <div class="space-y-6">
        {{-- Separador entre el encabezado y las categorías --}}
        <div class="pt-5">
            {{-- <span class="text-xs font-semibold uppercase tracking-wide text-gray-400">Opciones disponibles</span> --}}
        </div>

        @foreach ($modulo->categorias->sortBy('orden') as $categoria)
            @php
                $pantallas = $categoria->typePermissions
                    ->sortBy('orden')
                    ->filter(function ($pantalla) {
                        return !empty($pantalla->route_name) && \Illuminate\Support\Facades\Route::has($pantalla->route_name);
                    })
                    ->values();
            @endphp

            @if ($pantallas->count() > 0)
                <section>
                    <h2 class="mb-3 flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-gray-500">
                        <i class="bi {{ $categoria->icono ?? 'bi-folder' }} text-indigo-500"></i>
                        {{ $categoria->name }}
                    </h2>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach ($pantallas as $pantalla)
                            @php
                                $colorBase = explode('-', $pantalla->color ?? 'indigo')[0];
                                [$bgColor, $textColor] = $colores[$colorBase] ?? $colores['indigo'];
                                $target = ($pantalla->target ?? '_self') === '_blank' ? '_blank' : '_self';
                            @endphp
                            <a
                                href="{{ route($pantalla->route_name) }}"
                                target="{{ $target }}"
                                @if ($target === '_blank') rel="noopener noreferrer" @endif
                                class="group flex min-w-0 items-center gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md"
                            >
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl"
                                    style="background-color: {{ $bgColor }}; color: {{ $textColor }};"
                                >
                                    <i class="bi {{ $pantalla->icon ?? 'bi-window-stack' }} text-lg"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="m-0 truncate text-sm font-bold text-gray-900">{{ $pantalla->name }}</p>
                                    @php $subtitulo = $pantalla->description ?: ($pantalla->title ?? null); @endphp
                                    @if (!empty($subtitulo))
                                        <p class="m-0 mt-0.5 truncate text-xs font-medium text-gray-500">{{ $subtitulo }}</p>
                                    @endif
                                </div>
                                <i class="bi bi-arrow-right shrink-0 text-gray-300 transition-all duration-200 group-hover:translate-x-0.5 group-hover:text-indigo-500"></i>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    </div>
@else
    <div class="user-select-none flex min-h-64 flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center">
        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-indigo-50 ring-1 ring-indigo-200">
            <i class="bi bi-grid text-3xl text-indigo-400"></i>
        </span>
        <div>
            <h4 class="m-0 text-lg font-bold text-gray-800">Sin opciones disponibles</h4>
            <p class="mx-auto mt-1 max-w-lg text-sm font-medium text-gray-500">
                No se encontraron pantallas asignadas para este módulo.
            </p>
        </div>
    </div>
@endif
