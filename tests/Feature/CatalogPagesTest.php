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

    public function test_inactive_filter_values_are_hidden_on_all_catalog_levels(): void
    {
        $product = $this->product();
        $category = ProductCategory::where('slug', 'stands')->sole();
        $group = \App\Models\ProductCategoryFilter::forceCreate(['category_id' => $category->id, 'title' => 'Материал', 'code' => 'material', 'type' => 'checkbox', 'active' => true, 'sort' => 1]);
        $value = fn (string $title, bool $active, int $sort) => \App\Models\ProductCategoryFilterValue::forceCreate(['filter_id' => $group->id, 'value' => $title, 'active' => $active, 'sort' => $sort]);
        $visible = $value('Видимое', true, 2);
        $hidden = $value('Скрытое', false, 1);
        $product->filterValues()->attach([$visible->id, $hidden->id]);
        $urls = ['/catalog', '/catalog/stands', '/catalog/stands/'.$product->slug];

        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertSee('Видимое')->assertDontSee('Скрытое');
        }
        $group->forceFill(['active' => false])->save();
        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertDontSee('Видимое')->assertDontSee('Скрытое');
        }
        $group->forceFill(['active' => true])->save();
        $hidden->forceFill(['active' => true])->save();
        $this->get($urls[2])->assertSeeInOrder(['Скрытое', 'Видимое']);
        // Связь товара в панели не меняется.
        $this->assertSame(2, $product->filterValues()->count());
    }

    public function test_filter_type_from_admin_controls_the_catalog_input(): void
    {
        $first = $this->product(['title' => 'Первый']);
        $second = $this->product(['title' => 'Второй']);
        $category = ProductCategory::where('slug', 'stands')->sole();
        $groups = [];
        foreach (['checkbox' => 'Материал', 'radio' => 'Размер', 'select' => 'Цвет'] as $type => $title) {
            $group = \App\Models\ProductCategoryFilter::forceCreate(['category_id' => $category->id, 'title' => $title, 'code' => $type, 'type' => $type, 'active' => true]);
            $a = \App\Models\ProductCategoryFilterValue::forceCreate(['filter_id' => $group->id, 'value' => "$title А", 'active' => true, 'sort' => 1]);
            $b = \App\Models\ProductCategoryFilterValue::forceCreate(['filter_id' => $group->id, 'value' => "$title Б", 'active' => true, 'sort' => 2]);
            $first->filterValues()->attach($a);
            $second->filterValues()->attach($b);
            $groups[$type] = [$a->id, $b->id];
        }

        $html = \Illuminate\Support\Str::betweenFirst($this->get('/catalog/stands')->assertOk()->getContent(), '<form id="filter-form"', '</form>');
        $this->assertSame(2, substr_count($html, 'type="checkbox"'));
        $this->assertSame(3, substr_count($html, 'type="radio"'));
        $this->assertStringContainsString('role="radiogroup"', $html);
        $this->assertSame(1, substr_count($html, '<select class="filter-select" name="filters[select][]"'));

        $total = fn (string $query) => $this->get('/catalog/stands?'.$query)->assertOk()->viewData('products')->total();
        [$a, $b] = $groups['radio'];
        $this->assertSame(1, $total("filters[radio][]=$a"));
        $this->assertSame(0, $total("filters[radio][]=$a&filters[radio][]=$b"));
        $this->get("/catalog/stands?filters[radio][]=$a&filters[radio][]=$b")->assertViewHas('invalid', true);
        $this->assertSame(2, $total('filters[radio][]=&filters[select][]='));
        $this->get('/catalog/stands?filters[radio][]=')->assertViewHas('invalid', false);
        [$a, $b] = $groups['select'];
        $this->assertSame(1, $total("filters[select][]=$b"));
        $this->get("/catalog/stands?filters[select][]=$b")->assertSee('value="'.$b.'" selected', false);
        $this->assertSame(0, $total("filters[select][]=$a&filters[select][]=$b"));
        // Флажки по-прежнему допускают несколько значений.
        [$a, $b] = $groups['checkbox'];
        $this->assertSame(2, $total("filters[checkbox][]=$a&filters[checkbox][]=$b"));
    }

    public function test_faq_uses_buttons_and_renders_answers_safely(): void
    {
        \App\Models\Page::forceCreate(['title' => 'FAQ', 'slug' => 'faq']);
        $category = \App\Models\FaqCategory::forceCreate(['title' => 'Заказ', 'slug' => 'order', 'excerpt' => 'arrow']);
        $plain = $category->questions()->forceCreate(['title' => 'Сроки', 'excerpt' => "Первая строка\nВторая <строка> & знак"]);
        $category->questions()->forceCreate(['title' => 'Оплата', 'excerpt' => '<p onclick="x()">Оплата <strong>по счёту</strong> <a href="javascript:alert(1)">тут</a> <a href="https://example.test">там</a></p><script>alert(1)</script>']);

        $html = \Illuminate\Support\Str::betweenFirst($this->get('/faq')->assertOk()->getContent(), 'id="faqNavList"', '</section>');
        $this->assertSame(2, substr_count($html, '<button type="button" class="faq-q"'));
        $this->assertStringContainsString('aria-expanded="false" aria-controls="faq-a-'.$plain->id.'"', $html);
        $this->assertStringContainsString('role="region" aria-labelledby="faq-q-'.$plain->id.'"', $html);
        $this->assertStringContainsString('<a class="faq-nav__item" href="#order" data-faq-nav>', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringContainsString('Первая строка<br>'."\n".'Вторая &lt;строка&gt; &amp; знак', $html);
        $this->assertStringContainsString('<p>Оплата <strong>по счёту</strong> тут <a href="https://example.test" rel="noopener noreferrer">там</a></p>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
    }

    public function test_price_unit_reaches_listing_and_card(): void
    {
        $unit = $this->product(['title' => 'С единицей', 'price_from' => 1500, 'price_unit' => 'м²']);
        $fraction = $this->product(['title' => 'Дробная', 'price_from' => 99.5]);
        $free = $this->product(['title' => 'Без цены', 'price_from' => null]);

        $this->get('/catalog/stands')->assertOk()
            ->assertSee('1 500&nbsp;₽&nbsp;/&nbsp;м²', false)
            ->assertSee('99,50&nbsp;₽', false)
            ->assertSee('Цена по запросу');
        $this->show($unit)->assertSee('1 500&nbsp;₽&nbsp;/&nbsp;м²', false);
        // Похожие товары на той же странице показывают свои единицы, поэтому сверяется блок цены.
        $this->show($fraction)->assertSee('<span class="product-info__price-val">99,50&nbsp;₽</span>', false);
        $this->show($free)->assertDontSee('class="product-info__price-val"', false);
    }

    public function test_force_delete_keeps_attachments_used_by_other_records(): void
    {
        $shared = $this->file('shared');
        $own = $this->file('own');
        $first = $this->product(['preview_id' => $shared, 'detail_id' => $own]);
        $second = $this->product(['preview_id' => $shared]);
        $first->attachments()->attach($own);

        // Откат транзакции сохраняет и вложения, и файлы.
        try {
            DB::transaction(function () use ($first) {
                $first->forceDelete();
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {
        }
        $this->assertDatabaseHas('attachments', ['id' => $own]);
        Storage::disk('public')->assertExists('test/own.png');

        Product::withoutGlobalScopes()->findOrFail($first->id)->forceDelete();
        $this->assertDatabaseMissing('attachments', ['id' => $own]);
        Storage::disk('public')->assertMissing('test/own.png');
        $this->assertDatabaseHas('attachments', ['id' => $shared]);
        Storage::disk('public')->assertExists('test/shared.png');
        $this->assertSame($shared, (int) $second->refresh()->preview_id);

        // Изображение из настроек сайта тоже не удаляется.
        \App\Models\Setting::forceCreate(['key' => 'logo_test', 'value' => (string) $shared, 'type' => 'image']);
        $second->forceDelete();
        $this->assertDatabaseHas('attachments', ['id' => $shared]);
        \App\Models\Setting::where('key', 'logo_test')->delete();
        $third = $this->product(['preview_id' => $shared]);
        $third->forceDelete();
        $this->assertDatabaseMissing('attachments', ['id' => $shared]);
        Storage::disk('public')->assertMissing('test/shared.png');
    }

    public function test_service_works_and_contact_documents_are_prepared_before_render(): void
    {
        $service = \App\Models\Service::forceCreate(['title' => 'Монтаж', 'slug' => 'montazh']);
        foreach (range(1, 4) as $i) {
            $work = \App\Models\Portfolio::forceCreate(['title' => "Работа $i", 'slug' => "work-$i", 'sort' => $i,
                'preview_id' => $i === 1 ? $this->file("work$i") : null]);
            $work->services()->attach($service);
        }
        $queries = 0;
        DB::listen(function ($query) use (&$queries) {
            if (str_contains($query->sql, 'from "attachments"')) {
                $queries++;
            }
        });
        $html = $this->get('/services/montazh')->assertOk()->assertSee('Работа 1')->assertSee('/test/work1.png', false)->getContent();
        $this->assertLessThanOrEqual(2, $queries, 'превью работ загружаются одним запросом');
        $this->assertStringNotContainsString('src="" alt="Работа', $html);

        \App\Models\Page::forceCreate(['title' => 'Контакты', 'slug' => 'contacts']);
        \App\Models\Setting::set('company_requisites_file', (string) $this->file('requisites'));
        \App\Models\Setting::set('company_card_file', '999999');
        \App\Models\Setting::set('company_inn', '6300000000');
        $this->get('/contacts')->assertOk()->assertSee('/test/requisites.png', false)
            ->assertSee('Скачать реквизиты (.pdf)')->assertDontSee('Скачать карточку компании (.vcf)');
    }

    public function test_catalog_index_query_count_does_not_grow_with_categories(): void
    {
        $count = function (): int {
            $queries = 0;
            \Illuminate\Support\Facades\DB::listen(function ($query) use (&$queries) {
                if (str_contains($query->sql, 'product_category_filter')) {
                    $queries++;
                }
            });
            $this->get('/catalog')->assertOk();

            return $queries;
        };
        $add = function (int $n) {
            foreach (range(1, $n) as $i) {
                $category = ProductCategory::forceCreate(['title' => 'Категория '.$i, 'slug' => 'c'.ProductCategory::count()]);
                $group = \App\Models\ProductCategoryFilter::forceCreate(['category_id' => $category->id, 'title' => 'Группа', 'code' => 'g', 'type' => 'checkbox', 'active' => true]);
                \App\Models\ProductCategoryFilterValue::forceCreate(['filter_id' => $group->id, 'value' => 'Вариант '.$i, 'active' => true]);
            }
        };
        $add(1);
        $this->get('/catalog');
        $one = $count();
        $add(9);
        $this->get('/catalog');
        $ten = $count();
        $this->assertLessThanOrEqual(2, $one);
        $this->assertSame($one, $ten);
        $this->get('/catalog')->assertSee('Вариант 9');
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
