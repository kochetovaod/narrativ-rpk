@props(['article'])

<a href="{{ route('blog.show', $article->slug) }}" class="blog-hero-card">
    @if ($imgSrc = $article->detail->url)
    <img
        src="{{ $imgSrc }}"
        alt="{{ $article->detail->alt ?? $article->title }}"
        loading="lazy"
        onerror="this.style.background='#111'">
    @endif
    <div class="blog-hero-card__overlay"></div>
    <div class="blog-hero-card__body">
        <span class="blog-hero-card__tag">{{ $article->category?->title ?? ui_text('Блог') }}</span>
        <h2 class="blog-hero-card__title">{{ $article->title }}</h2>
        <div class="blog-hero-card__meta">
            {{ $article->published_at?->isoFormat('D MMMM YYYY') }}{{ ui_text(' •  Читать') }} {{ $article->time_read }} {{ ui_text('мин') }}
        </div>
        <span class="blog-hero-card__read">
            {{ ui_text('Читать статью') }}
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none">@if ($iconUrl = ui_icon('cards-featured-article-1'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                    stroke-linejoin="round" />
            @endif</svg>
        </span>
    </div>
</a>
