# Архитектура

## Как отследить одну правку

Для изменения страницы сначала найдите URL в [маршрутах](../routes/web.php), действие контроллера и используемую запись. Затем проверьте шаблон и поставщика данных. Текст может задаваться через `ui_text` и [настройки интерфейса](../app/Services/InterfaceCatalog.php). Проверяйте фактический вывод в роли заказчика. Не переносите значение из локальной базы в шаблон только ради совпадения.

Для диагностики 503 сначала смотрите [PublicSite](../app/Http/Middleware/PublicSite.php). Для 404 на двух инструментах смотрите [SignController](../app/Http/Controllers/SignController.php). В локальной SQLite для пустых разделов [первичная настройка](../scripts/local.php) создаёт семь записей.

[К документации](README.md) · [Схема данных](DATABASE.md) · [Панель Orchid](ADMIN_PANEL.md)

Приложение на Laravel 12 рендерит HTML на сервере через Blade. Публичный сайт и Orchid работают с общими моделями Eloquent. [bootstrap/app.php](../bootstrap/app.php) подключает веб-маршруты, консоль и проверку доступности `/up`. В [bootstrap/providers.php](../bootstrap/providers.php) зарегистрированы провайдеры приложения и данных навигации. Orchid использует [config/platform.php](../config/platform.php).

## Карта публичных страниц

[Маршруты](../routes/web.php) объявляют 20 GET-адресов. Главную обслуживает [MainController](../app/Http/Controllers/MainController.php), калькулятор и примерочную — [SignController](../app/Http/Controllers/SignController.php), другие страницы — [PageController](../app/Http/Controllers/PageController.php). Пути шаблонов приведены относительно [resources/views/pages/](../resources/views/pages), без окончания `.blade.php`.

| URL и имя маршрута | Метод → шаблон | Что получает страница |
| --- | --- | --- |
| `/` · `home` | `index` → `home1` | Категории в `$products`, услуги, до 5 станков, 9 проектов и 3 последних статей |
| `/about` · `about` | `about` → `about` | Page, работы, преимущества, Slider в `$stats`, клиенты и оборудование |
| `/contacts` · `contacts` | `contacts` → `contacts` | Page и глобальные настройки |
| `/equipment` · `equipment` | `equipment` → `equipment` | Page, Equipment, Material, Technology |
| `/faq` · `faq` | `faq` → `faq` | Page и категории с `questions` |
| `/services` · `services.index` | `servicesIndex` → `services/index` | Page и услуги с превью |
| `/services/{service:slug}` · `services.show` | `servicesShow` → `services/show` | Услуга и список услуг |
| `/catalog` · `catalog.index` | `catalogIndex` → `catalog/index` | Категории с превью и портфолио |
| `/catalog/{category:slug}` · `catalog.category` | `catalogCategory` → `catalog/category` | [CatalogListing](../app/Services/CatalogListing.php) проверяет свойства, цены, сортировку и страницы по 12 товаров. До шести связанных работ |
| `/catalog/{category:slug}/{product:slug}` · `catalog.show` | `catalogShow` → `catalog/show` | Категория, товар и связанные с ним работы |
| `/portfolio` · `portfolio.index` | `portfolioIndex` → `portfolio/index` | Page, проекты, уникальные услуги и товары для фильтра |
| `/portfolio/{project:slug}` · `portfolio.show` | `portfolioShow` → `portfolio/show` | Проект, галерея, связанные услуги и продукция |
| `/blog` · `blog.index` | `blogIndex` → `blog/index` | Page, теги, категории, лента и отдельно выделенная статья |
| `/blog/{post:slug}` · `blog.show` | `blogShow` → `blog/show` | Поиск по slug вручную, увеличение `views`, автор, теги и похожие статьи |
| `/privacy` · `privacy` | `privacy` → `privacy-policy` | Текст политики |
| `/request` · `request` | `request` → `request` | Общий блок `components.blocks.lead-form` |
| `/search` · `search` | `search` → `search` | [SiteSearch](../app/Services/SiteSearch.php) объединяет пять публичных типов материалов и выводит по десять результатов |
| `/laser-cutting` · `landing.laser` | `landingLaser` → `landing/laser-cutting` | Лендинг, см. [BUG-02](BUGS.md) |
| `/calc` · `calc` | `calculate` → `sign` | Расчёт с предпросмотром надписи |
| `/primerka` · `primerka` | `preview` → `sign` | Макет на фасаде |

