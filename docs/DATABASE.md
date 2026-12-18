# База данных

[К документации](README.md) · [Модели](../app/Models) · [Миграции](../database/migrations) · [Сидеры](../database/seeders)

Источники схемы — миграции и связи Eloquent. Устаревшие корневые выгрузки исключены из Git; не используйте их как источник актуальной схемы. При проверке в SQLite в памяти 35 миграций создали 43 таблицы с учётом migrations. Это результат для чистой тестовой базы.

## Предметные связи

| Область | Таблицы и ключи |
| --- | --- |
| Продукция | `product_categories.id` → `products.category_id`. Категория у товара допускает NULL. `price_from` хранит цену от, `price_unit` имеет уникальный индекс. `properties` содержит JSON характеристик |
| Фильтры | `product_category_filters.category_id` → категория. Код уникален внутри категории. `product_category_filter_values.filter_id` → фильтр. Выбор товара хранится в `product_filter_value_product` с ключом `(product_id, filter_value_id)` |
| Услуги и работы | `portfolio` в единственном числе, клиент из `clients`. Связи с `services` и `products` проходят через `portfolio_services` и `portfolio_products`. У связей есть собственная сортировка |
| Блог | `blogs.category_id` → `blog_categories`, `Blog::employee()` использует `author_id` для связи с `employees`. Теги из `tags` через `blog_tag` |
| Вопросы | `faq_categories.id` → `faqs.category_id`. Коллекцию возвращает `FaqCategory::questions()` |
| Страницы и блоки | `pages` по slug, `advantages`, `sliders`, `equipment`, `technologies`, `materials`. Для страницы компании также используются `clients` |
| SEO | `seo` с уникальной парой `(seoable_type, seoable_id)`. [HasSEO](../app/Traits/HasSEO.php) задаёт `morphOne`, создание значений по умолчанию и применение метаданных |
| Файлы | Orchid хранит `attachments` и полиморфную связку `attachmentable`. [HasMedia](../app/Traits/HasMedia.php) использует `preview_id` и `detail_id` для одиночных картинок, `attachments()` для галереи |
| Настройки | `settings.key` уникален. `value` хранится как текст, `type` определяет преобразование, `group` группирует поля. См. [SettingType](../app/Enums/SettingType.php) |
| Учётные записи | `users`, `roles`, `role_users`. Сотрудник из `employees` и пользователь панели — отдельные сущности |
| Инфраструктура | `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`, `password_reset_tokens`, `migrations`. Для статистики сайта предусмотрена `site_statistics` |

## Редактор и служебные страницы

Структура БД сохранена. [EditorialContent](../app/Traits/EditorialContent.php) читает старый JSON и строки с повторным кодированием. В 15 моделях с медиа новые поля записываются в `properties._editor`, исходные характеристики располагаются в `properties._data`. Через `$record->properties` приложение получает только характеристики. Для старых записей без статуса действует `published`. Учитывайте формат при импорте и прямых запросах к JSON.

[InternalPage](../app/Models/InternalPage.php) хранит документы в `pages` с `active = 0` и пустым `slug` (NULL). Признак `properties._internal` равен `knowledge` для [базы знаний](../app/Models/KnowledgeArticle.php) и `revision` для [версий](../app/Models/ContentRevision.php). Модель `Page` исключает их даже в панели. В выгрузках и отчётах учитывайте это разделение.

Версия связана с исходной записью через `properties.section` и `properties.record_id`. В `content` лежит JSON со снимком текстовых полей, характеристик и текста SEO при наличии. `created_by` указывает пользователя, выполнившего изменение. История растёт с каждым сохранением существующей карточки. Автоматической очистки нет.

## Заявки

[Миграция CRM](../database/migrations/2026_02_16_102738_create_leads_table.php) создаёт три таблицы.

- `leads` хранит имя, телефон, `request_type`, контакты, сообщение, источник, бюджет, даты, ответственных и ссылки на товар, услугу, проект и клиента. Уникальный `lead_number` генерируется при создании [Lead](../app/Models/Lead.php), если не задан. `form_data`, `utm_params` и `communication_history` — JSON.
- `lead_status_history` хранит старое и новое состояния. Модель регистрирует обработчик `updated`. При массовом обновлении напрямую через запрос проверьте, будет ли записана история.
- `lead_tasks` хранит поручения по заявке, срок, исполнителя и дату завершения. Обе дочерние таблицы связаны по `lead_id` с каскадом при физическом удалении. Для `leads` предусмотрено мягкое удаление.

