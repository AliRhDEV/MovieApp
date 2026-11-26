@if($paginator->hasPages())
    <nav class="pager" aria-label="{{ __('Pagination') }}">
        @if($paginator->onFirstPage())
            <span class="disabled"><span class="dir-arrow" aria-hidden="true">&larr;</span> {{ __('Previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"><span class="dir-arrow" aria-hidden="true">&larr;</span> {{ __('Previous') }}</a>
        @endif

        <span class="page-status">{{ __('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Next') }} <span class="dir-arrow" aria-hidden="true">&rarr;</span></a>
        @else
            <span class="disabled">{{ __('Next') }} <span class="dir-arrow" aria-hidden="true">&rarr;</span></span>
        @endif
    </nav>
@endif
