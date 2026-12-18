<div class="modal" id="callbackModal" role="dialog" aria-modal="true" aria-label="{{ ui_text('Заказать звонок') }}">
    <div class="modal__overlay" onclick="closeCallbackModal()"></div>
    <div class="modal__content">
        <button class="modal__close" onclick="closeCallbackModal()">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">@if ($iconUrl = ui_icon('modals-callback-1'))<image href="{{ $iconUrl }}" width="100%" height="100%"/>@else
                <path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            @endif</svg>
        </button>
        <h3 class="modal__title">{{ ui_text('Заказать звонок') }}</h3>
        <p class="modal__subtitle">{{ ui_text('Оставьте свой номер, и мы перезвоним вам в течение 15 минут') }}</p>
        <form class="form" action="{{ route('feedback') }}" method="post" enctype="multipart/form-data" data-feedback>
                        @include('components.blocks.feedback-fields', ['type' => 'callback'])
            <div class="form__group">
                <input name="phone" maxlength="20" type="tel" class="form__input" placeholder="+7 (___) ___-__-__" required>
            </div>
            <div class="form__checkbox">
                <input name="consent" type="checkbox" id="agree-modal" required>
                <label for="agree-modal">{{ ui_text('Согласен на обработку') }} <a href="{{ route('privacy') }}">{{ ui_text('персональных данных') }}</a></label>
            </div>
            <button type="submit" class="btn btn--primary btn--large">{{ ui_text('Заказать звонок') }}</button>
        </form>
    </div>
</div>
