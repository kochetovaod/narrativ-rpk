<?php

namespace App\Orchid\Layouts;

use App\Enums\EquipmentCategory;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Product;
use App\Models\ProductCategoryFilter;
use App\Models\ProductCategoryFilterValue;
use App\Models\Service;
use App\Models\Tag;
use App\Orchid\ContentSection;
use Orchid\Screen\Fields\CheckBox;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\Matrix;
use Orchid\Screen\Fields\Select;
use Orchid\Screen\Fields\TextArea;
use Orchid\Screen\Layouts\Rows;

class ContentFields extends Rows
{
    public function __construct(private ContentSection $section) {}

    protected function fields(): array
    {
        $section = $this->section;
        $key = $section->key;
        $fields = [];
        if ($parent = $section->parent()) {
            [$column, $class, $label] = $parent;
            $options = $class === ProductCategoryFilter::class
                ? $class::with('category')->get()->mapWithKeys(fn ($row) => [$row->id => $row->category?->title.' / '.$row->title])
                : $class::orderBy('title')->pluck('title', 'id');
            $fields[] = Select::make("$key.$column")->title($label)->options($options->all())->empty('Выберите из списка')->required();
        }
        if (! $section->hasMedia()) {
            $fields[] = Input::make("$key.".$section->labelField())->title($section->name === 'filter-values' ? 'Значение' : 'Название')->required();
            if (! $section->hasSort() && $section->name !== 'knowledge') {
                $fields[] = Input::make("$key.slug")->title('URL (slug)')->placeholder('По названию');
            } elseif ($section->hasSort()) {
                $fields[] = Input::make("$key.sort")->title('Порядок')->type('number');
                $fields[] = CheckBox::make("$key.active")->title('Активность')->sendTrueOrFalse();
            }
        }
        if (in_array($section->name, ['services', 'products'], true)) {
            $fields[] = Input::make("$key.price_from")->title('Цена от, ₽')->type('number')->min(0)->step('0.01');
        }
        switch ($section->name) {
            case 'knowledge':
                $fields[] = Select::make('article.topic')->title('Раздел')->options(\App\Models\KnowledgeArticle::TOPICS)->required();
                $fields[] = TextArea::make('article.content')->title('Материал')->rows(20)->required();
                break;
            case 'product-filters':
                $fields[] = Input::make("$key.code")->title('Код фильтра')->placeholder('material')->required();
                $fields[] = Select::make("$key.type")->title('Тип')->options([
                    'checkbox' => 'Флажки', 'radio' => 'Один вариант', 'select' => 'Выпадающий список',
                ]);
                break;
            case 'products':
                $fields[] = Input::make('product.price_unit')->title('Единица цены')->placeholder('шт., м²')->help('Существующая база допускает только уникальные значения. Поле можно оставить пустым.');
                $values = ProductCategoryFilterValue::with('filter.category')->orderBy('sort')->get()
                    ->mapWithKeys(fn ($v) => [$v->id => $v->filter?->category?->title.' / '.$v->filter?->title.' / '.$v->value]);
                $fields[] = Select::make('product.filterValues.')->multiple()->options($values->all())->title('Значения фильтров')
                    ->help('Выберите значения из категории этого товара.');
                break;
            case 'services':
                $fields[] = Input::make('service.guarantee')->title('Гарантия');
                $fields[] = Matrix::make('service.process_steps')->title('Этапы работы')
                    ->columns(['Этап' => 'key', 'Описание' => 'value']);
                break;
            case 'equipment':
                $fields[] = Select::make('equipment.category')->title('Категория')->options(EquipmentCategory::options())->required();
                $fields[] = Input::make('equipment.manufacturer')->title('Производитель');
                $fields[] = Input::make('equipment.year')->title('Год ввода')->type('number');
                break;
            case 'portfolio':
                $fields[] = Select::make('portfolio.client_id')->title('Клиент')->fromModel(Client::class, 'title')->empty('Без клиента');
                $fields[] = Select::make('portfolio.services.')->title('Услуги')->multiple()->options(Service::orderBy('title')->pluck('title', 'id')->all());
                $fields[] = Select::make('portfolio.products.')->title('Продукция')->multiple()->options(Product::orderBy('title')->pluck('title', 'id')->all());
                $fields[] = Input::make('portfolio.completed_at')->title('Дата выполнения')->type('date');
                $fields[] = Input::make('portfolio.budget')->title('Бюджет, ₽')->type('number')->min(0)->step('0.01');
                $fields[] = Input::make('portfolio.city')->title('Город');
                $fields[] = Input::make('portfolio.address')->title('Адрес');
                break;
            case 'blogs':
                $fields[] = Select::make('blog.author_id')->title('Автор')->fromModel(Employee::class, 'title')->empty('Без автора');
                $fields[] = Select::make('blog.tags.')->title('Теги')->multiple()->options(Tag::orderBy('title')->pluck('title', 'id')->all());
                foreach (['time_read' => 'Время чтения, мин', 'likes' => 'Отметки «Нравится»'] as $name => $label) {
                    $fields[] = Input::make("blog.$name")->title($label)->type('number')->min(0);
                }
                // Счётчик ведёт публичная страница атомарным увеличением. Форма его только показывает.
                $fields[] = Input::make('blog.views')->title('Просмотры')->type('number')->readonly()->disabled()
                    ->help('Считается автоматически при открытии статьи на сайте.');
                break;
        }

        if ($section->hasMedia()) {
            $fields[] = Matrix::make("$key.info_blocks")->title('Информационные блоки')
                ->columns(['Заголовок' => 'key', 'Текст' => 'value'])
                ->help('Например, конструкция, преимущества или применение.');
            $fields[] = Input::make('full_form')->type('hidden')->value('1');
            $fields[] = match ($section->name) {
                'materials','technologies' => Matrix::make("$key.properties")->title('Применение')->columns(['Подпись' => 'value']),
                'services','equipment','pages','products','portfolio' => Matrix::make("$key.properties")->title('Характеристики')
                    ->columns(['Название' => 'key', 'Значение' => 'value']),
                default => TextArea::make("$key.properties")->title('Дополнительные данные (JSON)')->rows(3)
                    ->help('Необязательное поле. Сохраняйте структуру существующих данных.'),
            };
        }

        return $fields;
    }
}
