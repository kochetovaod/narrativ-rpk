<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function file(string $name, bool $onDisk = true): int
    {
        if ($onDisk) {
            Storage::disk('public')->put("test/$name.png", 'png');
        }

        return DB::table('attachments')->insertGetId([
            'mime' => 'image/png', 'name' => $name, 'original_name' => "$name.png", 'extension' => 'png',
            'path' => 'test/', 'disk' => 'public', 'hash' => sha1($name), 'sort' => DB::table('attachments')->count(),
        ]);
    }

    private function product(array $attributes = []): Product
    {
        $category = ProductCategory::where('slug', 'stands')->first() ?? ProductCategory::forceCreate(['title' => 'Стенды', 'slug' => 'stands']);

        return Product::forceCreate($attributes + ['title' => 'Стенд', 'slug' => 'stand-'.Product::count(), 'category_id' => $category->id]);
    }

    private function show(Product $product)
    {
        return $this->get(route('catalog.show', ['stands', $product->slug]))->assertOk();
    }

    public function test_every_public_page_has_exactly_one_non_empty_title(): void
    {
        foreach (\App\Orchid\ContentSection::PAGE_SLUGS as $slug) {
            \App\Models\Page::forceCreate(['title' => 'Страница '.$slug, 'slug' => $slug]);
        }
        $product = $this->product();
        $service = \App\Models\Service::forceCreate(['title' => 'Услуга', 'slug' => 'usluga']);
        $service->seo()->updateOrCreate([], ['title' => 'SEO услуги']);
        $project = \App\Models\Portfolio::forceCreate(['title' => 'Проект', 'slug' => 'proekt']);
        $article = \App\Models\Blog::forceCreate(['title' => 'Статья', 'slug' => 'statya', 'published_at' => now()->subDay()]);

        $urls = ['/', '/catalog', '/catalog/stands', '/catalog/stands/'.$product->slug, '/request', '/privacy', '/laser-cutting',
            '/about', '/contacts', '/equipment', '/faq', '/search?q=стенд', '/blog', '/blog/'.$article->slug,
            '/portfolio', '/portfolio/'.$project->slug, '/services', '/services/'.$service->slug];
        foreach ($urls as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('~<title>([^<]*\S[^<]*)</title>~u', $html), $url);
            $this->assertSame(1, substr_count($html, '<title'), $url);
            $this->assertStringNotContainsString('Over 9000', $html, $url);
        }
        $this->get('/catalog')->assertSee('<title>Каталог рекламных решений — Нарратив</title>', false);
        $this->get('/services/usluga')->assertSee('<title>SEO услуги</title>', false);
    }

    public function test_product_image_falls_back_to_the_first_existing_file(): void
    {
        $empty = $this->product();
        $this->show($empty)->assertDontSee('src="" alt="Стенд', false)->assertSee('class="product-gallery__placeholder"', false)
            ->assertDontSee('class="product-gallery__thumbs"', false);

        $preview = $this->file('preview');
        $missing = $this->file('missing', false);
        $withPreview = $this->product(['preview_id' => $preview, 'detail_id' => $missing, 'preview_alt' => 'Превью']);
        $this->show($withPreview)->assertDontSee('src="" alt="Стенд', false)
            ->assertSee('/test/preview.png" alt="Превью" id="galleryMain"', false)
            ->assertDontSee('class="product-gallery__placeholder"', false)->assertDontSee('class="product-gallery__thumbs"', false);

        // Галерея без основного фото: первое вложение становится основным, остальные — миниатюрами.
        $gallery = $this->product();
        foreach (range(1, 7) as $i) {
            $gallery->attachments()->attach($this->file("g$i"));
        }
        $gallery->attachments()->attach($this->file('gone', false));
        $html = $this->show($gallery)->assertSee('/test/g1.png" alt="Стенд" id="galleryMain"', false)->getContent();
        $this->assertSame(5, substr_count($html, 'class="gallery-thumb'));
        $this->assertStringNotContainsString('gone.png', $html);
        $this->assertStringContainsString('aria-pressed="true"', $html);

        $category = ProductCategory::where('slug', 'stands')->sole();
        $this->get(route('catalog.index'))->assertOk()->assertDontSee('src="" alt="Стенд', false);
        $category->forceFill(['preview_id' => $this->file('cat')])->save();
        $this->get(route('catalog.index'))->assertOk()->assertSee('/test/cat.png', false)->assertDontSee('src="" alt="Стенд', false);
    }
}
