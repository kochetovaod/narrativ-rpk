@php
    $messages = [
        'sending' => ui_text('Отправляем…'),
        'retry' => ui_text('Слишком много попыток. Повторите через минуту.'),
        'failure' => ui_text('Не удалось отправить. Обновите страницу и повторите попытку.'),
        'offline' => ui_text('Не получили подтверждение. Проверьте подключение к сети.'),
        'light' => ui_text('Включить светлую тему'),
        'dark' => ui_text('Включить тёмную тему'),
        'lettersHint' => ui_text('Расчёт по высоте и количеству букв без пробелов.'),
        'neonHint' => ui_text('Расчёт по длине неоновой ленты.'),
        'boxHint' => ui_text('Расчёт по площади лицевой стороны.'),
        'check' => ui_text('Проверьте параметры'),
        'unavailable' => ui_text('Расчёт недоступен'),
        'badImage' => ui_text('Не удалось прочитать изображение. Выберите другое фото.'),
        'largeImage' => ui_text('Нужно изображение JPG, PNG или WebP до 15 МБ.'),
    ];
@endphp
<script type="application/json" id="site-messages">{!! json_encode($messages, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>
