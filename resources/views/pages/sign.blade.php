@extends('layouts.app')

@section('meta')
    <title>{{ $preview ? ui_text('Примерочная вывесок') : ui_text('Калькулятор вывесок') }} — {{ $settings->get('site_name') }}</title>
@endsection

@section('content')
<section class="sign-tool container">
    <div class="section-label">{{ ui_text('Наружная реклама') }}</div>
    <h1 class="page-hero__title">{{ $preview ? ui_text('Примерочная вывесок') : ui_text('Калькулятор вывесок') }}</h1>
    <form method="post" action="{{ route('feedback') }}" data-feedback data-sign data-estimate="{{ route('sign.estimate') }}">
        <input type="hidden" name="tool" value="{{ $preview ? 'primerka' : 'calc' }}">
        <div class="sign-layout">
            <div class="sign-fields">
                <label>{{ ui_text('Вид вывески') }}
                    <select name="sign[kind]">
                        @foreach (\App\Services\SignQuote::types() as $kind => $label)
                            <option value="{{ $kind }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ ui_text('Надпись') }}
                    <input name="sign[text]" maxlength="48" value="{{ mb_substr($settings->get('site_name') ?: ui_text('Вывеска'),0,48) }}" required>
                </label>
                <div class="sign-pair">
                    <label>{{ ui_text('Ширина, см') }}<input type="number" name="sign[width]" min="10" max="3000" value="240" required></label>
                    <label>{{ ui_text('Высота, см') }}<input type="number" name="sign[height]" min="5" max="500" value="40" required></label>
                </div>
                <label data-length hidden>{{ ui_text('Длина неоновой ленты, м') }}<input type="number" name="sign[length]" min="0.1" max="500" value="6" step="0.1"></label>
                <div class="sign-pair">
                    <label>{{ ui_text('Шрифт') }}<select name="sign[font]">
                        @foreach (\App\Services\SignQuote::fonts() as $face => $label)
                            <option value="{{ $face }}">{{ $label }}</option>
                        @endforeach
                    </select></label>
                    <label>{{ ui_text('Цвет') }}<input type="color" name="sign[color]" value="#ffebbc"></label>
                </div>
                <label>{{ ui_text('Количество') }}<input type="number" name="sign[count]" value="1" min="1" max="100" required></label>
                <label><input type="checkbox" name="sign[install]" value="1"> {{ ui_text('Включить монтаж') }}</label>
            </div>
            <div class="sign-visual">
                @if ($preview)
                    <canvas width="1440" height="900" tabindex="0" aria-label="{{ ui_text('Примерка на фасаде. Для перемещения используйте стрелки.') }}"
                        data-facade="{{ $settings->getImageUrl('facade_image') }}"></canvas>
                    <div class="sign-row">
                        <label class="btn btn--outline">{{ ui_text('Фото фасада') }}<input class="visually-hidden" type="file" accept="image/png,image/jpeg,image/webp" data-photo></label>
                        <label><input type="checkbox" data-night> {{ ui_text('Вечер') }}</label>
                        <label><input type="checkbox" data-before> {{ ui_text('До установки') }}</label>
                        <button type="button" class="btn btn--outline" data-save>{{ ui_text('Скачать PNG') }}</button>
                    </div>
                    <label>{{ ui_text('Масштаб макета') }}<input type="range" min="5" max="96" value="57" data-scale></label>
                    <p data-hint>{{ ui_text('Переместите вывеску мышью или пальцем. Фото остаётся в вашем браузере.') }}</p>
                @else
                    <div class="sign-sample"><span data-lettering></span></div>
                    <p data-basis></p>
                @endif
                <div class="sign-total">
                    <p>{{ ui_text('Ориентировочная стоимость') }}</p>
                    <output aria-live="polite">{{ ui_text('По запросу') }}</output>
                    <p>{{ ui_text('Точную сумму подтвердит менеджер после проверки макета и условий монтажа.') }}</p>
                </div>
                @if ($settings->get($preview ? 'calc_enabled' : 'primerka_enabled'))
                    <a class="sign-switch" href="{{ route($preview ? 'calc' : 'primerka') }}">{{ $preview ? ui_text('Перейти к расчёту') : ui_text('Примерить на фасаде') }} →</a>
                @endif
            </div>
        </div>
        <div class="sign-order">
            <h2>{{ ui_text('Запросить точный расчёт') }}</h2>
            @include('components.blocks.feedback-fields', ['type'=>'calculate'])
            <div class="sign-pair">
                <label>{{ ui_text('Имя') }}<input name="name" autocomplete="name" required maxlength="120"></label>
                <label>{{ ui_text('Телефон') }}<input type="tel" name="phone" autocomplete="tel" required maxlength="20"></label>
            </div>
            <label>{{ ui_text('Комментарий') }}<textarea name="message" rows="2" maxlength="5000"></textarea></label>
            <label><input name="consent" type="checkbox" required> {{ ui_text('Согласен на обработку') }} <a href="{{ route('privacy') }}">{{ ui_text('персональных данных') }}</a></label>
            <button type="submit" class="btn btn--primary">{{ ui_text('Отправить параметры') }}</button>
        </div>
    </form>
</section>
@endsection
