<section class="section section--dark" itemscope itemtype="https://schema.org/ContactPage">
    <div class="container">
        <div class="cta-block" itemscope itemtype="https://schema.org/ContactPoint">
            <meta itemprop="contactType" content="customer support">
            <meta itemprop="availableLanguage" content="Russian">

            <div class="cta-block__label" itemprop="description">{{ ui_text('Готовы к сотрудничеству') }}</div>
            <h2 class="cta-block__title" itemprop="name">{{ ui_text('Обсудим ваш проект?') }}</h2>
            <p class="cta-block__subtitle" itemprop="description">{{ ui_text('Расскажите нам о вашем бизнесе и задачах — мы предложим лучшее решение и просчитаем смету.') }}</p>

            <div class="cta-block__btns" itemprop="potentialAction" itemscope itemtype="https://schema.org/Action">
                <meta itemprop="name" content="{{ ui_text('Заказать звонок') }}">
                <meta itemprop="description" content="{{ ui_text('Оставить заявку на обратный звонок') }}">
                <button class="btn btn--primary btn--large" style="width:auto;" onclick="openCallbackModal()"
                    itemprop="url" content="modal:callback">{{ ui_text('Заказать звонок') }}</button>

                <a href="{{ route('contacts') }}" class="btn btn--outline btn--large" style="width:auto;"
                    itemprop="url">{{ ui_text('Написать нам') }}</a>
            </div>
        </div>
    </div>
</section>
