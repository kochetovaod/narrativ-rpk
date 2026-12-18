@extends('layouts.app')

@section('meta')
    @include('layouts.partials.metadata', ['entity' => $page])
@endsection

@section('title', ui_text('Контакты — Нарратив'))

@section('content')
    @push('info-blocks')
        <x-blocks.info-blocks :record="$page" />
    @endpush
    <!-- Page Hero -->
    <x-sections.hero
        :current="$page->title"
        itemtype="ContactPage"
        :alt="$page->preview_alt ?: $page->title"
        :image="$page->preview->url"
        :label="setting('contacts.hero.label')"
        :title="$page->h1 ?: setting('contacts.hero.title', $page->title)"
        :subtitle="setting('contacts.hero.subtitle')" />

    <!-- Map + Info -->
    <!-- Map + Info -->
    <section class="section section--dark">
        <div class="container">
            <div class="contacts-layout">
                <!-- Info cards -->
                <div>
                    <div class="contacts-cards">
                        @if (setting('contact_address'))
                            <div class="contact-info-card">
                                <div class="contact-info-card__icon">
                                    <x-icon name="social_locate" width="24" height="24" />
                                </div>
                                <div>
                                    <div class="contact-info-card__label">{{ ui_text('Адрес производства') }}</div>
                                    <div class="contact-info-card__value">{{ setting('contact_address') }}</div>
                                    @if (setting('contact_address_note'))
                                        <div class="contact-info-card__note">{{ setting('contact_address_note') }}</div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if (setting('contact_phone') || setting('contact_phone_2'))
                            <div class="contact-info-card">
                                <div class="contact-info-card__icon">
                                    <x-icon name="social_phone" width="24" height="24" />
                                </div>
                                <div>
                                    <div class="contact-info-card__label">{{ ui_text('Телефон') }}</div>
                                    @if (setting('contact_phone'))
                                        <div class="contact-info-card__value">
                                            <a href="tel:{{ preg_replace('/[^0-9]/', '', setting('contact_phone')) }}">
                                                {{ setting('contact_phone') }}
                                            </a>
                                        </div>
                                    @endif
                                    @if (setting('contact_phone_2'))
                                        <div class="contact-info-card__value" style="margin-top: 4px;">
                                            <a href="tel:{{ preg_replace('/[^0-9]/', '', setting('contact_phone_2')) }}">
                                                {{ setting('contact_phone_2') }}
                                            </a>
                                        </div>
                                    @endif
                                    @if (setting('contact_phone_note'))
                                        <div class="contact-info-card__note">{{ setting('contact_phone_note') }}</div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if (setting('contact_email'))
                            <div class="contact-info-card">
                                <div class="contact-info-card__icon">
                                    <x-icon name="social_email" width="24" height="24" />
                                </div>
                                <div>
                                    <div class="contact-info-card__label">{{ ui_text('E-mail') }}</div>
                                    <div class="contact-info-card__value">
                                        <a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a>
                                    </div>
                                    @if (setting('contact_email_note'))
                                        <div class="contact-info-card__note">{{ setting('contact_email_note') }}</div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    @if (setting('working_hours_mon_fri') || setting('working_hours_sat') || setting('working_hours_sun'))
                        <div class="work-hours" style="margin-top:24px;">
                            <h4>{{ ui_text('Часы работы') }}</h4>
                            @if (setting('working_hours_mon_fri'))
                                <div class="work-hours__row">
                                    <span class="work-hours__day">{{ ui_text('Понедельник — Пятница') }}</span>
                                    <span class="work-hours__time">{{ setting('working_hours_mon_fri') }}</span>
                                </div>
                            @endif
                            @if (setting('working_hours_sat'))
                                <div class="work-hours__row">
                                    <span class="work-hours__day">{{ ui_text('Суббота') }}</span>
                                    <span
                                        class="work-hours__time">{{ setting('working_hours_sat') }}</span>
                                </div>
                            @endif
                            @if (setting('working_hours_sun'))
                                <div class="work-hours__row">
                                    <span class="work-hours__day">{{ ui_text('Воскресенье') }}</span>
                                    <span class="work-hours__closed">{{ setting('working_hours_sun') }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if (setting('social_max') || setting('social_whatsapp') || setting('social_telegram'))
                        <div class="messenger-btns">
                            @if ($maxLink = setting('social_max'))
                                <a class="messenger-btn btn--outline" href="{{ $maxLink }}" target="_blank" rel="noopener noreferrer">{{ ui_text('MAX') }}</a>
                            @endif
                            @if (setting('social_whatsapp'))
                                <a href="{{ setting('social_whatsapp') }}" class="messenger-btn messenger-btn--whatsapp"
                                    target="_blank" rel="noopener noreferrer">
                                    <x-icon name="social_whatsapp" width="20" height="20" />
                                    {{ ui_text('WhatsApp') }}
                                </a>
                            @endif

                            @if (setting('social_telegram'))
                                <a href="{{ setting('social_telegram') }}" class="messenger-btn messenger-btn--telegram"
                                    target="_blank" rel="noopener noreferrer">
                                    <x-icon name="social_telegram" width="20" height="20" />
                                    {{ ui_text('Telegram') }}
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Map -->
                <div>
                    @if (filled(setting('map_latitude')) && filled(setting('map_longitude')))
                    <div class="contacts-map">
                        <x-map.iframe
                            :latitude="setting('map_latitude')"
                            :longitude="setting('map_longitude')"
                            :address="setting('contact_address')"
                            :placemark-title="setting('map_placemark_title')"
                            :zoom="setting('map_zoom', 17)"
                            height="400px" />
                    </div>

                    @endif
                    @if (setting('how_to_get_text'))
                        <div
                            style="margin-top:16px; padding:20px; background:rgba(255,255,255,0.02); border:1px solid rgba(184,134,11,0.15); border-radius:8px;">
                            <h4 style="font-size:14px; font-weight:600; color:var(--color-text-white); margin-bottom:12px;">{{ ui_text('Как добраться') }}</h4>
                            <p style="font-size:14px; color:var(--color-text-dim); line-height:1.7;">{{ setting('how_to_get_text') }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>


    <!-- Contact form -->
    <section class="section section--gray">
        <div class="section__decor section__decor--bottom-left">
            <img src="@image('decor1')"
                alt=""
                aria-hidden="true"
                loading="lazy">
        </div>

        <div class="section__decor section__decor--top-right">
            <img src="@image('decor2')"
                alt=""
                aria-hidden="true"
                loading="lazy">
        </div>
        <div class="container">
            <div class="contact-form-block">
                <h2>{{ ui_text('Написать нам') }}</h2>
                <p>{{ ui_text('Опишите вашу задачу — мы свяжемся в течение рабочего часа и подготовим предложение.') }}</p>
                <form class="form" action="{{ route('feedback') }}" method="post" enctype="multipart/form-data" data-feedback>
                        @include('components.blocks.feedback-fields', ['type' => 'consultation'])
                    <div class="form__group">
                        <input name="name" maxlength="120" type="text" class="form__input" placeholder="{{ ui_text('Ваше имя') }}" required>
                    </div>
                    <div class="form__group">
                        <input name="phone" maxlength="20" type="tel" class="form__input" placeholder="+7 (___) ___-__-__" required>
                    </div>
                    <div class="form__group">
                        <input name="email" maxlength="254" type="email" class="form__input" placeholder="{{ ui_text('E-mail') }}">
                    </div>
                    <div class="form__group">
                        <textarea name="message" maxlength="5000" class="form__textarea" placeholder="{{ ui_text('Опишите вашу задачу (тип вывески, размеры, материалы, сроки)') }}"
                            rows="4"></textarea>
                    </div>
                    <div class="form__checkbox">
                        <input name="consent" type="checkbox" id="agree-contact" required>
                        <label for="agree-contact">{{ ui_text('Согласен на обработку') }} <a href="{{ route('privacy') }}">{{ ui_text('персональных данных') }}</a> {{ ui_text('в соответствии с') }} <a
                                href="{{ route('privacy') }}" style="color:var(--color-primary)">{{ ui_text('политикой конфиденциальности') }}</a></label>
                    </div>
                    <button type="submit" class="btn btn--primary btn--large">{{ ui_text('Отправить сообщение') }}</button>
                </form>
            </div>
        </div>
    </section>
    <!-- Requisites -->
    @if (setting('company_name') || setting('company_inn') || setting('company_ogrn') || setting('company_bank_account'))
        <section class="section section--dark">
            <div class="container">
                <div class="contacts-requisites">
                    <h3>{{ ui_text('Реквизиты компании') }}</h3>
                    <div class="requisites-grid">
                        @if (setting('company_name'))
                            <div class="requisite-item">
                                <div class="requisite-item__label">{{ ui_text('Полное наименование') }}</div>
                                <div class="requisite-item__value">{{ setting('company_name') }}</div>
                            </div>
                        @endif

                        @if (setting('company_inn'))
                            <div class="requisite-item">
                                <div class="requisite-item__label">{{ ui_text('ИНН') }}</div>
                                <div class="requisite-item__value">{{ setting('company_inn') }}</div>
                            </div>
                        @endif

                        @if (setting('company_kpp'))
                            <div class="requisite-item">
                                <div class="requisite-item__label">{{ ui_text('КПП') }}</div>
                                <div class="requisite-item__value">{{ setting('company_kpp') }}</div>
                            </div>
                        @endif

                        @if (setting('company_ogrn'))
                            <div class="requisite-item">
                                <div class="requisite-item__label">{{ ui_text('ОГРН') }}</div>
                                <div class="requisite-item__value">{{ setting('company_ogrn') }}</div>
                            </div>
                        @endif

                        @if (setting('company_bank_account'))
                            <div class="requisite-item">
                                <div class="requisite-item__label">{{ ui_text('Расчётный счёт') }}</div>
                                <div class="requisite-item__value">{{ setting('company_bank_account') }}</div>
                            </div>
                        @endif

                        @if (setting('company_bank_name'))
                            <div class="requisite-item">
                                <div class="requisite-item__label">{{ ui_text('Банк') }}</div>
                                <div class="requisite-item__value">{{ setting('company_bank_name') }}</div>
                            </div>
                        @endif

                        @if (setting('company_bank_bik'))
                            <div class="requisite-item">
                                <div class="requisite-item__label">{{ ui_text('БИК') }}</div>
                                <div class="requisite-item__value">{{ setting('company_bank_bik') }}</div>
                            </div>
                        @endif

                        @if (setting('company_correspondent_account'))
                            <div class="requisite-item">
                                <div class="requisite-item__label">{{ ui_text('Корр. счёт') }}</div>
                                <div class="requisite-item__value">{{ setting('company_correspondent_account') }}</div>
                            </div>
                        @endif
                    </div>

                    @if (setting('company_card_file') || setting('company_requisites_file'))
                        <div class="contacts-download">
                            @if (setting('company_card_file'))
                                @php
                                    $cardFile = \Orchid\Attachment\Models\Attachment::find(
                                        setting('company_card_file'),
                                    );
                                @endphp
                                @if ($cardFile)
                                    <a href="{{ $cardFile->url() }}" class="btn btn--outline btn--small" download>{{ ui_text('Скачать карточку компании (.vcf)') }}</a>
                                @endif
                            @endif

                            @if (setting('company_requisites_file'))
                                @php
                                    $requisitesFile = \Orchid\Attachment\Models\Attachment::find(
                                        setting('company_requisites_file'),
                                    );
                                @endphp
                                @if ($requisitesFile)
                                    <a href="{{ $requisitesFile->url() }}" class="btn btn--outline btn--small"
                                        download>{{ ui_text('Скачать реквизиты (.pdf)') }}</a>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif
@endsection
