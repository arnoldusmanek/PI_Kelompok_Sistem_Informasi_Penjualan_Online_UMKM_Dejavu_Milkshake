@if ($paginator->hasPages())
<div class="gap mt" style="justify-content:center">
    @if ($paginator->onFirstPage())<span class="btn sm ghost" disabled>Sebelumnya</span>
    @else<a class="btn sm ghost" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>@endif
    <span class="muted">Halaman {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())<a class="btn sm ghost" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
    @else<span class="btn sm ghost" disabled>Berikutnya</span>@endif
</div>
@endif
