# Дизайн-система публичного сайта

[К документации](README.md) · [Требования](REQUIREMENTS.md) · [Проверка интерфейса](TESTING.md)

Здесь собраны фактические стили и правила повторного использования. Прототипы в [Верстка/](../Верстка) помогают сверить композицию. Стили сайта подключает [resources/css/app.css](../resources/css/app.css) через Vite и Tailwind CSS 4. Для конкретного элемента проверяйте также каскад правил страницы и встроенные стили Blade.

## Светлая тема

На публичном сайте по умолчанию используется `data-theme="light"`. В [общем шаблоне](../resources/views/layouts/app.blade.php) до загрузки CSS восстанавливается сохранённое значение `dark` из `localStorage` по ключу `narrativ.theme`. [Переключатель](../resources/js/components/theme.js) меняет атрибут на `html`, состояние `aria-pressed` и подсказку. Значок луны включает тёмное оформление, солнце возвращает светлое. При запрете хранения переключатель работает до перехода на другую страницу.

[Общие правила](../resources/css/themes/light.css) задают палитру, шапку, подвал, слайдер и форму. [Внутренние страницы](../resources/css/themes/light-pages.css) используют те же значения для обложек, карточек, фильтров и подписей. В светлом режиме прежние переменные `--color-bg-dark` и `--color-text-white` получают значения фона и текста из новой палитры.

| Назначение | Переменная | Значение |
| --- | --- | --- |
| Фон страницы и секций | `--paper`, `--sand` | `#fcf8f1`, `#f3eadc` |
| Карточки и разделители | `--surface`, `--line` | `#fffdf9`, `#dfcfba` |
| Основной и вспомогательный текст | `--ink`, `--muted` | `#362419`, `#715c4c` |
| Кнопки и ссылки | `--copper` | `#94502c` |
| Крупные заголовки | `--display` | Georgia, Times New Roman, serif |

Тонирование применяется к изображениям слайдера. Для подписей на фотографиях работ и услуг предусмотрены светлый текст и затемнение нижней части кадра. Перед добавлением карточки проверьте контраст в обеих темах.

## Тёмная тема и общие параметры

| Назначение | Переменная или класс | Значение |
| --- | --- | --- |
| Основной акцент | `--color-primary` | `#00c4b8` |
| Фон страницы и подвала | `--color-bg-dark`, `--color-bg-footer` | `#000000`, `#1f1f1f` |
| Основной и приглушённый текст | `--color-text-white`, `--color-text-dim` | `#ffffff`, `#e0e0e0` |
| Полупрозрачный акцент | `--color-accent-soft` | `rgba(8, 183, 183, 0.6)` |
| Шрифт | `--font-family` | Montserrat, Arial, sans-serif. В макете подключены насыщенности 300–700, у body межстрочный интервал 1,6 |
| Контейнер | `.container` | До 1400 px, по центру, отступы по 20 px, при ширине до 768 px по 15 px |
| Переход | `--transition` | `all 0.3s ease` |
| Слои | `--z-sticky-cta`, `--z-mobile-menu`, `--z-header`, `--z-modal` | 900, 999, 1000, 2000 |

Базовые цвета и слои заданы в [variables.css](../resources/css/utils/variables.css). В [buttons.css](../resources/css/components/buttons.css) есть и золотистый цвет наведения `#d4a017`. В ТЗ упомянут золотой акцент для отдельных элементов. При локальной правке сохраняйте палитру соседних блоков.

## Как собрать страницу

1. Расширьте [layouts.app](../resources/views/layouts/app.blade.php). В `content` помещается содержимое внутри общего `main`. В `body_class` передаётся класс страницы. Для метаданных доступны `meta` и `preload`, для дополнительных ресурсов — стеки `styles` и `scripts`. Макет не выводит отдельную секцию `title`. Для карточек с SEO используйте [общие метаданные](../resources/views/layouts/partials/metadata.blade.php). В конце `main` выводится стек `info-blocks`.
2. Найдите существующий компонент в [components/](../resources/views/components). Для заголовка страницы есть `x-sections.hero`, для навигации — `x-navigation.breadcrumb`, для характеристик — `x-cards.key-value`, для призыва к действию — `x-sections.cta`. Сверьте обязательные параметры с `@props` и примерами использования.
3. Для кнопок используйте `.btn` с `.btn--primary` или `.btn--outline`. Модификаторы `.btn--small` и `.btn--large` меняют размер, крупная кнопка занимает всю ширину. Отдельный класс `.btn-primary` относится к стилям лендинга.
4. Общие правила ищите в `resources/css/layouts/` и `resources/css/components/`, локальные — в `resources/css/pages/`. Проверьте импорт в `app.css`. Например, `pages/uslugi.css` относится к услугам, хотя URL начинается с `/services`.
5. [app.js](../resources/js/app.js) импортирует общие модули и выбирает страницу по классу `body`. [Слайдер](../resources/js/components/slider.js) и [мобильное меню](../resources/js/components/mobile-menu.js) инициализируются из общего файла. Проверьте также скрипты в шаблонах.

## Частые правки

- **Первый экран.** [home1.blade.php](../resources/views/pages/home1.blade.php) подключает [bridge-wrapper](../resources/views/components/blocks/hero/bridge-wrapper.blade.php) с четырьмя слайдами `bridge1`–`bridge4`. Кнопки, стрелки клавиатуры и горизонтальные жесты переключают слайды. Анимация учитывает настройку уменьшения движения. Основные стили находятся в [home-sections.css](../resources/css/pages/home-sections.css).
- **Сетки фотографий.** [photo-grid.css](../resources/css/components/photo-grid.css) задаёт три колонки от 1025 px, две от 641 до 1024 px и одну до 640 px. Добавьте `photo-grid` на список и `photo-frame` на обёртку фотографии. Размер кадра 4:3, обрезка по центру через `object-fit: cover`. Полноразмерные обложки, логотипы и иконки имеют собственные пропорции. На главной используется [home-list](../resources/views/components/sections/home-list.blade.php).
- **Шапка и подвал.** Активные фрагменты находятся в [layouts/partials/](../resources/views/layouts/partials). Мобильное меню включается до 1280 px. Почта в шапке видна и при закрытом меню. В `resources/views/partials/` лежат похожие файлы, оттуда общий макет берёт SVG-спрайт.
- **Иконки.** [GenerateSprite](../app/Console/Commands/GenerateSprite.php) по умолчанию читает `storage/app/public/seed/icons` и перезаписывает `resources/views/partials/svg-sprite.blade.php`. Перед `php artisan icons:generate-sprite` проверьте наличие полного набора исходников. Для сравнения можно задать `--output`.

Для адаптивной проверки используйте ширины по обе стороны от 768 и 1024 px, а также узкий телефон и широкий экран. Проверьте длинные названия, отсутствие фото, навигацию клавиатурой, видимый фокус, закрытие окон и отсутствие горизонтальной прокрутки.

## Обложка и инструменты

Для верхнего блока главной используются [обложка](../resources/views/components/blocks/hero/cover.blade.php) и [слайдер](../resources/views/components/blocks/hero/bridge-wrapper.blade.php). Формы и инструменты используют [общие стили](../resources/css/pages/public-tools.css). Проверяйте обе темы, перенос длинных надписей, загрузку фотографии и управление с клавиатуры.

Новые подписи публичных шаблонов оформляйте как `{{ ui_text('Исходная надпись') }}`. Для общих иконок используйте `x-icon`. [Каталог редактора](../app/Services/InterfaceCatalog.php) находит вызовы с литералами. Для сообщений JS используйте [словарь](../resources/views/layouts/partials/messages.blade.php).
