@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="flex justify-between items-center flex-wrap gap-4 mt-6">
        <div class="muted small">
            Showing <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong> of
            <strong>{{ $paginator->total() }}</strong>
        </div>
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn btn--ghost btn--sm" aria-disabled="true" style="opacity:.5">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn--ghost btn--sm">Previous</a>
            @endif

            <span class="small strong nowrap" style="padding:0 var(--s-2)">
                Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn--ghost btn--sm">Next</a>
            @else
                <span class="btn btn--ghost btn--sm" aria-disabled="true" style="opacity:.5">Next</span>
            @endif
        </div>
    </nav>
@endif
