<?php

namespace App\Http\Controllers;

use App\Models\Advantage;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\FaqCategory;
use App\Models\Material;
use App\Models\Page;
use App\Models\Portfolio;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use App\Models\Slider;
use App\Models\Tag;
use App\Models\Technology;
use App\Services\CatalogListing;
use App\Services\SiteSearch;

class PageController extends Controller
{
    // Страницы
    public function about()
    {
        $page = Page::where('slug', 'about')->firstOrFail();
        $works = Portfolio::with('preview')->limit(5)->orderBy('sort')->get();
        $advantages = Advantage::orderBy('sort')->get();
        $stats = Slider::whereNotIn('id', setting('hero_slides', []) ?: [])->orderBy('sort')->get();
        $clients = Client::with('preview')->active()->get();
        $equipment = Equipment::with('preview')->limit(3)->get();

        return view('pages.about', compact('page', 'clients', 'equipment', 'stats', 'advantages', 'works'));
    }

    public function contacts()
    {
        $page = Page::where('slug', 'contacts')->firstOrFail();
        $keys = ['card' => setting('company_card_file'), 'requisites' => setting('company_requisites_file')];
        $files = \Orchid\Attachment\Models\Attachment::whereKey(array_filter(array_map('intval', $keys)))->get()->keyBy('id');
        $documents = array_filter(array_map(fn ($id) => $files->get((int) $id)?->url(), $keys));

        return view('pages.contacts', compact('page', 'documents'));
    }

    public function equipment()
    {
        $page = Page::where('slug', 'equipment')->firstOrFail();
        $equipment = Equipment::with('preview')->get();
        $materials = Material::get();
        $technologies = Technology::get();

        return view('pages.equipment', compact('page', 'equipment', 'materials', 'technologies'));
    }

    public function faq()
    {
        $page = Page::where('slug', 'faq')->firstOrFail();
        $categories = FaqCategory::with(['questions' => fn ($query) => $query->orderBy('sort')])->orderBy('sort')->get();

        return view('pages.faq', compact('page', 'categories'));
    }

    public function privacy()
    {
        return view('pages.privacy-policy');
    }

    public function request()
    {
        return view('pages.request');
    }

    public function search(SiteSearch $search)
    {
        return view('pages.search', $search->results(request()));
    }

    // Блог
    public function blogIndex()
    {
        $tags = Tag::all();
        $categories = BlogCategory::withCount('articles')->get();
        $articles = Blog::with(['preview', 'category', 'tags'])->latest('published_at')->orderByDesc('id')->get();
        $featuredArticle = $articles->sortBy('sort')->first();
        $page = Page::where('slug', 'blog')->firstOrFail();

        return view('pages.blog.index', compact('categories', 'tags', 'page', 'featuredArticle', 'articles'));
    }

    // app/Http/Controllers/PageController.php
    public function blogShow($slug)
    {
        // Загружаем статью со всеми необходимыми связями
        $article = Blog::where('slug', $slug)
            ->with(['category', 'tags', 'employee', 'preview', 'detail'])
            ->firstOrFail();

        // Увеличиваем счетчик просмотров
        $article->increment('views');

        // Сначала та же категория, затем последние публикации без повторов.
        $relatedArticles = Blog::with(['category', 'preview', 'tags'])
            ->whereKeyNot($article->id)
            ->orderByRaw('case when category_id = ? then 0 else 1 end', [$article->category_id])
            ->latest('published_at')->orderByDesc('id')->limit(3)->get();

        return view('pages.blog.show', compact('article', 'relatedArticles'));
    }

    // Каталог
    public function catalogIndex()
    {
        $categories = ProductCategory::with('preview')->withPublicFilters()->get();
        $portfolios = Portfolio::with('preview')->orderBy('sort')->orderBy('id')->limit(6)->get();

        return view('pages.catalog.index', compact('categories', 'portfolios'));
    }

    public function catalogCategory(ProductCategory $category)
    {
        $data = app(CatalogListing::class)->data($category, request());
        $data['portfolios'] = Portfolio::with('preview')
            ->whereHas('products', fn ($products) => $products->where('products.category_id', $category->id))
            ->orderBy('sort')->limit(6)->get();

        return view('pages.catalog.category', $data);
    }

    public function catalogShow(ProductCategory $category, Product $product)
    {
        abort_unless((int) $product->category_id === (int) $category->id, 404);
        $product->load(['filterValues' => fn ($values) => $values->publicFor($category->id)]);
        $portfolios = $product->portfolios()->with('preview')->get();

        return view('pages.catalog.show', compact('category', 'product', 'portfolios'));
    }

    // Портфолио
    public function portfolioIndex()
    {

        $page = Page::where('slug', 'portfolio')->firstOrFail();
        $works = Portfolio::with('services', 'products', 'preview', 'detail')->get();
        $allServices = $works->flatMap(function ($work) {
            return $work->services;
        })->unique('id');

        // Собираем все уникальные продукты из всех работ
        $allProducts = $works->flatMap(function ($work) {
            return $work->products;
        })->unique('id');

        return view('pages.portfolio.index', compact('page', 'works', 'allServices', 'allProducts'));
    }

    public function portfolioShow(Portfolio $project)
    {
        $project->loadMissing(['preview', 'attachments', 'services', 'products']);

        return view('pages.portfolio.show', compact('project'));
    }

    // Услуги
    public function servicesIndex()
    {
        $page = Page::where('slug', 'services')->firstOrFail();
        $services = Service::with('preview')->get();

        return view('pages.services.index', compact('page', 'services'));
    }

    public function servicesShow(Service $service)
    {
        $services = Service::with('preview')->get();
        $works = $service->portfolios()->with('preview')->limit(3)->get();

        return view('pages.services.show', compact('service', 'services', 'works'));
    }

    // Лендинги
    public function landingLaser()
    {
        return view('pages.landing.laser-cutting');
    }
}
