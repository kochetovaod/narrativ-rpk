@props(['article'])

<a
    href="{{ route('blog.show', $article->slug) }}"
    class="blog-page-card"
    data-category="{{ $article->category?->slug }}"
    data-tags="{{ $article->tags->pluck('slug')->implode(' ') }}">

    <div class="blog-page-card__image photo-frame">
        @if ($imgSrc = $article->preview->url)
        <img
            src="{{ $imgSrc }}"
            alt="{{ $article->preview_alt ?: ($article->preview->alt ?? $article->title) }}"
            loading="lazy"
            onerror="this.style.background='#111'">
        @endif
        <div class="blog-page-card__tags">
            <span class="blog-page-card__tag">{{ $article->category?->title ?? ui_text('Блог') }}</span>
        </div>
    </div>

    <div class="blog-page-card__body">
        <div class="blog-page-card__meta">
            <span>{{ $article->published_at?->isoFormat('D MMM YYYY') }}</span>
            <span class="blog-page-card__meta-sep"></span>
            <span>{{ $article->time_read }} {{ ui_text('мин') }}</span>
        </div>

        <h3 class="blog-page-card__title">{{ $article->title }}</h3>

        @if ($article->excerpt)
            <p class="blog-page-card__excerpt">{{ $article->excerpt }}</p>
        @endif

        <span class="blog-page-card__read">
            {{ ui_text('Читать статью') }}
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none">@if ($iconUrl = ui_icon('cards-blog-article-1'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                    stroke-linejoin="round" />
            @endif</svg>
        </span>
    </div>
</a>
