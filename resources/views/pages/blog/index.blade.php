@extends('layouts.app')

@section('meta')
    @include('layouts.partials.metadata', ['entity' => $page])
@endsection
@section('preload')
    @if ($featuredArticle)
        <link
            rel="preload"
            as="image"
            href="{{ $featuredArticle->detail->url }}"
            fetchpriority="high">
    @endif
    @foreach ($articles->take(4) as $article)
        <link
            rel="preload"
            as="image"
            href="{{ $article->preview->url }}"
            fetchpriority="low">
    @endforeach
@endsection
@section('content')
    @push('info-blocks')
        <x-blocks.info-blocks :record="$page" />
    @endpush
    <x-sections.hero
        :current="$page->title"
        itemtype="Blog"
        :alt="$page->preview_alt ?: $page->title"
        :image="$page->preview->url"
        :label="setting('blog.hero.label')"
        :title="$page->h1 ?: setting('blog.hero.title', $page->title)"
        :subtitle="setting('blog.hero.subtitle')" />
    <x-sections.featured-article :article="$featuredArticle" />
    <x-sections.blog-content
        :articles="$articles"
        :tags="$tags"
        :categories="$categories"
        :total-count="$articles->count()" />

@endsection
