@if ($paginator->hasPages())
    <nav class="cc-pagination" role="navigation" aria-label="Навигация по страницам">
        <p class="cc-pagination-summary">
            Показаны
            <strong>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong>
            из <strong>{{ $paginator->total() }}</strong>
        </p>

        <div class="cc-pagination-controls">
            @if ($paginator->onFirstPage())
                <span class="cc-page-link is-disabled" aria-disabled="true">‹ <span>Назад</span></span>
            @else
                <a class="cc-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Предыдущая страница">‹ <span>Назад</span></a>
            @endif

            <div class="cc-page-numbers">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="cc-page-ellipsis" aria-hidden="true">…</span>
                    @elseif (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="cc-page-number is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="cc-page-number" href="{{ $url }}" aria-label="Страница {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a class="cc-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Следующая страница"><span>Далее</span> ›</a>
            @else
                <span class="cc-page-link is-disabled" aria-disabled="true"><span>Далее</span> ›</span>
            @endif
        </div>
    </nav>
@endif
