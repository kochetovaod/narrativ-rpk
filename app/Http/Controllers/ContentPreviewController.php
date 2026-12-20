<?php

namespace App\Http\Controllers;

use App\Orchid\ContentSection;
use App\Traits\EditorialContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Предпросмотр записи так, как её увидит посетитель. Страница собирается под публичным
 * именем маршрута (локальные подписи и строки интерфейса совпадают с сайтом), остальные
 * списки и связи ограничены опубликованными записями, исключение — только выбранная запись.
 */
class ContentPreviewController extends Controller
{
    private const PAGE_ROUTES = [
        'about' => 'about', 'contacts' => 'contacts', 'equipment' => 'equipment', 'blog' => 'blog.index',
        'faq' => 'faq', 'services' => 'services.index', 'portfolio' => 'portfolio.index',
    ];

    public function __invoke(Request $request, PageController $pages): Response
    {
        $section = ContentSection::current();
        $rights = [$section->route('edit')];
        if ($section->name === 'knowledge') {
            $rights[] = $section->route('view');
        }
        abort_unless($request->user()?->hasAnyAccess($rights), 403);
        $record = $section->record();
        $fallback = fn () => view('platform.preview', ['record' => $record, 'section' => $section]);
        $public = match ($section->name) {
            'services' => 'services.show',
            'products' => $record->category ? 'catalog.show' : null,
            'product-categories' => 'catalog.category',
            'portfolio' => 'portfolio.show',
            'blogs' => 'blog.show',
            'pages' => self::PAGE_ROUTES[$record->slug] ?? null,
            default => null,
        };
        if ($public === null) {
            return $this->respond($fallback());
        }

        $route = $request->route();
        $action = $route->getAction();
        $route->setAction(['as' => $public] + $action);
        $allowed = in_array(EditorialContent::class, class_uses_recursive($record), true);
        if ($allowed) {
            $record::allowPreviewOf($record);
        }
        try {
            $view = match ($section->name) {
                'services' => $pages->servicesShow($record),
                'products' => $pages->catalogShow($record->category, $record),
                'product-categories' => $pages->catalogCategory($record),
                'portfolio' => $pages->portfolioShow($record),
                'blogs' => view('pages.blog.show', ['article' => $record, 'relatedArticles' => collect()]),
                'pages' => match ($record->slug) {
                    'about' => $pages->about(), 'contacts' => $pages->contacts(), 'equipment' => $pages->equipment(),
                    'blog' => $pages->blogIndex(), 'faq' => $pages->faq(), 'services' => $pages->servicesIndex(),
                    'portfolio' => $pages->portfolioIndex(),
                },
            };

            return $this->respond($view);
        } finally {
            $route->setAction($action);
            if ($allowed) {
                $record::allowPreviewOf(null);
            }
        }
    }

    private function respond($view): Response
    {
        return response()->view($view->name(), $view->getData())->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }
}
