@props(['article'])

<div class="article-hero">
    @if ($imgSrc = $article->detail->url)
    <img
        class="article-hero__img"
        src="{{ $imgSrc }}"
        alt="{{ $article->detail_alt ?: $article->title }}">
    @endif
    <div class="article-hero__overlay"></div>
    <div class="article-hero__content">
        <div class="container">
            <x-navigation.breadcrumb
                :items="[
                    [
                        'url' => route('blog.index'),
                        'title' => ui_text('Блог'),
                    ],
                ]"
                :current="$article->title" />

            <span class="article-hero__tag">
                {{ $article->category->title ?? ui_text('Блог') }}
            </span>

            <h1 class="article-hero__title">{{ $article->h1 ?: $article->title }}</h1>

            <div class="article-hero__meta">
                <x-cards.author-mini :employee="$article->employee" />
                <x-blocks.article-meta :article="$article" />
            </div>
        </div>
    </div>
</div>
