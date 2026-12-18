@extends('layouts.app')

@section('meta')
    <title>{{ ui_text('Поиск по сайту') }} — {{ setting('site_name') }}</title>
    <meta name="robots" content="noindex, follow">
@endsection

@section('content')
    @php
        $labels = [
            'product' => ui_text('Продукция'),
            'service' => ui_text('Услуги'),
            'article' => ui_text('Блог'),
            'project' => ui_text('Портфолио'),
            'faq' => ui_text('FAQ'),
        ];
    @endphp
    <section class="search-hero">
        <div class="container">
            <nav class="page-hero__breadcrumb">
                <a href="{{ route('home') }}">{{ ui_text('Главная') }}</a><span>›</span><span>{{ ui_text('Поиск') }}</span>
            </nav>
            <h1 class="search-hero__title">{{ ui_text('Поиск по сайту') }}</h1>
            <form class="search-bar" action="{{ route('search') }}" method="get" role="search">
                <input type="search" name="q" maxlength="120" class="search-bar__input" value="{{ $term }}"
                    aria-label="{{ ui_text('Поиск по сайту') }}" placeholder="{{ ui_text('Найти услугу, товар или статью...') }}">
                <button class="search-bar__btn" type="submit">
                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none">@if ($iconUrl = ui_icon('pages-search-1'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                        <circle cx="8" cy="8" r="5.5" stroke="currentColor" stroke-width="1.8" />
                        <path d="M13 13l3 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                    @endif</svg>
                    {{ ui_text('Найти') }}
                </button>
            </form>
            @if ($term === '')
                <p class="search-hero__meta">{{ ui_text('Введите название или часть описания. Поиск охватывает продукцию, услуги, статьи, проекты и ответы на вопросы.') }}</p>
                <div class="search-suggests">
                    @foreach (['catalog.index' => 'product', 'services.index' => 'service', 'blog.index' => 'article', 'portfolio.index' => 'project', 'faq' => 'faq'] as $route => $kind)
                        <a class="search-suggest" href="{{ route($route) }}">{{ $labels[$kind] }}</a>
                    @endforeach
                </div>
            @else
                <p class="search-hero__meta">{{ ui_text('Найдено:') }} <strong>{{ $results->total() }}</strong> · «{{ $term }}»</p>
            @endif
        </div>
    </section>
    @if ($results)
        <section class="section section--dark">
            <div class="container search-layout">
                <div>
                    @forelse ($results as $result)
                        <a href="{{ $result->url }}" class="result-card">
                            @if ($result->photo)
                                <div class="result-card__thumb"><img src="{{ $result->photo }}" loading="lazy" alt=""></div>
                            @endif
                            <div class="result-card__body">
                                <span class="result-card__type result-card__type--{{ $result->kind }}">{{ $labels[$result->kind] }}</span>
                                <h2 class="result-card__title">{{ $result->title }}</h2>
                                @if ($result->excerpt)
                                    <p class="result-card__excerpt">{{ mb_substr(strip_tags($result->excerpt), 0, 220) }}</p>
                                @endif
                            </div>
                            <span class="result-card__arrow" aria-hidden="true">→</span>
                        </a>
                    @empty
                        <div class="empty-state">
                            <h2>{{ ui_text('Ничего не найдено') }}</h2>
                            <p>{{ ui_text('Попробуйте более короткий запрос или другой раздел.') }}</p>
                        </div>
                    @endforelse
                    @include('components.navigation.results', ['items' => $results])
                </div>
                <aside class="search-filters">
                    <nav class="search-filter-block" aria-label="{{ ui_text('Разделы сайта') }}">
                        <h2 class="search-filter-block__title">{{ ui_text('Разделы сайта') }}</h2>
                        @foreach (['' => ui_text('Все разделы')] + $labels as $kind => $label)
                            <a class="filter-radio" href="{{ route('search', array_filter(['q' => $term, 'type' => $kind], 'strlen')) }}"
                                @if ($type === $kind) aria-current="page" @endif>
                                <span class="filter-radio__label">{{ $label }}</span>
                                <span class="filter-radio__count">{{ $kind === '' ? array_sum($counts) : ($counts[$kind] ?? 0) }}</span>
                            </a>
                        @endforeach
                    </nav>
                </aside>
            </div>
        </section>
    @endif
@endsection
