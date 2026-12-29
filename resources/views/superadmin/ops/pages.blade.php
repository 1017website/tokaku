@if($paginator->hasPages())
<nav aria-label="Halaman hasil" class="row spread">
    <small>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} · {{ $paginator->total() }} data</small>
    <div class="row">
        @if($paginator->previousPageUrl())<a rel="prev" class="btn-secondary" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>@endif
        @if($paginator->nextPageUrl())<a rel="next" class="btn-secondary" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>@endif
    </div>
</nav>
@endif
