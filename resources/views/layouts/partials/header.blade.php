<header class="header" id="header">
    <div class="header__container">
        <div class="header__logo">
            <a href="{{ route('home') }}">
                <img src="@image('site_logo_dark')" alt="@setting('site_name')" class="logo logo--default">
            </a>
        </div>

        <nav class="header__nav">
            <ul class="nav__menu">
                <li><x-nav-link :href="route('home')">{{ ui_text('Главная') }}</x-nav-link></li>
                <x-nav-dropdown :title="ui_text('Продукция')" route="catalog.index" :items="$navCategories"
                    itemRoute="catalog.category" />
                <x-nav-dropdown :title="ui_text('Услуги')" route="services.index" :items="$navServices" itemRoute="services.show" />

                @if (\App\Helpers\NavigationHelper::routeAvailable('portfolio.index'))
                    <li><x-nav-link :href="route('portfolio.index')">{{ ui_text('Портфолио') }}</x-nav-link></li>
                @endif
                <li class="nav__dropdown">
                    <a href="{{ \App\Helpers\NavigationHelper::routeAvailable('about') ? route('about') : '#' }}" class="nav__link">
                        {{ ui_text('О компании') }} <span class="arrow">▼</span>
                    </a>
                    <ul class="dropdown__menu">
                        @if (\App\Helpers\NavigationHelper::routeAvailable('about'))
                            <li><x-nav-link :href="route('about')">{{ ui_text('О нас') }}</x-nav-link></li>
                        @endif
                        @if (\App\Helpers\NavigationHelper::routeAvailable('blog.index'))
                            <li><x-nav-link :href="route('blog.index')">{{ ui_text('Блог') }}</x-nav-link></li>
                        @endif
                        @if (\App\Helpers\NavigationHelper::routeAvailable('equipment'))
                            <li><x-nav-link :href="route('equipment')">{{ ui_text('Оборудование') }}</x-nav-link></li>
                        @endif
                        @if (\App\Helpers\NavigationHelper::routeAvailable('faq'))
                            <li><x-nav-link :href="route('faq')">{{ ui_text('FAQ') }}</x-nav-link></li>
                        @endif
                        @include('layouts.partials.tool-links')
                    </ul>
                </li>
                @if (\App\Helpers\NavigationHelper::routeAvailable('contacts'))
                    <li><x-nav-link :href="route('contacts')">{{ ui_text('Контакты') }}</x-nav-link></li>
                @endif
            </ul>
        </nav>

        <div class="header__contacts">
            <div class="header__direct">
                @if ($settings->get('contact_phone'))
                <a href="tel:@setting('contact_phone')" class="header__phone">@setting('contact_phone')</a>
                @endif
                @if ($email = $settings->get('contact_email'))
                    <a href="mailto:{{ $email }}" class="header__email">{{ $email }}</a>
                @endif
            </div>
            <div class="header__messengers">
                @if ($maxLink = $settings->get('social_max'))
                    <a href="{{ $maxLink }}" class="messenger-icon" aria-label="{{ ui_text('MAX') }}" target="_blank" rel="noopener noreferrer">
                        <x-icon name="social_max" width="28" height="28" class="messenger-icon" />
                    </a>
                @endif
                @if ($settings->get('social_telegram'))
                <a href="@setting('social_telegram')" class="messenger-icon telegram" aria-label="telegram"
                    target="_blank" rel="noopener noreferrer">
                    <x-icon name="social_telegram" width="28" height="28" class="messenger-icon" />
                </a>
                @endif
            </div>

            <button class="btn btn--primary" onclick="openCallbackModal()">
                @setting('callback_button_text', 'Заказать звонок')
            </button>
        </div>

        <button type="button" class="theme-toggle" aria-label="{{ ui_text('Тёмная тема') }}" aria-pressed="false" hidden>
            <svg class="theme-toggle__moon" width="20" height="20" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true">@if ($iconUrl = ui_icon('partials-header-moon'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                <path d="M20.5 14.4A9 9 0 0 1 9.6 3.5a9 9 0 1 0 10.9 10.9Z"/>
            @endif</svg>
            <svg class="theme-toggle__sun" width="20" height="20" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">@if ($iconUrl = ui_icon('partials-header-sun'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                <circle cx="12" cy="12" r="4"/>
                <path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.4 1.4m11.2 11.2L19 19M5 19l1.4-1.4M17.6 6.4 19 5"/>
            @endif</svg>
        </button>

        <button class="burger" id="burger" type="button" aria-controls="mobileMenu" aria-expanded="false" aria-label="{{ ui_text('Меню') }}">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>
</header>
