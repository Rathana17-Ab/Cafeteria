@php
    $isLengthAware = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $hasItems = $isLengthAware
        ? $paginator->total() > 0
        : ($paginator->hasPages() || $paginator->count() > 0);
@endphp

@if ($hasItems)
    @php
        $current = $paginator->currentPage();
        $last = $isLengthAware ? max(1, $paginator->lastPage()) : $current;

        $windowPages = [];
        if ($isLengthAware) {
            if ($last <= 7) {
                $windowPages = range(1, $last);
            } elseif ($current <= 3) {
                $windowPages = [1, 2, 3, 4, 5, '...', $last];
            } elseif ($current >= $last - 2) {
                $windowPages = [1, '...', $last - 4, $last - 3, $last - 2, $last - 1, $last];
            } else {
                $windowPages = [1, '...', $current - 1, $current, $current + 1, '...', $last];
            }
        }
    @endphp

    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="cafe-pagination-nav">
        @if ($isLengthAware && $paginator->total() > 0)
            <p class="text-xs font-medium m-0 tabular-nums" style="color: var(--color-muted)">
                Showing <span class="font-bold" style="color: var(--color-text)">{{ number_format((int) $paginator->firstItem()) }}</span>&ndash;<span class="font-bold" style="color: var(--color-text)">{{ number_format((int) $paginator->lastItem()) }}</span>
                of <span class="font-bold" style="color: var(--color-text)">{{ number_format($paginator->total()) }}</span>
            </p>
        @else
            <span></span>
        @endif

        <div class="cafe-pagination-bar backdrop-blur-md">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span class="cafe-page-btn is-disabled" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="cafe-page-btn" aria-label="{{ __('pagination.previous') }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>Prev</span>
                </a>
            @endif

            {{-- Page Numbers --}}
            @if ($isLengthAware)
                <div class="flex items-center gap-0.5 sm:gap-1 px-1">
                    @foreach ($windowPages as $entry)
                        @if ($entry === '...')
                            <span class="cafe-page-dots" aria-hidden="true">...</span>
                        @elseif ((int) $entry === $current)
                            <span class="cafe-page-num is-active" aria-current="page">{{ $entry }}</span>
                        @else
                            <a href="{{ $paginator->url((int) $entry) }}"
                               class="cafe-page-num"
                               aria-label="{{ __('Go to page :page', ['page' => $entry]) }}">
                                {{ $entry }}
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="cafe-page-btn" aria-label="{{ __('pagination.next') }}">
                    <span>Next</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            @else
                <span class="cafe-page-btn is-disabled" aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                    <span>Next</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