[PublicSite](../app/Http/Middleware/PublicSite.php) проверяет режим работ на публичных страницах и формах. [SiteTraffic](../app/Services/SiteTraffic.php) учитывает просмотры и приём заявок. `POST /sign-estimate` возвращает расчёт по настройкам, `POST /feedback` создаёт обращение в CRM и запускает [задание почты](../app/Jobs/SendLeadNotification.php) при завершении запроса или через очередь `notifications`. См. [уведомления](NOTIFICATIONS.md).

Для 404 проверьте [errors/404.blade.php](../resources/views/errors/404.blade.php). Отдельно существует `pages/errors/404.blade.php`. При проверке пользовательского вида ошибки отключайте отладку в тестовой среде.

## Данные общего макета

[layouts/app.blade.php](../resources/views/layouts/app.blade.php) подключает SVG-спрайт, шапку, мобильное меню, контент, подвал и окно звонка. Порядок включения и точки расширения описаны в [дизайн-системе](DESIGN_SYSTEM.md).

- [NavigationComposer](../app/View/Composers/NavigationComposer.php) передаёт `$navServices` и `$navCategories` только в `layouts.partials.header` и `layouts.partials.footer`. [NavigationHelper](../app/Helpers/NavigationHelper.php) сортирует услуги по `sort` и `title`, категории по `title`. Результат хранится 3600 секунд под ключами `navigation.services` и `navigation.categories`. При изменении названия, порядка или slug учитывайте `NavigationHelper::clearCache()`.
- [AppServiceProvider](../app/Providers/AppServiceProvider.php) передаёт всем шаблонам `$settings`. Директивы `@setting` и `@image` вызывают [SettingsService](../app/Services/SettingsService.php). Он получает коллекцию через [SettingsRepository](../app/Repositories/SettingsRepository.php) и хранит значения и найденные вложения в памяти экземпляра. Для картинки числовое значение означает ID вложения, строковый путь обрабатывается через `asset()`.
- Глобальный [хелпер setting()](../app/Helpers/setting.php) подключён Composer и получает значения из того же `SettingsService`. Для коллекции настроек `Setting::getAllCached()` и репозиторий используют общий ключ `site_settings` на 86400 секунд. События `saved` и `deleted` через [провайдер](../app/Providers/AppServiceProvider.php) очищают общий кэш и локальный снимок сервиса. При массовом обновлении через SQL эти события не вызываются.
- [Метаданные](../resources/views/layouts/partials/metadata.blade.php) вызывают `applySEO()` и `SEO::generate()`. При отсутствии SEO используются название и анонс.
- [EditorialContent](../app/Traits/EditorialContent.php) ограничивает выдачу по статусу, активности и дате. В панели и консоли доступны все состояния. [Меню](../app/Helpers/NavigationHelper.php) кэширует активные опубликованные услуги и категории с датами. При каждом чтении отбрасываются будущие даты. Сохранение и удаление через панель сбрасывает кэш.

## Сборка и доставка

[Vite](../vite.config.js) собирает [app.css](../resources/css/app.css) и [app.js](../resources/js/app.js). Laravel читает манифест из `public/build` либо использует запущенный Vite. Веб-корень приложения — `public/`. Загруженные файлы публичного диска доступны через `public/storage`.

[GitHub Actions](../.github/workflows/ci.yml) проверяет зависимости, сборку Vite и тесты на изолированной SQLite. Выпуск отделён в доверенный репозиторий владельца и после авторизованного слияния может выполняться автоматически. См. [процесс выпуска и передачи](DEPLOYMENT.md).
