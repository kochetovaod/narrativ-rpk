@extends('layouts.app')

@section('title', ui_text('Лазерная резка — Нарратив'))

@section('content')
    <!-- Page Hero -->
    <section class="page-hero">
        <div class="container">
            <div class="page-hero__breadcrumb">
                <a href="{{ route('home') }}">{{ ui_text('Главная') }}</a>
                <span>›</span>
                <a href="{{ route('services.index') }}">{{ ui_text('Услуги') }}</a>
                <span>›</span>
                <span>{{ ui_text('Лазерная резка') }}</span>
            </div>
            <div class="section-label">{{ ui_text('Услуга') }}</div>
            <h1 class="page-hero__title">{{ ui_text('Лазерная резка') }}</h1>
            <p class="page-hero__subtitle">{{ ui_text('Точная резка любых материалов с помощью современного лазерного оборудования') }}</p>
        </div>
    </section>

    <!-- Service Details -->
    <section class="section section--dark">
        <div class="container">
            <p style="color:var(--color-text-dim);">{{ ui_text('Лазерная резка — современный метод обработки материалов...') }}</p>
        </div>
    </section>

    <!-- CTA -->
    <x-sections.cta />
@endsection
