@php
    $gallery = $mode === 'gallery';
    $custom = count($slides) > 0;
    $slides = $slides ?: [
        ['bridge1', ui_text('От эскиза'), ui_text('до воплощения')],
        ['bridge2', ui_text('Начиная'), ui_text('с вашей идеи')],
        ['bridge3', ui_text('Создавая'), ui_text('ваш образ')],
        ['bridge4', ui_text('Раскрывая содержание'), ui_text('для ваших клиентов')],
    ];
@endphp

<section class="bridge {{ $gallery ? 'bridge--gallery' : ($custom ? 'bridge--custom' : '') }}" aria-label="{{ ui_text('Этапы создания проекта') }}" aria-roledescription="Карусель" data-bridge>
    @if ($gallery)<h1 class="visually-hidden">{{ $settings->get('hero_alt') ?: $settings->get('site_name') }}</h1>@endif
    <div class="bridge__track" id="bridge-track" tabindex="0" aria-label="{{ ui_text('Слайды проекта') }}">
        @foreach ($slides as [$key, $title, $accent])
            <div class="bridge__slide" id="{{ $key }}" role="group" aria-label="{{ $loop->iteration }} из {{ $loop->count }}">
                @if ($image = $slides[$loop->index][3] ?? $settings->getImageUrl($key))
                    <img class="bridge__photo" src="{{ $image }}" alt="{{ $slides[$loop->index][4] ?? '' }}" fetchpriority="{{ $loop->first ? 'high' : 'low' }}">
                @endif
                @unless ($gallery)
                <div class="container">
                    <p class="bridge__label">{{ $settings->get('hero_label') ?: ui_text('Рекламно-производственная компания') }}</p>
                    @if ($loop->first)
                        <h1 class="bridge__title">{{ $title }} <span>{{ $accent }}</span></h1>
                    @else
                        <p class="bridge__title">{{ $title }} <span>{{ $accent }}</span></p>
                    @endif
                </div>
                @endunless
            </div>
        @endforeach
    </div>
    @if (count($slides) > 1)
    <div class="bridge__controls container">
        <a class="bridge__link" href="{{ $settings->get('hero_link_url') ?: '#products' }}">{{ $settings->get('hero_link_text') ?: ui_text('К продукции') }} <span aria-hidden="true">↓</span></a>
        <div class="bridge__steps">
            @foreach ($slides as [$key, $title, $accent])
                <button type="button" aria-controls="bridge-track" aria-label="{{ $title }} {{ $accent }}"
                    aria-current="{{ $loop->first ? 'true' : 'false' }}" data-slide="{{ $loop->index }}"></button>
            @endforeach
        </div>
        @foreach ([-1 => ui_text('Предыдущий слайд'), 1 => ui_text('Следующий слайд')] as $step => $label)
            <button type="button" class="bridge__arrow" data-step="{{ $step }}" aria-label="{{ $label }}" aria-controls="bridge-track">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">@if ($iconUrl = ui_icon('hero-bridge-wrapper-1'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                    <path d="M3 12h18m-8-8 8 8-8 8"/>
                @endif</svg>
            </button>
        @endforeach
    </div>
    @endif
</section>
