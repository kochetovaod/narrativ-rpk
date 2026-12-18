@extends('layouts.app')

@section('title', ui_text('Нарратив - Производство наружной рекламы'))
@section('body_class', 'page-home')

@section('meta')
    <title>{{ ui_text('Нарратив — производство наружной рекламы') }}</title>
    <meta name="description"
        content="{{ ui_text('Полный спектр услуг по производству наружной и интерьерной рекламы. От идеи до реализации.') }}">
@endsection

@section('content')
    @include('components.blocks.hero.cover')

    <x-sections.home-list id="products" :title="ui_text('Продукция')" :items="$products"
        index="catalog.index" detail="catalog.category" :more="ui_text('Весь каталог')" />
    <x-sections.home-list id="services" :title="ui_text('Услуги')" :items="$services"
        index="services.index" detail="services.show" :more="ui_text('Все услуги')" />
    <x-sections.home-list id="equipment" :title="ui_text('Оборудование')" :items="$equipment"
        index="equipment" :more="ui_text('Всё оборудование')" />
    <x-sections.home-list id="portfolio" :title="ui_text('Портфолио')" :items="$portfolio"
        index="portfolio.index" detail="portfolio.show" :more="ui_text('Все проекты')" />
    <x-sections.home-list id="blog" :title="ui_text('Блог')" :items="$articles"
        index="blog.index" detail="blog.show" :more="ui_text('Все статьи')" />

    <!-- ===== LEAD FORM ===== -->
    <section class="lead-section" id="lead">
        <div class="container">
            <div class="lead-inner">
                <div class="lead-text">
                    <div class="lead-text__badge">{{ ui_text('Бесплатный расчёт') }}</div>
                    <h2>{{ ui_text('Рассчитайте стоимость') }}<br>{{ ui_text('вашего проекта') }}<br><em>{{ ui_text('прямо сейчас') }}</em></h2>
                    <p>{{ ui_text('Оставьте заявку — наш менеджер свяжется с вами в течение 15 минут и поможет с расчётом, даже если у вас пока только идея.') }}</p>
                    @include('components.blocks.interface-rows', ['section' => 'home'])
                </div>

                <div class="lead-form-wrap">
                    <form class="lead-form" action="{{ route('feedback') }}" method="post" enctype="multipart/form-data" data-feedback>
                        @include('components.blocks.feedback-fields', ['type' => 'calculate'])
                        <div class="form-group">
                            <label for="lead-name">{{ ui_text('Ваше имя') }}</label>
                            <input name="name" maxlength="120" type="text" id="lead-name" placeholder="{{ ui_text('Иван Иванов') }}" required>
                        </div>
                        <div class="form-group">
                            <label for="lead-phone">{{ ui_text('Телефон') }}</label>
                            <input name="phone" maxlength="20" type="tel" id="lead-phone" placeholder="+7 (___) ___-__-__" required>
                        </div>
                        <div class="form-group">
                            <label for="lead-comment">{{ ui_text('Комментарий к проекту') }}</label>
                            <textarea name="message" maxlength="5000" id="lead-comment" placeholder="{{ ui_text('Опишите вашу задачу или объект...') }}"></textarea>
                        </div>
                        <div class="form-group">
                            <label>{{ ui_text('Прикрепить эскиз или файл (необязательно)') }}</label>
                            <label class="file-upload" for="lead-file">
                                <svg width="20" height="20" viewBox="0 0 20 20" fill="none">@if ($iconUrl = ui_icon('pages-home1-1'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                                    <path d="M10 13V7M10 7L7 10M10 7L13 10" stroke="currentColor" stroke-width="1.5"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                    <rect x="3" y="3" width="14" height="14" rx="2" stroke="currentColor"
                                        stroke-width="1.5" />
                                @endif</svg>
                                <span>{{ ui_text('Выберите JPG, PNG или PDF до 5 МБ') }}</span>
                                <input name="sketch" type="file" id="lead-file" style="display:none;"
                                    accept=".jpg,.jpeg,.png,.pdf">
                            </label>
                        </div>
                        <div class="checkbox-row">
                            <input name="consent" type="checkbox" id="lead-agree" required>
                            <label for="lead-agree">{{ ui_text('Согласен(на) на обработку') }} <a href="{{ route('privacy') }}">{{ ui_text('персональных данных') }}</a></label>
                        </div>
                        <button type="submit" class="btn-submit">{{ ui_text('Получить расчёт') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
