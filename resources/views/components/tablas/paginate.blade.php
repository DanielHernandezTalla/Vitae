{{-- @if ($data->withQueryString()->lastPage() != 1)
    <div class="section-min" data-paginacion>
        {!! $data->withQueryString()->links('pagination::bootstrap-5') !!}
    </div>
@endif --}}

@props([
    'data' => null,
    'manual' => false,
    'currentPage' => 1,
    'maxPages' => 1,
])

@if ($manual)
    @if ($maxPages > 1)
        <nav class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between" data-paginacion>
            <p class="m-0 text-[13px] text-muted">
                Página <span class="font-medium">{{ $currentPage }}</span>
                de <span class="font-medium">{{ $maxPages }}</span>
            </p>

            <div class="flex items-center gap-1">
                @if ($currentPage > 1)
                    <a
                        href="{{ request()->fullUrlWithQuery(['page' => $currentPage - 1]) }}"
                        class="inline-flex items-center min-w-8 justify-center rounded-full px-2.5 py-1.5 text-[13px] no-underline text-gray-700 transition-colors hover:bg-gray-100"
                    >
                        <i class="bi bi-chevron-left"></i>
                    </a>
                @endif

                @for ($page = 1; $page <= $maxPages; $page++)
                    @if ($page === 1 || $page === $maxPages || abs($page - $currentPage) <= 1)
                        @if ($page === $currentPage)
                            <span class="inline-flex items-center min-w-8 justify-center rounded-full bg-boton px-2.5 py-1.5 text-[13px] font-medium text-white">
                                {{ $page }}
                            </span>
                        @else
                            <a
                                href="{{ request()->fullUrlWithQuery(['page' => $page]) }}"
                                class="inline-flex items-center min-w-8 justify-center rounded-full px-2.5 py-1.5 text-[13px] no-underline text-gray-700 transition-colors hover:bg-gray-100"
                            >
                                {{ $page }}
                            </a>
                        @endif
                    @elseif ($page === 2 || $page === $maxPages - 1)
                        <span class="inline-flex items-center px-2 py-1.5 text-xs text-gray-500">...</span>
                    @endif
                @endfor

                @if ($currentPage < $maxPages)
                    <a
                        href="{{ request()->fullUrlWithQuery(['page' => $currentPage + 1]) }}"
                        class="inline-flex items-center min-w-8 justify-center rounded-full px-2.5 py-1.5 text-[13px] no-underline text-gray-700 transition-colors hover:bg-gray-100"
                    >
                        <i class="bi bi-chevron-right"></i>
                    </a>
                @endif
            </div>
        </nav>
    @endif
@elseif ($data && $data->hasPages())
    <nav class="flex items-center justify-between px-4 py-3 sm:px-6" data-paginacion>
        {{-- Información de resultados --}}
        <div class="hidden sm:block">
            <p class="text-[13px] text-muted">
                Mostrando
                <span class="font-medium">{{ $data->firstItem() }}</span>
                a
                <span class="font-medium">{{ $data->lastItem() }}</span>
                de
                <span class="font-medium">{{ $data->total() }}</span>
                resultados
            </p>
        </div>

        {{-- Botones de paginación --}}
        <div class="flex items-center gap-1">
            {{-- Botón Anterior --}}
            @if ($data->onFirstPage())
                <span
                    class="inline-flex cursor-not-allowed items-center min-w-8 justify-center rounded-full px-2.5 py-1.5 text-[13px] no-underline text-gray-300"
                >
                    <i class="bi bi-chevron-left"></i>
                </span>
            @else
                <a
                    href="{{ $data->previousPageUrl() }}"
                    class="inline-flex items-center min-w-8 justify-center rounded-full px-2.5 py-1.5 text-[13px] no-underline text-gray-700 transition-colors hover:bg-gray-100"
                >
                    <i class="bi bi-chevron-left"></i>
                </a>
            @endif

            {{-- Páginas: la primera, la última y las vecinas de la actual; lo demás se resume en "…".
                 Hasta 7 páginas se muestran todas; con más, siempre 7 lugares (p. ej. 1 … 5 6 7 … 12). --}}
            @php
                $actual = $data->currentPage();
                $ultima = $data->lastPage();
                if ($ultima <= 7) {
                    $paginas = range(1, $ultima);
                } else {
                    $desde = max(2, min($actual - 1, $ultima - 4));
                    $hasta = min($ultima - 1, max($actual + 1, 5));
                    // "…" solo si resume 2 o más páginas; si resumiría una sola, mejor se muestra esa página
                    $desde = $desde === 3 ? 2 : $desde;
                    $hasta = $hasta === $ultima - 2 ? $ultima - 1 : $hasta;
                    $paginas = array_merge([1], $desde > 2 ? ['…'] : [], range($desde, $hasta), $hasta < $ultima - 1 ? ['…'] : [], [$ultima]);
                }
            @endphp
            @foreach ($paginas as $page)
                @if ($page === '…')
                    <span class="inline-flex items-center px-1.5 py-1.5 text-xs text-gray-400">…</span>
                @elseif ($page == $actual)
                    <span
                        class="inline-flex items-center min-w-8 justify-center rounded-full bg-boton px-2.5 py-1.5 text-[13px] font-medium text-white"
                        aria-current="page"
                    >
                        {{ $page }}
                    </span>
                @else
                    <a
                        href="{{ $data->url($page) }}"
                        class="inline-flex items-center min-w-8 justify-center rounded-full px-2.5 py-1.5 text-[13px] no-underline text-gray-700 transition-colors hover:bg-gray-100"
                    >
                        {{ $page }}
                    </a>
                @endif
            @endforeach

            {{-- Botón Siguiente --}}
            @if ($data->hasMorePages())
                <a
                    href="{{ $data->nextPageUrl() }}"
                    class="inline-flex items-center min-w-8 justify-center rounded-full px-2.5 py-1.5 text-[13px] no-underline text-gray-700 transition-colors hover:bg-gray-100"
                >
                    <i class="bi bi-chevron-right"></i>
                </a>
            @else
                <span
                    class="inline-flex cursor-not-allowed items-center min-w-8 justify-center rounded-full px-2.5 py-1.5 text-[13px] no-underline text-gray-300"
                >
                    <i class="bi bi-chevron-right"></i>
                </span>
            @endif
        </div>
    </nav>
@endif
