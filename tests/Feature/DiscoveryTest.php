<?php

namespace Tests\Feature;

use App\Helpers\NavigationHelper;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\FaqCategory;
use App\Models\Page;
use App\Models\Portfolio;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_catalog_matches_alternatives_intersections_prices_and_visible_records(): void
    {
        $category = ProductCategory::forceCreate(['title' => 'Продукция', 'slug' => 'test']);
        $other = ProductCategory::forceCreate(['title' => 'Ещё', 'slug' => 'other']);
        $material = $category->filters()->create(['code' => 'material', 'title' => 'Материал']);
        $color = $category->filters()->create(['code' => 'color', 'title' => 'Цвет']);
        $wood = $material->values()->create(['value' => 'Бук']);
        $metal = $material->values()->create(['value' => 'Сталь']);
        $red = $color->values()->create(['value' => 'Красный']);
        $hidden = $color->values()->create(['value' => 'Скрытый', 'active' => false]);
        $first = Product::forceCreate(['title' => 'Первый стенд', 'category_id' => $category->id, 'price_from' => 700]);
        $second = Product::forceCreate(['title' => 'Второй стенд', 'category_id' => $category->id, 'price_from' => 600]);
        $first->filterValues()->attach([$wood->id, $red->id]);
        $second->filterValues()->attach([$metal->id, $hidden->id]);
        Product::forceCreate(['title' => 'Недоступный', 'category_id' => $category->id, 'active' => false])
            ->filterValues()->attach($wood);
        Product::forceCreate(['title' => 'Чужая категория', 'category_id' => $other->id])
            ->filterValues()->attach($wood);
        $project = Portfolio::forceCreate(['title' => 'Наш пример']);
        $project->products()->attach($first);
        Portfolio::forceCreate(['title' => 'Чужой пример']);
        $url = '/catalog/test';
        $this->get($url.'?sort=price')->assertOk()->assertSeeInOrder(['Второй стенд', 'Первый стенд'])
            ->assertSee('Наш пример')->assertDontSee('Чужой пример')->assertDontSee('Скрытый');
        $this->get($url.'?filters[material][]='.$wood->id)->assertOk()
            ->assertSee('Первый стенд')->assertDontSee('Второй стенд')
            ->assertViewHas('counts', fn ($counts) => $counts[$wood->id] === 1 && $counts[$metal->id] === 1);
        $both = '?filters[material][]='.$wood->id.'&filters[material][]='.$metal->id;
        $this->get($url.$both)->assertViewHas('products', fn ($items) => $items->total() === 2);
        $this->get($url.$both.'&filters[color][]='.$red->id)->assertViewHas('products', fn ($items) => $items->total() === 1);
        $this->get($url.'?min_price=600&max_price=600')->assertSee('Второй стенд')->assertDontSee('Первый стенд');
        foreach (['min_price=9&max_price=1', 'filters[material][]='.$red->id, 'filters[color][]='.$hidden->id, 'filters=wrong'] as $invalid) {
            $this->get($url.'?'.$invalid)->assertOk()->assertViewHas('invalid', true)
                ->assertViewHas('products', fn ($items) => $items->total() === 0);
        }
        $this->get('/catalog/other/'.$first->slug)->assertNotFound();
    }

    public function test_search_limits_results_to_public_records_and_treats_special_characters_literally(): void
    {
        $category = ProductCategory::forceCreate(['title' => 'Категория', 'slug' => 'signs']);
        $product = Product::forceCreate(['title' => 'Вывеска 100%', 'category_id' => $category->id]);
        $hidden = ProductCategory::forceCreate(['title' => 'Отключено', 'active' => false]);
        Product::forceCreate(['title' => 'Вывеска скрытая', 'category_id' => $hidden->id]);
        Service::forceCreate(['title' => 'Монтаж', 'excerpt' => 'Вывеска на фасаде']);
        Service::forceCreate(['title' => 'Вывеска позже', 'published_at' => now()->addDay()]);
        Blog::forceCreate(['title' => 'Вывеска в блоге']);
        Portfolio::forceCreate(['title' => 'Вывеска в проекте']);
        $faq = FaqCategory::forceCreate(['title' => 'Вопросы']);
        $faq->questions()->forceCreate(['title' => 'Сколько стоит вывеска?']);
        \App\Models\Page::forceCreate(['title' => 'FAQ', 'slug' => 'faq']);
        $this->get('/search')->assertOk()->assertViewHas('results', null);
        $this->get('/search?q=ВЫВЕСКА')->assertOk()->assertViewHas('results', fn ($results) => $results->total() === 5)
            ->assertSee(route('catalog.show', ['signs', $product->slug]))->assertSee('Вывеска в блоге')
            ->assertDontSee('Вывеска скрытая')->assertDontSee('Вывеска позже');
        $this->get('/search?q=вывеска&type=service')->assertViewHas('results', fn ($results) => $results->total() === 1);
        $this->get('/search?q=%25')->assertViewHas('results', fn ($results) => $results->total() === 1);
        $this->get('/search?q=_____')->assertSee('Ничего не найдено');
        $this->get('/search?q=%3Cscript%3E')->assertDontSee('«<script>»', false);
    }

    public function test_scheduled_navigation_and_articles_follow_publication_time_without_duplicates(): void
    {
        $this->freezeSecond();
        $later = now()->addMinute();
        foreach ([Service::class, ProductCategory::class] as $model) {
            $model::forceCreate(['title' => 'По расписанию', 'published_at' => $later]);
            $model::forceCreate(['title' => 'Черновик', 'editorial_status' => 'draft']);
        }
        $this->assertCount(0, NavigationHelper::getProductCategories());
        $this->assertCount(0, NavigationHelper::getServices());
        Page::forceCreate(['title' => 'Блог', 'slug' => 'blog']);
        $topic = BlogCategory::forceCreate(['title' => 'Свет', 'slug' => 'light']);
        $current = Blog::forceCreate(['title' => 'Основная статья', 'category_id' => $topic->id, 'published_at' => now()->subDay()]);
        $similar = Blog::forceCreate(['title' => 'Похожая статья', 'category_id' => $topic->id, 'published_at' => now()]);
        $future = Blog::forceCreate(['title' => 'Новая статья', 'published_at' => $later]);
        Blog::forceCreate(['title' => 'Черновик статьи', 'editorial_status' => 'draft']);
        Blog::forceCreate(['title' => 'Без рубрики']);
        $this->get('/blog')->assertOk()->assertDontSee('Новая статья')->assertDontSee('Черновик статьи')
            ->assertViewHas('featuredArticle', fn ($blog) => $blog->is($current));
        $this->get('/blog/'.$future->slug)->assertNotFound();
        $this->travelTo($later);
        $this->assertCount(1, NavigationHelper::getProductCategories());
        $this->assertCount(1, NavigationHelper::getServices());
        $this->get('/blog/'.$future->slug)->assertOk();
        $this->get('/blog/'.$current->slug)->assertOk()
            ->assertViewHas('relatedArticles', fn ($items) => $items->first()->is($similar)
                && count(array_unique($items->modelKeys())) === 3 && ! $items->contains($current));
    }

    public function test_catalog_and_search_paginate_without_losing_filters(): void
    {
        $category = ProductCategory::forceCreate(['title' => 'Стенды', 'slug' => 'stands']);
        for ($i = 1; $i <= 14; $i++) {
            Product::forceCreate(['title' => 'Экспонат '.$i, 'category_id' => $category->id, 'price_from' => $i]);
        }
        $this->get('/catalog/stands?min_price=2&sort=price')->assertOk()->assertSee('min_price=2')
            ->assertViewHas('products', fn ($items) => $items->total() === 13 && count($items) === 12);
        $this->get('/catalog/stands?min_price=2&sort=price&page=2')->assertSee('Экспонат 14');
        $this->get('/search?q=экспонат&type=product&page=2')->assertOk()
            ->assertViewHas('results', fn ($items) => $items->total() === 14 && count($items) === 4);
    }

    public function test_hidden_system_pages_disappear_from_menu_and_search_until_published_again(): void
    {
        foreach (\App\Orchid\ContentSection::PAGE_SLUGS as $slug) {
            \App\Models\Page::forceCreate(['title' => 'Страница '.$slug, 'slug' => $slug]);
        }
        $faq = FaqCategory::forceCreate(['title' => 'Вопросы', 'slug' => 'faqui']);
        $faq->questions()->forceCreate(['title' => 'Сколько стоит вывеска?']);
        $routes = ['about' => 'about', 'contacts' => 'contacts', 'equipment' => 'equipment', 'faq' => 'faq',
            'blog' => 'blog.index', 'portfolio' => 'portfolio.index', 'services' => 'services.index'];

        foreach ($routes as $slug => $name) {
            $url = route($name);
            $page = \App\Models\Page::where('slug', $slug)->sole();
            $this->get($url)->assertOk();
            $this->assertStringContainsString('href="'.$url.'"', $this->get('/catalog')->getContent(), $slug);

            $page->forceFill(['editorial_status' => 'draft'])->save();
            $this->get($url)->assertNotFound();
            $this->assertStringNotContainsString('href="'.$url.'"', $this->get('/catalog')->getContent(), $slug);

            $page->forceFill(['editorial_status' => 'published'])->save();
            $this->get($url)->assertOk();
            $this->assertStringContainsString('href="'.$url.'"', $this->get('/catalog')->getContent(), $slug);
        }

        $this->get('/search?q=вывеска')->assertViewHas('results', fn ($results) => $results->total() === 1)->assertSee(route('faq').'#faqui');
        \App\Models\Page::where('slug', 'faq')->sole()->delete();
        $this->get('/search?q=вывеска')->assertViewHas('results', fn ($results) => $results->total() === 0)->assertDontSee('#faqui');
        $this->get('/search?q=вывеска&type=faq')->assertOk()->assertViewHas('type', '');
    }
}
