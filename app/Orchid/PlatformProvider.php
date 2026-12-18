<?php

namespace App\Orchid;

use App\Models\Lead;
use App\Models\ProductCategory;
use Orchid\Platform\ItemPermission;
use Orchid\Platform\OrchidServiceProvider;
use Orchid\Screen\Actions\Menu;

class PlatformProvider extends OrchidServiceProvider
{
    private const GROUPS = [
        'Каталог' => ['product-categories', 'products', 'product-filters', 'filter-values'],
        'Компания' => ['portfolio', 'clients', 'equipment', 'technologies', 'materials', 'employees'],
        'Блог' => ['blogs', 'blog-categories', 'tags'],
        'FAQ' => ['faq-categories', 'faqs'],
        'Страницы и блоки' => ['pages', 'advantages', 'sliders'],
    ];

    public function menu(): array
    {
        $leadAccess = ['platform.leads.list', 'platform.leads.view', 'platform.leads.edit'];
        $menu = [
            Menu::make('Перейти на сайт')->icon('bs.box-arrow-up-right')->route('home')->target('_blank'),
            Menu::make('Обзор')->icon('bs.house')->route('platform.main'),
            Menu::make('Заявки')->icon('bs.inbox')->permission($leadAccess)->list([
                Menu::make('Все заявки')->route('platform.leads.list'),
                Menu::make('Новые')->route('platform.leads.list', ['filter[status]' => 'new'])
                    ->badge(fn () => Lead::where('status', 'new')->count() ?: null),
                Menu::make('Требуют внимания')->route('platform.leads.list', ['attention' => 1])
                    ->badge(fn () => Lead::requiringAttention()->count() ?: null),
                Menu::make('Просроченные')->route('platform.leads.list', ['overdue' => 1])
                    ->badge(fn () => Lead::overdue()->count() ?: null),
            ]),
            Menu::make('База знаний')->icon('bs.book')->route('platform.knowledge.list')
                ->permission(['platform.knowledge.view', 'platform.knowledge.edit']),
            Menu::make('Услуги')->icon('bs.briefcase')->title('Контент')->route('platform.services.list')
                ->permission(['platform.services.view', 'platform.services.edit']),
        ];
        foreach (self::GROUPS as $label => $names) {
            $links = [];
            $permissions = [];
            foreach ($names as $name) {
                $section = new ContentSection($name);
                $access = [$section->route('view'), $section->route('edit')];
                array_push($permissions, ...$access);
                $links[] = Menu::make($section->title)->route($section->route('list'))->permission($access);
            }
            if (in_array('products', $names, true) && auth()->user()?->hasAnyAccess(['platform.products.view', 'platform.products.edit'])) {
                foreach (ProductCategory::orderBy('sort')->orderBy('title')->withCount('products')->get() as $category) {
                    $links[] = Menu::make($category->title)->route('platform.products.list', ['filter[category_id]' => $category->id])
                        ->badge(fn () => $category->products_count ?: null);
                }
            }
            $menu[] = Menu::make($label)->icon('bs.folder')->permission($permissions)->list($links);
        }

        return [...$menu,
            Menu::make('Настройки сайта')->title('Управление')->icon('bs.gear')->route('platform.settings')->permission('platform.settings.manage'),
            Menu::make('Тексты и иконки')->icon('bs.palette')->route('platform.interface')->permission('platform.settings.manage'),
            Menu::make('Обложка и слайдер')->icon('bs.images')->route('platform.cover')->permission('platform.settings.manage'),
            Menu::make('Калькулятор')->icon('bs.calculator')->route('platform.calculator')->permission('platform.settings.manage'),
            Menu::make('Примерочная')->icon('bs.easel')->route('platform.fitting')->permission('platform.settings.manage'),
            Menu::make('SEO')->icon('bs.globe')->route('platform.seo.list')->permission('platform.settings.manage'),
            Menu::make('Статистика')->icon('bs.bar-chart')->route('platform.analytics')->permission('platform.analytics'),
            Menu::make('Пользователи')->icon('bs.people')->route('platform.systems.users')->permission('platform.systems.users'),
            Menu::make('Роли')->icon('bs.shield')->route('platform.systems.roles')->permission('platform.systems.roles'),
        ];
    }

    public function permissions(): array
    {
        $groups = [];
        foreach (['Услуги' => ['services'], 'База знаний' => ['knowledge']] + self::GROUPS as $title => $names) {
            $group = ItemPermission::group($title);
            foreach ($names as $name) {
                $section = new ContentSection($name);
                foreach (['view' => 'Просмотр', 'edit' => 'Создание и изменение', 'delete' => 'Удаление'] as $action => $label) {
                    $group->addPermission($section->route($action), $section->title.' · '.$label);
                }
            }
            $groups[] = $group;
        }

        return [...$groups,
            ItemPermission::group('Заявки')
                ->addPermission('platform.leads.list', 'Список заявок')
                ->addPermission('platform.leads.view', 'Просмотр заявок')
                ->addPermission('platform.leads.edit', 'Создание и редактирование заявок')
                ->addPermission('platform.leads.export', 'Экспорт заявок')
                ->addPermission('platform.leads.delete', 'Удаление заявок'),
            ItemPermission::group('Управление')
                ->addPermission('platform.analytics', 'Статистика')
                ->addPermission('platform.settings.manage', 'Настройки и SEO')
                ->addPermission('platform.systems.roles', 'Роли')
                ->addPermission('platform.systems.users', 'Пользователи'),
        ];
    }
}
