@props(['page'])
<section class="section section--dark" itemscope itemtype="https://schema.org/AboutPage">
    <div class="container">
        <div class="about-intro">
            <div class="about-intro__text" itemprop="mainEntity" itemscope itemtype="https://schema.org/Organization">
                <div class="section-label" itemprop="slogan">{{ $page->excerpt }}</div>
                <div itemprop="description">{!! $page->content !!}</div>
                <div style="display:flex; gap:16px; margin-top:32px; flex-wrap:wrap;" itemprop="potentialAction"
                    itemscope itemtype="https://schema.org/Action">
                    <meta itemprop="name" content="{{ ui_text('Просмотр каталога') }}">
                    <meta itemprop="description" content="{{ ui_text('Перейти в каталог продукции') }}">
                    <a href="{{ route('catalog.index') }}" class="btn btn--primary" itemprop="url">{{ ui_text('Каталог продукции') }}</a>
                    <a href="{{ route('contacts') }}" class="btn btn--outline">{{ ui_text('Связаться с нами') }}</a>
                </div>
            </div>
            {{ $slot }}
        </div>
    </div>
</section>
