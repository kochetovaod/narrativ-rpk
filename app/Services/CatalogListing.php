<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CatalogListing
{
    public function data(ProductCategory $category, Request $request): array
    {
        $category->load(ProductCategory::publicFilters());
        $filters = $category->filters->keyBy('code');
        $query = $request->query();
        // Пустое значение — вариант «Любой» у переключателя и списка.
        if (isset($query['filters']) && is_array($query['filters'])) {
            foreach ($query['filters'] as $code => $ids) {
                if (is_array($ids)) {
                    $query['filters'][$code] = array_values(array_filter($ids, fn ($id) => $id !== null && $id !== ''));
                }
            }
        }
        $validator = Validator::make($query, [
            'filters' => ['sometimes', 'array', 'max:50'],
            'filters.*' => ['array', 'max:100'],
            'filters.*.*' => ['integer', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'between:0,99999999.99'],
            'max_price' => ['nullable', 'numeric', 'between:0,99999999.99',
                Rule::when($request->filled('min_price'), 'gte:min_price')],
            'sort' => ['sometimes', Rule::in(['sort', 'title', 'price', 'price_desc'])],
            'page' => ['sometimes', 'integer', 'between:1,100000'],
        ]);
        $invalid = $validator->fails();
        $params = $invalid ? [] : $validator->validated();
        $selected = [];
        foreach ($params['filters'] ?? [] as $code => $ids) {
            $filter = $filters->get($code);
            $ids = array_unique(array_map('intval', $ids));
            $single = in_array($filter?->type, ['radio', 'select'], true);
            if (! $filter || array_diff($ids, $filter->values->modelKeys()) || ($single && count($ids) > 1)) {
                $invalid = true;
                break;
            }
            if ($ids) {
                $selected[$code] = $ids;
            }
        }

        $base = Product::query()->where('products.category_id', $category->id);
        if (isset($params['min_price'])) {
            $base->where('price_from', '>=', $params['min_price']);
        }
        if (isset($params['max_price'])) {
            $base->where('price_from', '<=', $params['max_price']);
        }

        // Количество рядом с вариантом учитывает цену и другие группы фильтров.
        $counts = [];
        foreach ($filters as $code => $filter) {
            $candidates = $this->apply(clone $base, array_diff_key($selected, [$code => true]));
            $counts += DB::table('product_filter_value_product')
                ->whereIn('product_id', $candidates->select('products.id'))
                ->whereIn('filter_value_id', $filter->values->modelKeys())
                ->groupBy('filter_value_id')
                ->selectRaw('filter_value_id, count(*) as total')
                ->pluck('total', 'filter_value_id')->all();
        }

        $query = $this->apply($base, $selected);
        if ($invalid) {
            $query->whereRaw('1 = 0');
        }
        $sort = $params['sort'] ?? 'sort';
        if (in_array($sort, ['price', 'price_desc'], true)) {
            $query->orderByRaw('price_from is null')->orderBy('price_from', $sort === 'price' ? 'asc' : 'desc');
        } else {
            $query->orderBy($sort);
        }

        $products = $query->with(['preview', 'filterValues' => fn ($values) => $values->publicFor($category->id)])
            ->orderBy('products.id')->paginate(12, ['products.*'], 'page', $params['page'] ?? 1)
            ->appends($params);

        return compact('category', 'products', 'selected', 'counts', 'invalid', 'params', 'sort');
    }

    private function apply(Builder $query, array $selected): Builder
    {
        foreach ($selected as $ids) {
            $query->whereHas('filterValues', fn ($values) => $values->whereKey($ids));
        }

        return $query;
    }
}
