@extends('layouts.app')

@section('meta')
    @include('layouts.partials.metadata', ['entity' => $category])
@endsection

@section('title', $category->title . ' — Каталог — SLP')

@section('content')
    @push('info-blocks')
        <x-blocks.info-blocks :record="$category" />
    @endpush

    {{-- ======================== HERO КАТЕГОРИИ ======================== --}}
    <section class="section cat-hero-section">
        <div class="container">
            {{-- Хлебные крошки --}}
            <nav class="breadcrumbs">
                <a href="{{ route('catalog.index') }}">{{ ui_text('Каталог') }}</a>
                <span class="breadcrumbs__sep">—</span>
                <span>{{ $category->title }}</span>
            </nav>

            <div class="cat-intro">
                <div class="cat-intro__content">
                    <div class="section-label">{{ $category->title }}</div>
                    <h1 class="section-title">{{ $category->h1 ?: $category->title.ui_text(' на заказ') }}</h1>
                    <div class="cat-intro__text">
                        {!! $category->excerpt !!}
                    </div>
                    <div class="cat-intro__actions">
                        <a href="#consult" class="btn btn--primary">{{ ui_text('Получить консультацию') }}</a>
                        <a href="#products" class="btn btn--outline">{{ ui_text('Смотреть варианты') }}</a>
                    </div>
                </div>

                {{-- Карточки преимуществ категории --}}
                <div class="cat-intro__features">
                    <div class="cat-feature">
                        <div class="cat-feature__icon">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">@if ($iconUrl = ui_icon('catalog-category-1'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                                <path d="M3 21V8l9-6 9 6v13M9 21V12h6v9" />
                            @endif</svg>
                        </div>
                        <div>
                            <div class="cat-feature__title">{{ ui_text('Своё производство') }}</div>
                            <div class="cat-feature__text">{{ ui_text('Изготавливаем на собственном оборудовании') }}</div>
                        </div>
                    </div>
                    <div class="cat-feature">
                        <div class="cat-feature__icon">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">@if ($iconUrl = ui_icon('catalog-category-2'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                                <circle cx="12" cy="12" r="10" />
                                <path d="M12 6v6l4 2" />
                            @endif</svg>
                        </div>
                        <div>
                            <div class="cat-feature__title">{{ ui_text('Сроки от 5 дней') }}</div>
                            <div class="cat-feature__text">{{ ui_text('Срочное производство доступно') }}</div>
                        </div>
                    </div>
                    <div class="cat-feature">
                        <div class="cat-feature__icon">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">@if ($iconUrl = ui_icon('catalog-category-3'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            @endif</svg>
                        </div>
                        <div>
                            <div class="cat-feature__title">{{ ui_text('Гарантия') }}</div>
                            <div class="cat-feature__text">{{ ui_text('На все виды работ и материалы') }}</div>
                        </div>
                    </div>
                    <div class="cat-feature">
                        <div class="cat-feature__icon">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">@if ($iconUrl = ui_icon('catalog-category-4'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                                <path d="M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11" />
                            @endif</svg>
                        </div>
                        <div>
                            <div class="cat-feature__title">{{ ui_text('Монтаж под ключ') }}</div>
                            <div class="cat-feature__text">{{ ui_text('С согласованием при необходимости') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ======================== ПРОДУКТЫ + ФИЛЬТРЫ ======================== --}}
    <section class="section" id="products" data-catalog>
        <div class="container">
            <div class="cat-layout">

                {{-- ---- ФИЛЬТРЫ ---- --}}
                <aside class="filters-panel" id="filters-sidebar">
                    <form id="filter-form" method="GET" action="{{ route('catalog.category', $category->slug) }}#products">
                        <fieldset class="filter-block catalog-price">
                            <legend class="filter-block__title">{{ ui_text('Цена, ₽') }}</legend>
                            <label>{{ ui_text('От') }}
                                <input type="number" min="0" step="0.01" max="99999999.99" name="min_price" value="{{ $params['min_price'] ?? '' }}">
                            </label>
                            <label>{{ ui_text('До') }}
                                <input type="number" min="0" step="0.01" max="99999999.99" name="max_price" value="{{ $params['max_price'] ?? '' }}">
                            </label>
                        </fieldset>

                        @foreach ($category->filters as $filter)
                            @php($chosen = $selected[$filter->code] ?? [])
                            @php($titleId = 'filter-'.$filter->id.'-title')
                            <div class="filter-block" @if ($filter->type === 'radio') role="radiogroup" aria-labelledby="{{ $titleId }}" @endif>
                                <div class="filter-block__title" id="{{ $titleId }}">
                                    {{ $filter->title }}
                                    <span>›</span>
                                </div>
                                @if ($filter->type === 'select')
                                    <select class="filter-select" name="filters[{{ $filter->code }}][]" aria-labelledby="{{ $titleId }}">
                                        <option value="">{{ ui_text('Любой вариант') }}</option>
                                        @foreach ($filter->values as $value)
                                            <option value="{{ $value->id }}" @selected(in_array($value->id, $chosen, true))>
                                                {{ $value->value }} ({{ $counts[$value->id] ?? 0 }})
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    @if ($filter->type === 'radio')
                                        <label class="filter-option">
                                            <input type="radio" name="filters[{{ $filter->code }}][]" value="" @checked(!$chosen)>
                                            <span class="filter-option__label">{{ ui_text('Любой вариант') }}</span>
                                        </label>
                                    @endif
                                    @foreach ($filter->values as $value)
                                        <label class="filter-option">
                                            <input
                                                type="{{ $filter->type === 'radio' ? 'radio' : 'checkbox' }}"
                                                name="filters[{{ $filter->code }}][]"
                                                value="{{ $value->id }}"
                                                @checked(in_array($value->id, $chosen, true))>
                                            <span class="filter-option__label">{{ $value->value }}</span>
                                            <span class="filter-option__count">{{ $counts[$value->id] ?? 0 }}</span>
                                        </label>
                                    @endforeach
                                @endif
                            </div>
                        @endforeach

                        <button class="filter-apply-btn" type="submit">{{ ui_text('Применить') }}</button>
                        @if ($selected || isset($params['min_price']) || isset($params['max_price']) || $sort !== 'sort' || $invalid)
                            <a data-catalog-link href="{{ route('catalog.category', $category->slug) }}#products" class="filter-apply-btn"
                                style="display:block; text-align:center; text-decoration:none;">
                                {{ ui_text('Сбросить фильтры') }}
                            </a>
                        @endif

                    </form>
                </aside>

                {{-- ---- СПИСОК ТОВАРОВ ---- --}}
                <div class="cat-content">

                    {{-- Toolbar --}}
                    <div class="cat-toolbar">
                        <div class="cat-toolbar__count" aria-live="polite">
                            {{ ui_text('Найдено:') }} <strong>{{ $products->total() }}</strong>
                        </div>
                        <div class="cat-toolbar__right">
                            <select class="sort-select" form="filter-form" name="sort" aria-label="{{ ui_text('Сортировка') }}">
                                <option value="sort" @selected($sort === 'sort')>{{ ui_text('По умолчанию') }}</option>
                                <option value="title" @selected($sort === 'title')>{{ ui_text('По названию') }}</option>
                                <option value="price" @selected($sort === 'price')>{{ ui_text('Сначала дешевле') }}</option>
                                <option value="price_desc" @selected($sort === 'price_desc')>{{ ui_text('Сначала дороже') }}</option>
                            </select>
                        </div>
                    </div>

                    {{-- Сетка товаров --}}
                    @if ($products->count())
                        <div class="product-grid photo-grid">
                            @foreach ($products as $product)
                                <article class="product-card">
                                    <a href="{{ route('catalog.show', [$category->slug, $product->slug]) }}"
                                        aria-label="{{ $product->title }}" class="product-card__image photo-frame">
                                        @if ($product->preview->url)
                                            <img src="{{ $product->preview->url }}" alt="{{ $product->preview_alt ?: $product->title }}"
                                                loading="lazy">
                                        @endif
                                        {{-- Бейджи фильтров --}}
                                        <div class="product-card__labels">
                                            @foreach ($product->filterValues->take(2) as $fv)
                                                <span
                                                    class="product-label product-label--popular">{{ $fv->value }}</span>
                                            @endforeach
                                        </div>
                                    </a>
                                    <div class="product-card__body">
                                        <div class="product-card__type">{{ $category->title }}</div>
                                        <h2 class="product-card__title">{{ $product->title }}</h2>
                                        <p class="product-card__desc">{{ $product->excerpt }}</p>
                                        @if ($product->properties)
                                            <div class="product-card__params">

                                                @foreach ($product->getProperties() as $key => $val)
                                                    @if ($val && !is_bool($val))
                                                        <span class="param-tag">{{ $val }}</span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                        <div class="product-card__footer">
                                            @if ($product->price_from)
                                                <div class="product-card__price">
                                                    <span>{{ ui_text('от') }}</span>
                                                    <strong>{{ number_format($product->price_from, 0, '.', ' ') }}
                                                        {{ ui_text('₽') }}</strong>
                                                </div>
                                            @else
                                                <div class="product-card__price">
                                                    <strong>{{ ui_text('Цена по запросу') }}</strong>
                                                </div>
                                            @endif
                                            <a href="{{ route('catalog.show', ['category' => $category->slug, 'product' => $product->slug]) }}"
                                                class="product-card__order">
                                                {{ ui_text('Подробнее') }}
                                                <svg width="14" height="14" fill="none" stroke="currentColor"
                                                    stroke-width="2" viewBox="0 0 24 24">@if ($iconUrl = ui_icon('catalog-category-5'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                                                    <path d="M5 12h14M12 5l7 7-7 7" />
                                                @endif</svg>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        @include('components.navigation.results', ['items' => $products->fragment('products')])
                    @else
                        <div class="empty-state">
                            <div class="empty-state__icon">
                                <svg width="48" height="48" fill="none" stroke="currentColor"
                                    stroke-width="1" viewBox="0 0 24 24">@if ($iconUrl = ui_icon('catalog-category-6'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                                    <circle cx="11" cy="11" r="8" />
                                    <path d="m21 21-4.35-4.35" />
                                @endif</svg>
                            </div>
                            <h3>{{ ui_text('Ничего не найдено') }}</h3>
                            <p>{{ $invalid ? ui_text('Проверьте диапазон цен и выбранные характеристики.') : ui_text('Попробуйте изменить или сбросить фильтры') }}</p>
                            <a data-catalog-link href="{{ route('catalog.category', $category->slug) }}#products" class="btn btn--outline">{{ ui_text('Сбросить фильтры') }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ======================== SEO ТЕКСТ ======================== --}}
    @if ($category->content)
        <section class="section section--dark">
            <div class="container">
                <div class="seo-block">
                    <div class="seo-block__content">
                        {!! $category->content !!}
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ======================== КЕЙСЫ КАТЕГОРИИ ======================== --}}
    @if (isset($portfolios) && $portfolios->count())
        <section class="section">
            <div class="container">
                <div class="section-header">
                    <div class="section-label">{{ ui_text('Наши работы') }}</div>
                    <h2 class="section-title">{{ ui_text('Примеры') }} {{ mb_strtolower($category->title) }}</h2>
                </div>
                <div class="cases-grid photo-grid">
                    @foreach ($portfolios->take(6) as $portfolio)
                        <a href="{{ route('portfolio.show', $portfolio->slug) }}" class="case-card">
                            <div class="case-card__image photo-frame">
                                @if ($portfolio->preview->url)
                                    <img src="{{ $portfolio->preview->url }}" alt="{{ $portfolio->preview_alt ?: $portfolio->title }}"
                                        loading="lazy">
                                @endif
                            </div>
                            <div class="case-card__body">
                                <span class="case-card__type">{{ $portfolio->title }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

@endsection

@push('styles')
    <style>
        .cat-hero-section {
            padding-top: 100px;
        }

        .breadcrumbs {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.35);
            margin-bottom: 40px;
        }

        .breadcrumbs a {
            color: rgba(255, 255, 255, 0.35);
            text-decoration: none;
            transition: color 0.2s;
        }

        .breadcrumbs a:hover {
            color: var(--color-primary);
        }

        .breadcrumbs__sep {
            opacity: 0.3;
        }

        .cat-intro__content {
            max-width: 520px;
        }

        .cat-intro__text {
            font-size: 15px;
            color: var(--color-text-dim);
            line-height: 1.75;
            margin-bottom: 28px;
        }

        .cat-intro__actions {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: rgba(255, 255, 255, 0.4);
        }

        .empty-state__icon {
            margin: 0 auto 20px;
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .empty-state h3 {
            font-size: 20px;
            color: rgba(255, 255, 255, 0.6);
            margin-bottom: 8px;
        }

        .empty-state p {
            font-size: 14px;
            margin-bottom: 24px;
        }

        .seo-block {
            max-width: 800px;
            margin: 0 auto;
        }

        .seo-block__content {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.45);
            line-height: 1.8;
        }

        .seo-block__content p {
            margin-bottom: 16px;
        }

        .seo-block__content ul {
            padding-left: 20px;
            margin-bottom: 16px;
        }

        .seo-block__content li {
            margin-bottom: 6px;
        }

        .seo-block__content h2,
        .seo-block__content h3 {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 12px;
            margin-top: 24px;
        }

        .cases-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .case-card {
            display: block;
            text-decoration: none;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid rgba(184, 134, 11, 0.1);
            transition: all 0.3s;
        }

        .case-card:hover {
            border-color: rgba(184, 134, 11, 0.4);
            transform: translateY(-4px);
        }

        .case-card__image {
            aspect-ratio: 4/3;
            background: #111;
            overflow: hidden;
        }

        .case-card__image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .case-card:hover .case-card__image img {
            transform: scale(1.05);
        }

        .case-card__body {
            padding: 16px 20px;
            background: rgba(255, 255, 255, 0.02);
        }

        .case-card__type {
            font-size: 13px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.6);
        }

        @media (max-width: 1200px) {
            .cases-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .cases-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush
