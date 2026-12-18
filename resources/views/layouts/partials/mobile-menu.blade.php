<div class="mobile-menu" id="mobileMenu">
    <nav class="mobile-menu__nav">
        <ul>
            <li><a href="{{ route('home') }}">{{ ui_text('Главная') }}</a></li>
            <li><a href="{{ route('catalog.index') }}">{{ ui_text('Продукция') }}</a></li>
            <li><a href="{{ route('services.index') }}">{{ ui_text('Услуги') }}</a></li>
            <li><a href="{{ route('portfolio.index') }}">{{ ui_text('Портфолио') }}</a></li>
            <li><a href="{{ route('about') }}">{{ ui_text('О компании') }}</a></li>
            <li><a href="{{ route('equipment') }}">{{ ui_text('Оборудование') }}</a></li>
            <li><a href="{{ route('faq') }}">{{ ui_text('FAQ') }}</a></li>
            <li><a href="{{ route('blog.index') }}">{{ ui_text('Блог') }}</a></li>
            <li><a href="{{ route('contacts') }}">{{ ui_text('Контакты') }}</a></li>
            @include('layouts.partials.tool-links')
            @if ($maxLink = $settings->get('social_max'))
                <li><a href="{{ $maxLink }}" rel="noopener noreferrer" target="_blank">{{ ui_text('MAX') }}</a></li>
            @endif
        </ul>
        <button class="btn btn--primary" onclick="openCallbackModal()">{{ ui_text('Заказать звонок') }}</button>
    </nav>
</div>
