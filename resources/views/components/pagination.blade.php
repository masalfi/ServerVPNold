@if ($paginator->hasPages())
    <nav aria-label="Halaman" class="mt-6 flex items-center justify-between gap-4 text-sm">
        @if ($paginator->onFirstPage())
            <span></span>
        @else
            <x-button variant="quiet" :href="$paginator->previousPageUrl()" rel="prev">{{ __('pagination.previous') }}</x-button>
        @endif
        <span class="text-muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <x-button variant="quiet" :href="$paginator->nextPageUrl()" rel="next">{{ __('pagination.next') }}</x-button>
        @else
            <span></span>
        @endif
    </nav>
@endif
