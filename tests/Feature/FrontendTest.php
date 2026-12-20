<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Page;
use App\Models\Portfolio;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_home_sections_links_and_navigation(): void
    {
        Setting::set('contact_email', 'office@example.test');
        foreach (\App\Orchid\ContentSection::PAGE_SLUGS as $slug) {
            Page::forceCreate(['title' => $slug, 'slug' => $slug]);
        }
        $category = ProductCategory::forceCreate(['title' => 'Буквы', 'slug' => 'letters']);
        $service = Service::forceCreate(['title' => 'Оклейка', 'slug' => 'wrapping']);
        $html = $this->get('/')->assertOk()
            ->assertSeeInOrder(['id="bridge1"', 'id="bridge2"', 'id="bridge3"', 'id="bridge4"',
                'id="products"', 'id="services"', 'id="equipment"', 'id="portfolio"', 'id="blog"',
                'id="lead"', 'id="contacts"'], false)
            ->assertSee('href="mailto:office@example.test"', false)
            ->assertSee('href="'.route('privacy').'"', false)
            ->assertDontSee('id="faq"', false)->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(4, substr_count($html, 'data-slide="'));
        $this->assertSame(5, substr_count($html, 'class="photo-grid"'));
        $main = str($html)->between('<main', '</main>')->toString();
        $this->assertStringContainsString(route('catalog.category', $category->slug), $main);
        $this->assertStringContainsString(route('services.show', $service->slug), $main);
        foreach (['<header', 'id="mobileMenu"', '<footer'] as $start) {
            $part = str($html)->after($start)->before($start === '<footer' ? '</footer>' : '</nav>')->toString();
            $this->assertStringContainsString('Продукция', $part);
            $this->assertStringContainsString('Услуги', $part);
            $this->assertLessThan(strpos($part, 'Услуги'), strpos($part, 'Продукция'));
        }
    }

    public function test_public_pages_offer_a_light_theme_and_a_dark_mode_switch(): void
    {
        foreach (['/', '/laser-cutting'] as $url) {
            $response = $this->get($url)->assertOk()
                ->assertSeeInOrder(['data-theme="light"', 'narrativ.theme', '</head>', 'class="theme-toggle"'], false)
                ->assertSee('aria-label="Тёмная тема"', false);
            $this->assertSame(1, substr_count($response->getContent(), 'class="theme-toggle"'));
        }

        $response->assertSee('Обсудим ваш проект?')->assertSee(route('contacts'));
    }

    public function test_catalog_image_links_to_product_and_project_has_no_sidebar(): void
    {
        $category = ProductCategory::forceCreate(['title' => 'Стенды', 'slug' => 'stands']);
        $product = Product::forceCreate(['title' => 'Мобильный стенд', 'slug' => 'mobile', 'category_id' => $category->id]);
        $url = route('catalog.show', [$category->slug, $product->slug]);
        $this->get(route('catalog.category', $category->slug))->assertOk()
            ->assertSeeInOrder(['<a href="'.$url.'"', 'class="product-card__image photo-frame"', '</a>'], false)
            ->assertDontSee('Быстрый просмотр')->assertDontSee('quickModal')->assertDontSee('openQuickView');
        $this->get($url)->assertOk()->assertSee($product->title);
        $project = Portfolio::forceCreate(['title' => 'Стенд на выставке', 'content' => 'Описание работы']);
        $project->products()->attach($product);
        $this->get(route('portfolio.show', $project->slug))->assertOk()->assertSee('Описание работы')
            ->assertSee($product->title)->assertDontSee('project-sidebar')->assertDontSee('Похожие проекты');
    }

    public function test_equipment_list_preserves_manufacturer_without_year(): void
    {
        Page::forceCreate(['slug' => 'equipment', 'title' => 'Оборудование']);
        Equipment::forceCreate(['title' => 'Лазер', 'category' => 'laser', 'manufacturer' => 'Производитель станка', 'year' => 1998]);
        $this->get('/equipment')->assertOk()->assertSee('equipment-card__image photo-frame')
            ->assertSee('Производитель станка')->assertDontSee('Год ввода')->assertDontSee('1998');
    }
}
