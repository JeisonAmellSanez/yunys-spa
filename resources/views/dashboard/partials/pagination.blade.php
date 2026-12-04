@if($paginator->hasPages())
    <nav class="pagination" aria-label="Paginación">
        @if($paginator->onFirstPage())
            <span class="pagination-disabled" aria-disabled="true">Anterior</span>
        @else
            <a rel="prev" href="{{ $paginator->previousPageUrl() }}">Anterior</a>
        @endif
        <span class="pagination-status">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())
            <a rel="next" href="{{ $paginator->nextPageUrl() }}">Siguiente</a>
        @else
            <span class="pagination-disabled" aria-disabled="true">Siguiente</span>
        @endif
    </nav>
@endif
