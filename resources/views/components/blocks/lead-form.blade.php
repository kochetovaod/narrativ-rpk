<section class="contact-form">
    <div class="container">
        <div class="contact-form__wrapper">
            <div class="contact-form__content">
                <h2 class="contact-form__title">{{ ui_text('Рассчитайте стоимость вашего проекта прямо сейчас') }}</h2>
                <p class="contact-form__subtitle">{{ ui_text('Оставьте заявку, и наш менеджер свяжется с вами в течение 15 минут') }}</p>
            </div>
            <form class="form" id="contactForm" action="{{ route('feedback') }}" method="post" enctype="multipart/form-data" data-feedback>
                        @include('components.blocks.feedback-fields', ['type' => 'calculate'])
                <div class="form__group">
                    <input name="name" maxlength="120" type="text" class="form__input" placeholder="{{ ui_text('Ваше имя') }}" required>
                </div>
                <div class="form__group">
                    <input name="phone" maxlength="20" type="tel" class="form__input" placeholder="+7 (___) ___-__-__" required>
                </div>
                <div class="form__group">
                    <textarea name="message" maxlength="5000" class="form__textarea" placeholder="{{ ui_text('Комментарий (необязательно)') }}" rows="3"></textarea>
                </div>
                <div class="form__checkbox">
                    <input name="consent" type="checkbox" id="agree" required>
                    <label for="agree">{{ ui_text('Согласен на обработку') }} <a href="{{ route('privacy') }}">{{ ui_text('персональных данных') }}</a>.</label>
                </div>
                <button type="submit" class="btn btn--primary btn--large">{{ ui_text('Получить расчет') }}</button>
            </form>
        </div>
    </div>
</section>
