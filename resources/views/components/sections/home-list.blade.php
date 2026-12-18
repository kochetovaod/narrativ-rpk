@props(['id', 'title', 'items', 'index', 'more', 'detail' => null])

<section class="home-list" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
    <div class="container">
        <div class="home-list__heading">
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            <a href="{{ route($index) }}">{{ $more }} <span aria-hidden="true">↗</span></a>
        </div>
        <div class="photo-grid">
            @foreach ($items as $item)
                <a class="home-tile" href="{{ $detail ? route($detail, $item->slug) : route($index) }}">
                    <div class="photo-frame">
                        @if ($item->preview->url)
                            <img src="{{ $item->preview->url }}" alt="{{ $item->preview_alt ?: $item->title }}" loading="lazy">
                        @endif
                    </div>
                    <div class="home-tile__body">
                        @if ($id === 'blog' && $item->published_at)
                            <time datetime="{{ $item->published_at->toDateString() }}">{{ $item->published_at->translatedFormat('d F Y') }}</time>
                        @endif
                        <h3>{{ $item->title }}</h3>
                        @if ($id !== 'portfolio' && $item->excerpt)
                            <p>{{ strip_tags($item->excerpt) }}</p>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