При изменении набора состояний сверяйте ограничения миграций с [LeadStatus](../app/Enums/LeadStatus.php), [LeadPriority](../app/Enums/LeadPriority.php), [TaskStatus](../app/Enums/TaskStatus.php), [TaskPriority](../app/Enums/TaskPriority.php) и формами Orchid.

Сайт сохраняет в `leads.form_data` время согласия, относительный путь к закрытому эскизу и результат почтовой отправки (`mail`). Поле `submission` хранит HMAC идентификатора сессии и UUID попытки. При вопросе без телефона сохраняется пустая строка. Параметры расчёта записываются в сообщение.

## Настройки и события сайта

Используются имеющиеся таблицы. Значение `email_queue_enabled` включает фоновую отправку через [очередь](NOTIFICATIONS.md). Зашифрованные настройки имеют префикс `encrypted:v1:`. Для получения исходного значения используется `typed_value`. Обычные значения прежних установок по-прежнему читаются. В `settings` хранятся `maintenance_mode` и необязательный `maintenance_user_id`, ключи `hero_*`, `social_max`, `calc_enabled`, `primerka_enabled`, `rate_*`, `facade_image` и `traffic_enabled`. В `hero_slides` хранится JSON-массив идентификаторов слайдов. Переопределения надписей имеют ключ `ui_text_` с SHA-1 исходной надписи, иконки — `ui_svg_` с именем. Удаление переопределения возвращает исходное значение.

Для отдельной страницы ключи имеют вид `ui_page_home_ui_text_<хеш>` и `ui_page_home_ui_svg_<имя>`. Точки в имени маршрута заменяются подчёркиванием. Ключ `ui_page_home_rows` содержит упорядоченный JSON-массив, например `[{"text":"Монтаж","icon":"arrow"}]`. Значение `[]` скрывает блок, отсутствие ключа возвращает исходные строки. Порядок идентификаторов `hero_slides` задаёт порядок показа. Комментарии менеджера хранятся в `lead_status_history.comment`. Запись с одинаковым старым и новым статусом означает комментарий без перехода.

В `site_statistics` записываются события `page_view` и `form_submit`. Путь сохраняется без параметров запроса, источник ограничен внешним доменом. Для группировки сеансов используется HMAC идентификатора сессии. Период отчёта 30 дней не задаёт срок хранения данных.

## Как подготовить данные

1. В новой изолированной базе выполните `php artisan migrate`. Подключение задаёт [config/database.php](../config/database.php). Состояние схемы показывает `php artisan migrate:status`.
2. Для теста отдельной страницы создайте минимальные записи через фабрики или явные фикстуры. Для `about`, `contacts`, `equipment`, `faq`, `blog`, `portfolio` и `services` потребуется `pages` с соответствующим slug. Без характеристик выводится пустой набор. [PageSeeder](../database/seeders/PageSeeder.php) показывает формат элементов `key` и `value`.
3. Для демонстрационного наполнения проверьте [DatabaseSeeder](../database/seeders/DatabaseSeeder.php). Он отключает события моделей через `WithoutModelEvents`. Сначала создаются роли и пользователи, затем вложения и настройки, справочники и контент. Файл сидера в каталоге не гарантирует, что он вызывается.
4. [AttachmentSeeder](../database/seeders/AttachmentSeeder.php) ищет файлы в `storage/app/public/seed/`. Этот набор не отслеживается Git. `PageSeeder` ищет вложения по `original_name` и читает их ID. Без соответствующих файлов полное наполнение может прерваться.
5. `php artisan db:seed` применяйте только к подготовленной демонстрационной базе с локальным хранилищем. [AdminUserSeeder](../database/seeders/AdminUserSeeder.php) создаёт только отсутствующих пользователей. Полный запуск разрешён в `local` и `testing` при отсутствии пользователей и настроек. Повторный запуск остальных сидеров может создать дубликаты или нарушить уникальность.

## Изменение схемы

Создайте новую миграцию и согласуйте тип, nullable, индексы, поведение внешних ключей и заполнение существующих строк. Проверьте преобразования `$casts`, разрешённые для записи поля, формы, сидеры и чтение в Blade. Для JSON проверьте реальный тип после чтения через Eloquent. Для удаления контента отдельно проверьте судьбу связанных файлов, SEO и возможность восстановления.
