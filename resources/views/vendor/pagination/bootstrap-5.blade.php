@if ($paginator->hasPages())
    <nav style="margin-top: 2rem; padding-top: 0.6rem; border-top: 1px solid #f1f5f9;">
        <div class="d-none flex-sm-fill d-sm-flex align-items-sm-center justify-content-sm-between">
            <div>
                <p class="mb-0" style="font-size: 0.7rem; color: #94a3b8;">
                    {!! __('Showing') !!} <span class="fw-semibold" style="color: #475569;">{{ $paginator->firstItem() }}</span> {!! __('to') !!} <span class="fw-semibold" style="color: #475569;">{{ $paginator->lastItem() }}</span> {!! __('of') !!} <span class="fw-semibold" style="color: #475569;">{{ $paginator->total() }}</span> {!! __('results') !!}
                </p>
            </div>

            <div>
                <ul class="pagination mb-0" style="gap: 2px;">
                    @if ($paginator->onFirstPage())
                        <li class="page-item disabled" aria-disabled="true" aria-label="@lang('pagination.previous')">
                            <span class="page-link border-0" style="background: transparent; color: #cbd5e1; width: 22px; height: 22px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; padding: 0;">&lsaquo;</span>
                        </li>
                    @else
                        <li class="page-item">
                            <a class="page-link border-0" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="@lang('pagination.previous')" style="color: #64748b; width: 22px; height: 22px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; padding: 0; transition: all 0.15s;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">&lsaquo;</a>
                        </li>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <li class="page-item disabled" aria-disabled="true"><span class="page-link border-0" style="background: transparent; color: #cbd5e1; width: 22px; height: 22px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 0.65rem; padding: 0;">{{ $element }}</span></li>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <li class="page-item active" aria-current="page"><span class="page-link border-0 fw-semibold" style="background: #059669; color: #fff; width: 22px; height: 22px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 0.68rem; padding: 0; box-shadow: 0 1px 3px rgba(5,150,105,0.25);">{{ $page }}</span></li>
                                @else
                                    <li class="page-item"><a class="page-link border-0" href="{{ $url }}" style="color: #64748b; width: 22px; height: 22px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 0.68rem; padding: 0; transition: all 0.15s;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">{{ $page }}</a></li>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <li class="page-item">
                            <a class="page-link border-0" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="@lang('pagination.next')" style="color: #64748b; width: 22px; height: 22px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; padding: 0; transition: all 0.15s;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">&rsaquo;</a>
                        </li>
                    @else
                        <li class="page-item disabled" aria-disabled="true" aria-label="@lang('pagination.next')">
                            <span class="page-link border-0" style="background: transparent; color: #cbd5e1; width: 22px; height: 22px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; padding: 0;">&rsaquo;</span>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </nav>
@endif
