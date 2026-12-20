<?php

namespace App\Orchid;

use App\Models\Advantage;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\FAQ;
use App\Models\FaqCategory;
use App\Models\Material;
use App\Models\Page;
use App\Models\Portfolio;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductCategoryFilter;
use App\Models\ProductCategoryFilterValue;
use App\Models\Service;
use App\Models\Slider;
use App\Models\Tag;
use App\Models\Technology;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

final readonly class ContentSection
{
    // Имя маршрута, модель, ключ формы и подпись. У портфолио сохраняем параметр URL {work}.
    public const ALL = [
        'knowledge' => [\App\Models\KnowledgeArticle::class, 'article', 'База знаний'],
        'services' => [Service::class, 'service', 'Услуги'],
        'product-categories' => [ProductCategory::class, 'category', 'Категории продукции'],
        'products' => [Product::class, 'product', 'Товары'],
        'product-filters' => [ProductCategoryFilter::class, 'filterItem', 'Фильтры категорий'],
        'filter-values' => [ProductCategoryFilterValue::class, 'filterValue', 'Значения фильтров'],
        'portfolio' => [Portfolio::class, 'portfolio', 'Портфолио'],
        'clients' => [Client::class, 'client', 'Клиенты'],
        'blogs' => [Blog::class, 'blog', 'Статьи'],
        'blog-categories' => [BlogCategory::class, 'blogCategory', 'Рубрики блога'],
        'tags' => [Tag::class, 'tag', 'Теги'],
        'employees' => [Employee::class, 'employee', 'Сотрудники'],
        'equipment' => [Equipment::class, 'equipment', 'Оборудование'],
        'materials' => [Material::class, 'material', 'Материалы'],
        'technologies' => [Technology::class, 'technology', 'Технологии'],
        'pages' => [Page::class, 'page', 'Страницы'],
        'advantages' => [Advantage::class, 'advantage', 'Преимущества'],
        'sliders' => [Slider::class, 'slider', 'Слайды и показатели'],
        'faq-categories' => [FaqCategory::class, 'faqCategory', 'Темы вопросов'],
        'faqs' => [FAQ::class, 'faq', 'Вопросы и ответы'],
    ];

    public const STATUSES = ['draft' => 'Черновик', 'approved' => 'Согласовано', 'published' => 'Опубликовано'];

    public const PAGE_SLUGS = ['about', 'equipment', 'contacts', 'faq', 'blog', 'portfolio', 'services'];

    public string $model;

    public string $key;

    public string $title;

    public function __construct(public string $name)
    {
        [$this->model, $this->key, $this->title] = self::ALL[$name];
    }

    public static function current(): self
    {
        return new self(explode('.', request()->route()->getName())[1]);
    }

    public function parameter(): string
    {
        return $this->name === 'portfolio' ? 'work' : $this->key;
    }

    public function record(): Model
    {
        $id = request()->route()->originalParameter($this->parameter());

        return $id === null ? new $this->model : $this->model::findOrFail($id);
    }

    public function route(string $action): string
    {
        return "platform.{$this->name}.$action";
    }

    public function hasMedia(): bool
    {
        return method_exists($this->model, 'preview');
    }

    public function hasSeo(): bool
    {
        return method_exists($this->model, 'seo');
    }

    public function hasSort(): bool
    {
        return ! in_array($this->name, ['tags', 'blog-categories', 'knowledge'], true);
    }

    public function labelField(): string
    {
        return $this->name === 'filter-values' ? 'value' : 'title';
    }

    public function relations(): array
    {
        return match ($this->name) {
            'products' => ['filterValues' => ProductCategoryFilterValue::class],
            'portfolio' => ['services' => Service::class, 'products' => Product::class],
            'blogs' => ['tags' => Tag::class],
            default => [],
        };
    }

    public function parent(): ?array
    {
        return match ($this->name) {
            'products','product-filters' => ['category_id', ProductCategory::class, 'Категория продукции'],
            'filter-values' => ['filter_id', ProductCategoryFilter::class, 'Фильтр'],
            'blogs' => ['category_id', BlogCategory::class, 'Рубрика'],
            'faqs' => ['category_id', FaqCategory::class, 'Тема'],
            default => null,
        };
    }

    public function delete(Model $record): void
    {
        abort_unless(auth()->user()->hasAccess($this->route('delete')), 403);
        abort_unless($record->exists, 404);

        $used = match ($this->name) {
            'pages' => in_array($record->slug, self::PAGE_SLUGS, true),
            'product-categories' => $record->products()->exists() || $record->filters()->exists(),
            'product-filters' => $record->values()->exists(),
            'filter-values' => $record->products()->exists(),
            'blog-categories' => $record->articles()->exists(),
            'faq-categories' => $record->questions()->exists(),
            'employees' => $record->blogs()->exists(),
            default => false,
        };
        if ($used) {
            throw ValidationException::withMessages(['record' => 'Запись используется на сайте. Сначала перенесите связанные данные.']);
        }

        // Не удаляем файлы и SEO при мягком удалении.
        $record->delete();
        $this->refreshMenu();
    }

    public function refreshMenu(): void
    {
        if (in_array($this->name, ['services', 'product-categories', 'pages'], true)) {
            \App\Helpers\NavigationHelper::clearCache();
        }
    }
}
