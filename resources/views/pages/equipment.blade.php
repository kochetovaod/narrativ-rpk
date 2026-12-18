@extends('layouts.app')

@section('meta')
    @include('layouts.partials.metadata', ['entity' => $page])
@endsection

@section('title', ui_text('Оборудование — Нарратив'))

@section('content')
    @push('info-blocks')
        <x-blocks.info-blocks :record="$page" />
    @endpush

    <x-sections.hero
        :current="$page->title"
        itemtype="AboutPage"
        :alt="$page->preview_alt ?: $page->title"
        :image="$page->preview->url"
        :label="setting('equipment.hero.label')"
        :title="$page->h1 ?: setting('equipment.hero.title', $page->title)"
        :subtitle="setting('equipment.hero.subtitle')" />

    <x-sections.intro :page="$page">
        <x-cards.key-value :items="$page->getProperties()" />
    </x-sections.intro>

    <x-blocks.icon-cards-grid
        :metaname="ui_text('Технологии')"
        :metadescription="ui_text('Технологии, используемые в производстве')"
        iconsize=40
        columns=3
        :label="setting('equipment.technology.label')"
        :title="setting('equipment.technology.title')"
        :items="$technologies" />

    <x-sections.main-equipment :items="$equipment" />

    <x-blocks.icon-cards-grid
        :metaname="ui_text('Материалы')"
        :metadescription="ui_text('Материалы, используемые в производстве')"
        iconsize=40
        columns=4
        :label="setting('equipment.material.label')"
        :title="setting('equipment.material.title')"
        :items="$materials" />

    <x-sections.cta />
@endsection
