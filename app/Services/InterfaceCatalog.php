<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class InterfaceCatalog
{
    // Имя маршрута задаёт область переопределений. Вложенные компоненты находим по Blade.
    public const PAGES = [
        'home' => ['Главная', 'pages/home1'],
        'about' => ['О компании', 'pages/about'],
        'contacts' => ['Контакты', 'pages/contacts'],
        'equipment' => ['Оборудование', 'pages/equipment'],
        'faq' => ['FAQ', 'pages/faq'],
        'catalog.index' => ['Каталог', 'pages/catalog/index'],
        'catalog.category' => ['Категория', 'pages/catalog/category'],
        'catalog.show' => ['Продукт', 'pages/catalog/show'],
        'services.index' => ['Услуги', 'pages/services/index'],
        'services.show' => ['Услуга', 'pages/services/show'],
        'portfolio.index' => ['Портфолио', 'pages/portfolio/index'],
        'portfolio.show' => ['Проект', 'pages/portfolio/show'],
        'blog.index' => ['Блог', 'pages/blog/index'],
        'blog.show' => ['Статья', 'pages/blog/show'],
        'calc' => ['Калькулятор', 'pages/sign'],
        'primerka' => ['Примерочная', 'pages/sign'],
        'request' => ['Заявка', 'pages/request'],
        'search' => ['Поиск', 'pages/search'],
        'privacy' => ['Политика', 'pages/privacy-policy'],
        'landing.laser' => ['Лазерная резка', 'pages/landing/laser-cutting'],
    ];

    public const ADVANTAGES = [
        'Бесплатная консультация и замер',
        'Коммерческое предложение за 24 часа',
        'Без предоплаты до согласования проекта',
        'Собственное производство, без посредников',
    ];

    public static function key(string $page, string $key): string
    {
        return isset(self::PAGES[$page]) ? 'ui_page_'.str_replace('.', '_', $page).'_'.$key : $key;
    }

    public static function rows(string $page): array
    {
        $rows = setting(self::key($page, 'rows'));
        if (is_array($rows)) {
            return $rows;
        }

        return $page === 'home' ? array_map(fn ($text) => [
            'text' => setting('ui_text_'.sha1($text), $text), 'icon' => null,
        ], self::ADVANTAGES) : [];
    }

    public static function forPage(array $items, string $page): array
    {
        if ($page === 'all') {
            return $items;
        }
        $locations = ['Общая библиотека SVG' => true];
        $queue = [self::PAGES[$page][1]];
        while ($location = array_pop($queue)) {
            $path = resource_path('views/'.$location.'.blade.php');
            if (isset($locations[$location]) || ! File::exists($path)) {
                continue;
            }
            $locations[$location] = true;
            $source = File::get($path);
            preg_match_all('~<x-([\w.-]+)|@include\(\x27([\w.-]+)\x27~', $source, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                $queue[] = str_replace('.', '/', $match[2] ?? 'components.'.$match[1]);
            }
        }

        return array_filter($items, fn ($item) => array_intersect($item['locations'], array_keys($locations)));
    }

    // Каталог собирается только в админке. На сайте используются кэшированные настройки.
    public static function items(): array
    {
        $items = [];
        foreach (['pages', 'components', 'layouts'] as $folder) {
            foreach (File::allFiles(resource_path('views/'.$folder)) as $file) {
                $source = $file->getContents();
                $location = $folder.'/'.str_replace(['\\', '.blade.php'], ['/', ''], $file->getRelativePathname());
                self::collect($items, $source, $location);
            }
        }
        foreach (['Services/SignQuote', 'Http/Controllers/LeadController', 'Http/Middleware/PublicSite'] as $file) {
            self::collect($items, File::get(app_path($file.'.php')), $file);
        }

        $sprite = File::get(resource_path('views/partials/svg-sprite.blade.php'));
        preg_match_all('~<symbol id="icon-([a-z0-9_-]+)"([^>]*)>(.*?)</symbol>~is', $sprite, $matches, PREG_SET_ORDER);
        foreach ($matches as [, $name, $attributes, $body]) {
            $items['ui_svg_'.$name] = [
                'label' => $name,
                'locations' => ['Общая библиотека SVG'],
                'preview' => self::preview($attributes, $body),
            ];
        }
        ksort($items);

        return $items;
    }

    private static function collect(array &$items, string $source, string $location): void
    {
        preg_match_all("/ui_(text|icon)\\('([^']+)'\\)/u", $source, $matches, PREG_SET_ORDER);
        foreach ($matches as [, $kind, $label]) {
            $key = $kind === 'text' ? 'ui_text_'.sha1($label) : 'ui_svg_'.$label;
            $items[$key]['label'] = $label;
            $items[$key]['locations'][$location] = $location;
        }

        $pattern = '~<svg\b([^>]*)>\s*@if \(\$iconUrl = ui_icon\(\x27([a-z0-9_-]+)\x27\)\)<image[^>]*>@else(.*?)@endif</svg>~si';
        preg_match_all($pattern, $source, $icons, PREG_SET_ORDER);
        foreach ($icons as [, $attributes, $name, $body]) {
            $items['ui_svg_'.$name]['preview'] = self::preview($attributes, $body);
        }
    }

    private static function preview(string $attributes, string $body): string
    {
        if (! str_contains($attributes, 'xmlns=')) {
            $attributes .= ' xmlns="http://www.w3.org/2000/svg"';
        }

        return SvgImage::url('<svg'.$attributes.'>'.$body.'</svg>');
    }
}
