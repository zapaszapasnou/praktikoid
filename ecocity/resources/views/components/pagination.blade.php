@if ($paginator->hasPages())
    <nav aria-label="Страницы">
        <ul>
            @if (! $paginator->onFirstPage())<li><a href="{{ $paginator->previousPageUrl() }}" rel="prev">Назад</a></li>@endif
            <li>Страница {{ $paginator->currentPage() }} из {{ $paginator->lastPage() }}</li>
            @if ($paginator->hasMorePages())<li><a href="{{ $paginator->nextPageUrl() }}" rel="next">Вперёд</a></li>@endif
        </ul>
    </nav>
@endif
