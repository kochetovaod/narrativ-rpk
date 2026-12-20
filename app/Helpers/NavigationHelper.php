<?php

namespace App\Helpers;

use App\Models\Page;
use App\Models\ProductCategory;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class NavigationHelper
{
    /**
     * Получить список услуг с кэшированием
     */
    public static function getServices()
    {
        return self::menu('navigation.services', Service::orderBy('sort')->orderBy('title'));
    }

    /**
     * Получить список категорий продукции с кэшированием
     */
    public static function getProductCategories()
    {
        return self::menu('navigation.categories', ProductCategory::orderBy('title'));
    }

    /** Маршруты, которые отдают системную страницу из раздела «Страницы». */
    public const PAGE_ROUTES = [
        'about' => 'about', 'contacts' => 'contacts', 'equipment' => 'equipment', 'faq' => 'faq',
        'blog.index' => 'blog', 'portfolio.index' => 'portfolio', 'services.index' => 'services',
    ];

    /**
     * Ведёт ли маршрут на доступную посетителю страницу. Маршруты без системной страницы доступны всегда.
     */
    public static function routeAvailable(string $route): bool
    {
        $slug = self::PAGE_ROUTES[$route] ?? null;

        return $slug === null || self::pageVisible($slug);
    }

    public static function pageVisible(string $slug): bool
    {
        return self::menu('navigation.pages', Page::whereIn('slug', array_values(self::PAGE_ROUTES)))
            ->contains('slug', $slug);
    }

    private static function menu(string $key, Builder $query)
    {
        // Храним расписание вместе с пунктами, чтобы не ждать истечения кэша после публикации.
        $items = Cache::remember($key, 3600, fn () => $query->withoutGlobalScope('publication')
            ->editorialStatus('published')->where('active', true)
            ->get(['id', 'title', 'slug', 'published_at']));
        $now = now()->toDateTimeString();

        return $items->filter(fn ($item) => $item->getRawOriginal('published_at') === null
            || $item->getRawOriginal('published_at') <= $now)->values();
    }

    /**
     * Очистить кэш навигации
     */
    public static function clearCache()
    {
        Cache::forget('navigation.services');
        Cache::forget('navigation.categories');
        Cache::forget('navigation.pages');
    }
}
