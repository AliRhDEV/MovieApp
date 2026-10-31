@if($paginator->hasPages())
    <nav aria-label="Pagination" style="display:flex; align-items:center; gap:16px; margin-top:28px;">
        @if($paginator->onFirstPage())
            <span style="color:#6b7280;">&larr; Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" style="color:#fca5a5;">&larr; Previous</a>
        @endif

        <span style="color:#9ca3af;">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>

        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" style="color:#fca5a5;">Next &rarr;</a>
        @else
            <span style="color:#6b7280;">Next &rarr;</span>
        @endif
    </nav>
@endif