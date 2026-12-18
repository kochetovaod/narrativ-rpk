<?php

namespace App\Http\Controllers;

use App\Orchid\ContentSection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ContentPreviewController extends Controller
{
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
        $view = match ($section->name) {
            'services' => $pages->servicesShow($record),
            'products' => $record->category ? $pages->catalogShow($record->category, $record) : $fallback(),
            'product-categories' => $pages->catalogCategory($record),
            'portfolio' => $pages->portfolioShow($record),
            'blogs' => view('pages.blog.show', ['article' => $record, 'relatedArticles' => collect()]),
            'pages' => match ($record->slug) {
                'about' => $pages->about(), 'contacts' => $pages->contacts(), 'equipment' => $pages->equipment(),
                'blog' => $pages->blogIndex(), 'faq' => $pages->faq(), 'services' => $pages->servicesIndex(),
                'portfolio' => $pages->portfolioIndex(), default => $fallback(),
            },
            default => $fallback(),
        };

        return response()->view($view->name(), $view->getData())->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }
}
