@extends('layouts.app')

@section('title', ui_text('Заявка — Нарратив'))

@section('content')
    <!-- Page Hero -->
    <section class="page-hero">
        <div class="container">
            <div class="page-hero__breadcrumb">
                <a href="{{ route('home') }}">{{ ui_text('Главная') }}</a>
                <span>›</span>
                <span>{{ ui_text('Заявка') }}</span>
            </div>
            <div class="section-label">{{ ui_text('Оставьте заявку') }}</div>
            <h1 class="page-hero__title">{{ ui_text('Оставить заявку') }}</h1>
            <p class="page-hero__subtitle">{{ ui_text('Заполните форму, и мы свяжемся с вами в течение 15 минут') }}</p>
        </div>
    </section>

    <!-- Request Form -->
    <section class="section section--dark">
        <div class="container">
            <div style="max-width:600px; margin:0 auto;">
                @include('components.blocks.lead-form')
            </div>
        </div>
    </section>
@endsection
