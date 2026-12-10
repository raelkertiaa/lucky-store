@if ($paginator->hasPages())
    <nav class="mt-16 flex items-center justify-between border-t border-charcoal-line pt-6 text-[15px]" aria-label="Halaman">
        @if ($paginator->onFirstPage())
            <span class="text-muted">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="text-ivory hover:text-gold">Sebelumnya</a>
        @endif

        <span class="text-muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="text-ivory hover:text-gold">Berikutnya</a>
        @else
            <span class="text-muted">Berikutnya</span>
        @endif
    </nav>
@endif