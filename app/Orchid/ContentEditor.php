<?php

namespace App\Orchid;

use App\Enums\EquipmentCategory;
use App\Models\ContentRevision;
use App\Models\KnowledgeArticle;
use App\Models\Product;
use App\Models\ProductCategoryFilterValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final readonly class ContentEditor
{
    public function __construct(private ContentSection $section) {}

    public function data(Model $record): array
    {
        $section = $this->section;
        $data = $record->attributesToArray() + ['active' => true, 'sort' => 500, 'views' => 0, 'likes' => 0, 'time_read' => 0];
        if ($record instanceof KnowledgeArticle) {
            $data['topic'] = $record->topic;
        }
        if ($section->hasMedia()) {
            $data = $record->only($record::EDITOR_FIELDS) + $data;
            $data['editorial_status'] = $record->exists ? $record->editorial_status : 'draft';
            $data['published_at'] = $record->exists ? $record->getRawOriginal('published_at') : now()->toDateTimeString();
            $data['attachments'] = $record->attachments->modelKeys();
            $data['properties'] = $this->propertiesForForm($record);
            foreach ($section->relations() as $name => $model) {
                $data[$name] = $record->$name->modelKeys();
            }
            if ($section->name === 'portfolio') {
                $data['completed_at'] = substr((string) $record->completed_at, 0, 10);
            }
        }

        $seo = $section->hasSeo() ? $record->seo : null;
        $versions = collect();
        if ($record->exists && ($section->hasMedia() || $record instanceof KnowledgeArticle)) {
            $history = ContentRevision::history($section->name, $record);
            $versions = (clone $history)->with('author')->get(['id', 'created_by', 'created_at']);
            if ($id = request()->integer('revision')) {
                $snapshot = $history->findOrFail($id)->snapshot;
                $oldSeo = Arr::pull($snapshot, 'seo');
                if ($oldSeo) {
                    $seo = $oldSeo + ($seo?->getAttributes() ?? []);
                }
                $old = (clone $record)->forceFill($snapshot);
                if (array_key_exists('properties', $snapshot)) {
                    $snapshot['properties'] = $this->propertiesForForm($old);
                }
                $data = $snapshot + $data;
            }
        }

        return [$section->key => $data, 'seo' => $seo, 'versions' => $versions];
    }

    private function propertiesForForm(Model $record): mixed
    {
        $properties = $record->properties;
        if (is_string($properties)) {
            $properties = json_decode($properties, true);
        }
        $items = collect($properties);

        return match ($this->section->name) {
            'products', 'portfolio' => $items->map(fn ($value, $key) => [
                'key' => $key, 'value' => is_bool($value) ? ($value ? 'Да' : 'Нет') : $value,
            ])->values()->all(),
            'equipment' => $items->map(fn ($item) => ['key' => $item['label'] ?? $item['key'] ?? '', 'value' => $item['value'] ?? ''])->all(),
            'materials','technologies' => $items->map(fn ($value) => compact('value'))->values()->all(),
            'pages','services' => $items->values()->all(),
            default => $properties === null ? null : json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        };
    }

    private function rules(Model $record, array $input): array
    {
        $section = $this->section;
        $rules = [$section->labelField() => 'required|string|max:255'];
        if ($section->hasSort()) {
            $rules += ['sort' => 'sometimes|required|integer|min:0|max:2147483647', 'active' => 'boolean'];
        }
        if ($parent = $section->parent()) {
            [$key,$model] = $parent;
            $exists = Rule::exists($model, 'id');
            if (method_exists($model, 'trashed')) {
                $exists->whereNull('deleted_at');
            }
            $rules[$key] = ['required', 'integer', $exists];
        }
        if ($section->name === 'filter-values') {
            return $rules;
        }
        if ($section->name === 'product-filters') {
            return $rules + [
                'code' => ['required', 'alpha_dash:ascii', 'max:100', Rule::unique($record->getTable(), 'code')->where('category_id', (int) ($input['category_id'] ?? 0))->ignore($record)],
                'type' => 'required|in:checkbox,radio,select',
            ];
        }
        if ($record instanceof KnowledgeArticle) {
            return $rules + ['topic' => ['required', Rule::in(array_keys(KnowledgeArticle::TOPICS))], 'content' => 'required|string'];
        }
        $rules['slug'] = ['required', 'string', 'max:255', 'alpha_dash', Rule::unique($record->getTable(), 'slug')->ignore($record)];
        if (! $section->hasMedia()) {
            return $rules;
        }
        $rules += [
            'h1' => 'nullable|string|max:255', 'editor_comment' => 'nullable|string|max:10000',
            'preview_alt' => 'nullable|string|max:255', 'detail_alt' => 'nullable|string|max:255',
            'editorial_status' => ['sometimes', Rule::in(array_keys(ContentSection::STATUSES))],
            'info_blocks' => 'array', 'info_blocks.*' => 'array:key,value',
            'info_blocks.*.key' => 'required|string|max:255', 'info_blocks.*.value' => 'required|string',
            'excerpt' => 'nullable|string|max:65535', 'content' => 'nullable|string',
            'published_at' => 'nullable|date', 'preview_id' => 'nullable|integer|exists:attachments,id',
            'detail_id' => 'nullable|integer|exists:attachments,id',
            'attachments' => 'array|max:20', 'attachments.*' => 'integer|distinct|exists:attachments,id',
        ];
        foreach ($section->relations() as $name => $class) {
            $rules[$name] = ['array'];
            $exists = Rule::exists($class, 'id');
            if (method_exists($class, 'trashed')) {
                $exists->whereNull('deleted_at');
            }
            $rules["$name.*"] = ['integer', 'distinct', $exists];
        }
        if (in_array($section->name, ['services', 'products'], true)) {
            $rules['price_from'] = 'nullable|numeric|min:0|max:99999999.99';
        }
        if (in_array($section->name, ['materials', 'technologies', 'equipment', 'services', 'products', 'pages', 'portfolio'], true)) {
            $rules['properties'] = 'array';
            $rules['properties.*'] = 'array:key,value';
            $rules['properties.*.value'] = 'required|string';
            if (! in_array($section->name, ['materials', 'technologies'], true)) {
                $rules['properties.*.key'] = 'required|string|max:255';
                if (in_array($section->name, ['products', 'portfolio'], true)) {
                    $rules['properties.*.key'] .= '|distinct';
                }
            }
        } else {
            $rules['properties'] = ['bail', 'nullable', 'string', 'json', static function ($attribute, $value, $fail) {
                if (! is_array(json_decode($value, true))) {
                    $fail('Введите JSON-объект или массив свойств.');
                }
            }];
        }

        return $rules + match ($section->name) {
            'services' => ['guarantee' => 'nullable|string|max:255', 'process_steps' => 'array', 'process_steps.*' => 'array:key,value',
                'process_steps.*.key' => 'required|string', 'process_steps.*.value' => 'required|string'],
            'products' => ['price_unit' => ['nullable', 'string', 'max:255', Rule::unique('products', 'price_unit')->ignore($record)]],
            'portfolio' => ['client_id' => 'nullable|integer|exists:clients,id,deleted_at,NULL',
                'completed_at' => 'nullable|date', 'budget' => 'nullable|numeric|min:0|max:9999999999999.99',
                'city' => 'nullable|string|max:255', 'address' => 'nullable|string|max:255'],
            'equipment' => ['category' => ['required', Rule::enum(EquipmentCategory::class)],
                'manufacturer' => 'nullable|string|max:255', 'year' => 'nullable|integer|between:1800,2200'],
            'blogs' => ['author_id' => 'nullable|integer|exists:employees,id,deleted_at,NULL',
                'time_read' => 'integer|min:0', 'likes' => 'integer|min:0'],
            default => [],
        };
    }

    public static function seoRules(): array
    {
        return [
            'seo.title' => 'nullable|string|max:255', 'seo.description' => 'nullable|string|max:65535',
            'seo.keywords' => 'nullable|string|max:500', 'seo.og_title' => 'nullable|string|max:255',
            'seo.og_description' => 'nullable|string|max:65535', 'seo.canonical_url' => 'nullable|url:http,https|max:500',
            'seo.robots' => 'sometimes|required|string|max:100|regex:/^(no)?index,\s?(no)?follow$/',
            'seo.og_image_id' => 'nullable|integer|exists:attachments,id',
        ];
    }

    public function save(Model $record, Request $request): void
    {
        $section = $this->section;
        $key = $section->key;
        $input = $request->input($key);
        abort_unless(is_array($input), 422);
        if (! ($record instanceof KnowledgeArticle) && empty($input['slug']) && is_string($input['title'] ?? null)) {
            $input['slug'] = $record->slug ?: Str::slug($input['title'], '-', 'ru');
        }
        if ($section->hasMedia() && $request->boolean('full_form')) {
            $input += array_fill_keys(['attachments', 'info_blocks', 'process_steps', ...array_keys($section->relations())], []);
        }
        if ($section->hasMedia() && $request->boolean('full_form') && ! array_key_exists('properties', $input)) {
            $input['properties'] = in_array($section->name, ['services', 'pages', 'products', 'equipment', 'materials', 'technologies', 'portfolio'], true) ? [] : null;
        }
        $rules = [];
        foreach ($this->rules($record, $input) as $field => $rule) {
            $rules["$key.$field"] = $rule;
        }
        $validated = validator([$key => $input, 'seo' => $request->input('seo')], $rules + ($section->hasSeo() ? self::seoRules() : []), [
            'product.price_unit.unique' => 'Эта единица цены уже занята другим товаром. Выберите другую или оставьте поле пустым.',
        ])->validate();
        $data = $validated[$key];
        if ($section->hasMedia() && ! $record->exists) {
            $data += ['editorial_status' => 'draft'];
        }
        $this->checkRelations($record, $data);
        $seo = $validated['seo'] ?? [];
        $links = [];
        foreach (['attachments', ...array_keys($section->relations())] as $relation) {
            if (isset($data[$relation])) {
                $links[$relation] = Arr::pull($data, $relation);
            }
        }
        if (isset($data['properties'])) {
            $rows = $data['properties'];
            $properties = match ($section->name) {
                'products','portfolio' => array_column($rows, 'value', 'key'),
                'equipment' => array_map(fn ($item) => ['label' => $item['key'], 'value' => $item['value']], array_values($rows)),
                'materials','technologies' => array_column($rows, 'value'),
                'services','pages' => array_values($rows),
                default => json_decode($rows, true, 512, JSON_THROW_ON_ERROR),
            };
            if ($record instanceof Product) {
                foreach ($record->getProperties() as $name => $old) {
                    if (is_bool($old) && in_array($properties[$name] ?? null, ['Да', 'Нет'], true)) {
                        $properties[$name] = $properties[$name] === 'Да';
                    }
                }
            }
            $data['properties'] = $properties;
        }
        if (isset($data['process_steps'])) {
            $data['process_steps'] = array_values($data['process_steps']);
        }

        DB::transaction(function () use ($record, $data, $links, $seo) {
            if ($record->exists && ($this->section->hasMedia() || $record instanceof KnowledgeArticle)) {
                ContentRevision::capture($this->section->name, $record);
            }
            // Поля строго перечислены в rules(), связи и SEO отделены от столбцов модели.
            $record->forceFill($data)->save();
            foreach ($links as $relation => $ids) {
                $record->$relation()->sync($ids);
            }
            if ($seo) {
                $record->seo()->updateOrCreate([], $seo);
            }
        });
        $section->refreshMenu();
        if ($record instanceof \App\Models\Page && in_array($record->slug, ContentSection::PAGE_SLUGS, true) && ! $record->isVisible()) {
            \Orchid\Support\Facades\Alert::warning('Системная страница скрыта с сайта. Ссылки на неё убраны из меню'
                .($record->slug === 'faq' ? ', ответы FAQ не показываются в поиске' : '').'. Адрес отвечает 404 до публикации.');
        }
    }

    private function checkRelations(Model $record, array $data): void
    {
        $key = $this->section->key;
        if ($record->exists && $record instanceof \App\Models\Page && in_array($record->slug, ContentSection::PAGE_SLUGS, true) && $data['slug'] !== $record->slug) {
            throw ValidationException::withMessages(["$key.slug" => 'Этот адрес используется контроллером страницы.']);
        }
        if ($record instanceof Product) {
            $ids = $data['filterValues'] ?? $record->filterValues()->pluck('filter_value_id')->all();
            $matches = ProductCategoryFilterValue::whereKey($ids)->whereHas('filter', fn ($query) => $query->where('category_id', $data['category_id']))->count();
            if ($matches !== count($ids)) {
                throw ValidationException::withMessages(["$key.filterValues" => 'Выберите фильтры из категории товара.']);
            }
        }
        if ($record->exists && (($this->section->name === 'product-filters' && $record->category_id != $data['category_id'] && $record->values()->exists())
            || ($this->section->name === 'filter-values' && $record->filter_id != $data['filter_id'] && $record->products()->exists()))) {
            throw ValidationException::withMessages([$key => 'Сначала удалите существующие связи фильтра.']);
        }
    }
}
