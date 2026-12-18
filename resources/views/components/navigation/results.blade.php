@if ($items->hasPages())
    <nav class="result-pages" aria-label="{{ ui_text('Страницы результатов') }}">
        @if ($items->previousPageUrl())
            <a data-catalog-link rel="prev" href="{{ $items->previousPageUrl() }}">← {{ ui_text('Назад') }}</a>
        @endif
        <span>{{ $items->currentPage() }} {{ ui_text('из') }} {{ $items->lastPage() }}</span>
        @if ($items->nextPageUrl())
            <a data-catalog-link rel="next" href="{{ $items->nextPageUrl() }}">{{ ui_text('Далее') }} →</a>
        @endif
    </nav>
@endif
