<footer class="footer" id="contacts">
    <!-- Декоративные картинки с тегами img -->
    <div class="footer__decor footer__decor--top-left">
        <img src="@image('decor3')" alt="" aria-hidden="true" loading="lazy">
    </div>

    <div class="footer__decor footer__decor--bottom-right">
        <img src="@image('decor4')" alt="" aria-hidden="true" loading="lazy">
    </div>

    <div class="container">
        <div class="footer__content">
            <div class="footer__column">
                <div class="footer__logo">
                    <a href="{{ route('home') }}">
                        <img src="@image('site_logo_dark')" alt="@setting('site_name')" class="logo">
                    </a>
                </div>
                <p class="footer__description">@setting('site_description')</p>
                <div class="footer__social">
                    @if ($settings->get('social_whatsapp'))
                    <a href="@setting('social_whatsapp')" class="social-icon" aria-label="{{ ui_text('WhatsApp') }}">
                        <x-icon name="social_whatsapp" width="24" height="24" />
                    </a>
                    @endif
                    @if ($settings->get('social_telegram'))
                    <a href="@setting('social_telegram')" class="social-icon" aria-label="{{ ui_text('Telegram') }}">
                        <x-icon name="social_telegram" width="24" height="24" />
                    </a>
                    @endif
                    @if ($settings->get('social_instagram'))
                    <a href="@setting('social_instagram')" class="social-icon" aria-label="Instagram">
                        <x-icon name="social_instagram" width="24" height="24" />
                    </a>
                    @endif
                </div>
            </div>

            <div class="footer__column">
                <h4 class="footer__heading">{{ ui_text('Продукция') }}</h4>
                <ul class="footer__links">
                    @forelse($navCategories->take(6) as $category)
                        <li>
                            <a href="{{ route('catalog.category', $category->slug ?? $category->id) }}">
                                {{ $category->title }}
                            </a>
                        </li>
                    @empty
                        <li>{{ ui_text('Нет доступных категорий') }}</li>
                    @endforelse
                </ul>
            </div>

            <div class="footer__column">
                <h4 class="footer__heading">{{ ui_text('Услуги') }}</h4>
                <ul class="footer__links">
                    @forelse($navServices as $service)
                        <li>
                            <a href="{{ route('services.show', $service->slug ?? $service->id) }}">
                                {{ $service->title }}
                            </a>
                        </li>
                    @empty
                        <li>{{ ui_text('Нет доступных услуг') }}</li>
                    @endforelse
                </ul>
            </div>

            <div class="footer__column">
                <h4 class="footer__heading">{{ ui_text('Компания') }}</h4>
                <ul class="footer__links">
                    @if (\App\Helpers\NavigationHelper::routeAvailable('about'))
                        <li><a href="{{ route('about') }}">{{ ui_text('О нас') }}</a></li>
                    @endif
                    @if (\App\Helpers\NavigationHelper::routeAvailable('portfolio.index'))
                        <li><a href="{{ route('portfolio.index') }}">{{ ui_text('Портфолио') }}</a></li>
                    @endif
                    @if (\App\Helpers\NavigationHelper::routeAvailable('blog.index'))
                        <li><a href="{{ route('blog.index') }}">{{ ui_text('Блог') }}</a></li>
                    @endif
                    @if (\App\Helpers\NavigationHelper::routeAvailable('equipment'))
                        <li><a href="{{ route('equipment') }}">{{ ui_text('Оборудование') }}</a></li>
                    @endif
                    @if (\App\Helpers\NavigationHelper::routeAvailable('faq'))
                        <li><a href="{{ route('faq') }}">{{ ui_text('FAQ') }}</a></li>
                    @endif
                    <li><a href="{{ route('search') }}">{{ ui_text('Поиск по сайту') }}</a></li>
                    @include('layouts.partials.tool-links')
                </ul>
            </div>
            <div class="footer__column">
                <h4 class="footer__heading">{{ ui_text('Контакты') }}</h4>
                <ul class="footer__contacts">
                    @if ($settings->get('contact_phone'))
                    <li>
                        <x-icon name="social_phone" width="20" height="20" />
                        <a href="tel:@setting('contact_phone')">@setting('contact_phone')</a>
                    </li>
                    @endif
                    @if ($settings->get('contact_email'))
                    <li>
                        <x-icon name="social_email" width="20" height="20" />
                        <a href="mailto:@setting('contact_email')">@setting('contact_email')</a>
                    </li>
                    @endif
                    @if ($settings->get('working_hours'))
                    <li>
                        <x-icon name="social_clock" width="20" height="20" />
                        <span>@setting('working_hours')</span>
                    </li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="footer__bottom">
            <div class="footer__copyright">
                © 2026 @setting('site_name') Все права защищены.
            </div>
            <div class="footer__legal">
                <a href="{{ route('privacy') }}">{{ ui_text('Политика конфиденциальности') }}</a>
                <span class="footer__separator">•</span>
                <a href="#">{{ ui_text('Карта сайта') }}</a>
            </div>
        </div>
    </div>
</footer>
