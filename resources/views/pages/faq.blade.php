@extends('layouts.app')

@section('meta')
    @include('layouts.partials.metadata', ['entity' => $page])
@endsection

@section('title', ui_text('FAQ — Нарратив'))

@section('content')
    @push('info-blocks')
        <x-blocks.info-blocks :record="$page" />
    @endpush
    <x-sections.hero
        :current="$page->title"
        itemtype="FAQPage"
        :alt="$page->preview_alt ?: $page->title"
        :image="$page->preview->url"
        :label="setting('faq.hero.label')"
        :title="$page->h1 ?: setting('faq.hero.title', $page->title)"
        :subtitle="setting('faq.hero.subtitle')" />

    <section class="section section--dark">
        <div class="container">
            <div class="faq-layout">

                <!-- Nav -->
                <nav class="faq-nav" id="faqNav">
                    <div class="faq-nav__search">
                        <span class="faq-nav__search-icon">
                            <x-icon name="search" width="16" height="16" />
                        </span>
                        <input type="text" placeholder="{{ ui_text('Поиск по вопросам...') }}" id="faqSearch"
                            oninput="searchFaq(this.value)">
                    </div>

                    <div class="faq-nav__list" id="faqNavList">
                        @foreach ($categories as $category)
                            <a class="faq-nav__item" href="#{{ $category->slug }}" data-faq-nav>
                                <span class="faq-nav__item-icon">
                                    <x-icon :name="$category->excerpt" width="16" height="16" />
                                </span>
                                {{ $category->title }}
                                <span class="faq-nav__count">{{ $category->questions->count() }}</span>
                            </a>
                        @endforeach
                    </div>
                </nav>

                <!-- Questions -->
                <div id="faqContent">
                    <div class="faq-no-results" id="faqNoResults">
                        <div class="faq-no-results__icon">
                            <x-icon name="search" width="32" height="32" />
                        </div>
                        <div class="nothing-found">{{ ui_text('Ничего не найдено') }}</div>
                        <div class="nothing-found-txt">{{ ui_text('Попробуйте другой запрос или задайте вопрос напрямую — мы ответим быстро.') }}</div>
                    </div>
                    @foreach ($categories as $category)
                        <div class="faq-section" id="{{ $category->slug }}">
                            <div class="faq-section__header">
                                <div class="faq-section__icon">
                                    <x-icon :name="$category->excerpt" width="32" height="32" />

                                </div>
                                <div class="faq-section__title">{{ $category->title }}</div>
                                <div class="faq-section__count">{{ $category->questions->count() }}</div>
                            </div>
                            <div class="faq-accordion">
                                @foreach ($category->questions as $question)
                                    <div class="faq-item">
                                        <button type="button" class="faq-q" id="faq-q-{{ $question->id }}"
                                            aria-expanded="false" aria-controls="faq-a-{{ $question->id }}">
                                            <span class="faq-q__text">{{ $question->title }}</span>
                                            <span class="faq-q__icon" aria-hidden="true">
                                                <x-icon name="arrow" width="14" height="14" />
                                            </span>
                                        </button>
                                        <div class="faq-a" id="faq-a-{{ $question->id }}" role="region" aria-labelledby="faq-q-{{ $question->id }}">
                                            <div class="faq-a__inner">{{ \App\Services\RichText::render($question->excerpt) }}</div>
                                        </div>
                                    </div>
                                @endforeach

                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>


    <section class="section section--gray">
        <div class="container">
            <form action="{{ route('feedback') }}" method="post" class="contact-form-block form feedback-question" data-feedback>
                <h2>{{ ui_text('Задать вопрос') }}</h2>
                @include('components.blocks.feedback-fields', ['type' => 'question'])
                <label>{{ ui_text('Электронная почта') }}<input type="email" name="email" required maxlength="254" class="form__input"></label>
                <label>{{ ui_text('Вопрос') }}<textarea name="message" required maxlength="5000" class="form__textarea"></textarea></label>
                <label><input name="consent" type="checkbox" required> {{ ui_text('Согласен на обработку') }} <a href="{{ route('privacy') }}">{{ ui_text('персональных данных') }}</a></label>
                <button class="btn btn--primary" type="submit">{{ ui_text('Отправить вопрос') }}</button>
            </form>
        </div>
    </section>
    <script>
        function toggleFaq(button) {
            const item = button.closest('.faq-item');
            const isOpen = item.classList.contains('open');
            document.querySelectorAll('.faq-item.open').forEach(i => {
                i.classList.remove('open');
                i.querySelector('.faq-q').setAttribute('aria-expanded', 'false');
            });
            if (!isOpen) {
                item.classList.add('open');
                button.setAttribute('aria-expanded', 'true');
            }
        }

        // Кнопка вопроса работает с мыши, Enter и пробела.
        document.addEventListener('click', event => {
            const button = event.target.closest('.faq-q');
            if (button) toggleFaq(button);
            const link = event.target.closest('[data-faq-nav]');
            if (link) {
                document.querySelectorAll('.faq-nav__item').forEach(i => i.classList.remove('active'));
                link.classList.add('active');
            }
        });


        function searchFaq(query) {
            const q = query.toLowerCase().trim();
            const items = document.querySelectorAll('.faq-item');
            let found = 0;

            items.forEach(item => {
                const text = item.querySelector('.faq-q__text').textContent.toLowerCase();
                const answerText = item.querySelector('.faq-a__inner') ? item.querySelector('.faq-a__inner')
                    .textContent.toLowerCase() : '';
                const match = !q || text.includes(q) || answerText.includes(q);

                item.classList.toggle('hidden-by-search', !match);
                if (match) found++;
            });

            document.getElementById('faqNoResults').classList.toggle('visible', found === 0 && q.length > 0);

            // Highlight
            items.forEach(item => {
                const qEl = item.querySelector('.faq-q__text');
                if (!q) {
                    qEl.textContent = qEl.textContent;
                    return;
                }
                const esc = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const parts = qEl.textContent.split(new RegExp('(' + esc + ')', 'gi'));
                qEl.replaceChildren(...parts.map((part, index) => {
                    if (index % 2 === 0) return part;
                    const mark = document.createElement('mark');
                    mark.textContent = part;
                    return mark;
                }));
            });
        }

        // Highlight nav on scroll
        window.addEventListener('scroll', () => {
            // Получаем все секции FAQ
            const sections = document.querySelectorAll('.faq-section');
            const navItems = document.querySelectorAll('.faq-nav__item');

            if (sections.length === 0 || navItems.length === 0) return;

            let currentIndex = 0;

            // Находим текущую активную секцию
            sections.forEach((section, index) => {
                const rect = section.getBoundingClientRect();
                // Если верхняя граница секции находится в верхней части экрана (с отступом 140px)
                if (rect.top < 140) {
                    currentIndex = index;
                }
            });

            // Обновляем активный класс в навигации
            navItems.forEach((item, index) => {
                item.classList.toggle('active', index === currentIndex);
            });
        });

        // Добавляем обработчик для активации первого пункта меню при загрузке страницы
        document.addEventListener('DOMContentLoaded', function() {
            // Активируем первый пункт меню при загрузке
            const firstNavItem = document.querySelector('.faq-nav__item');
            if (firstNavItem) {
                firstNavItem.classList.add('active');
            }
        });
    </script>
@endsection
