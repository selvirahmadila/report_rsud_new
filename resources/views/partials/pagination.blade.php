@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Navigasi halaman">
        <span class="pagination-summary">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        <div class="pagination-actions">
            @if ($paginator->onFirstPage())
                <span class="pagination-link is-disabled" aria-disabled="true">← Sebelumnya</span>
            @else
                <a class="pagination-link" href="{{ $paginator->previousPageUrl() }}">← Sebelumnya</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="pagination-link is-current" href="{{ $paginator->nextPageUrl() }}">Berikutnya →</a>
            @else
                <span class="pagination-link is-disabled" aria-disabled="true">Berikutnya →</span>
            @endif
        </div>
    </nav>
@endif
