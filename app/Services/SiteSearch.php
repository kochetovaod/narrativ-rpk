<?php

namespace App\Services;

use App\Helpers\NavigationHelper;
use App\Models\Blog;
use App\Models\FAQ;
use App\Models\FaqCategory;
use App\Models\Portfolio;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Orchid\Attachment\Models\Attachment;

class SiteSearch
{
    private const TYPES = [
        'product' => Product::class,
        'service' => Service::class,
        'article' => Blog::class,
        'project' => Portfolio::class,
        'faq' => FAQ::class,
    ];

    public function results(Request $request): array
    {
        $term = $request->query('q');
        $term = is_string($term) ? trim(mb_substr($term, 0, 120)) : '';
        $type = $request->query('type');
        $types = self::TYPES;
        if (! NavigationHelper::routeAvailable('faq')) {
            unset($types['faq']);
        }
        $type = is_string($type) && isset($types[$type]) ? $type : '';
        if ($term === '') {
            return ['term' => '', 'type' => '', 'results' => null, 'counts' => []];
        }

        // Встроенная LOWER в SQLite меняет регистр только ASCII.
        $lower = 'lower';
        if (DB::getDriverName() === 'sqlite') {
            $pdo = DB::connection()->getPdo();
            $register = method_exists($pdo, 'createFunction') ? 'createFunction' : 'sqliteCreateFunction';
            $pdo->$register('site_lower', fn ($text) => mb_strtolower((string) $text), 1);
            $lower = 'site_lower';
        }
        $pattern = '%'.strtr(mb_strtolower($term), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $union = null;
        foreach ($types as $kind => $model) {
            $query = $model::query()->select(['id', 'title', 'slug', 'excerpt', 'preview_id'])
                ->selectRaw('? as kind', [$kind])
                ->selectRaw("case when $lower(title) like ? escape '!' then 0 else 1 end as weight", [$pattern])
                ->whereNotNull('slug')->where('slug', '!=', '')
                ->where(fn ($q) => $q->whereRaw("$lower(title) like ? escape '!'", [$pattern])
                    ->orWhereRaw("$lower(excerpt) like ? escape '!'", [$pattern]));
            $this->addParent($query, $kind);
            $union = $union ? $union->unionAll($query->toBase()) : $query->toBase();
        }

        $matches = DB::query()->fromSub($union, 'matches');
        $counts = (clone $matches)->selectRaw('kind, count(*) as total')->groupBy('kind')->pluck('total', 'kind')->all();
        $total = $type ? ($counts[$type] ?? 0) : array_sum($counts);
        $page = max(1, min($request->integer('page', 1), (int) ceil($total / 10)));
        $results = $matches->when($type, fn ($q) => $q->where('kind', $type))
            ->orderBy('weight')->orderBy('title')->orderBy('kind')->orderBy('id')
            ->paginate(10, ['*'], 'page', $page, $total)->appends(['q' => $term, 'type' => $type]);
        $photos = Attachment::whereIn('id', $results->pluck('preview_id')->filter())->get()->keyBy('id');
        foreach ($results as $row) {
            $row->photo = $photos->get($row->preview_id)?->url();
            $row->url = match ($row->kind) {
                'product' => route('catalog.show', [$row->parent_slug, $row->slug]),
                'service' => route('services.show', $row->slug),
                'article' => route('blog.show', $row->slug),
                'project' => route('portfolio.show', $row->slug),
                'faq' => route('faq').'#'.$row->parent_slug,
            };
        }

        return compact('term', 'type', 'results', 'counts');
    }

    private function addParent(Builder $query, string $kind): void
    {
        $parent = match ($kind) {
            'product' => ProductCategory::class,
            'faq' => FaqCategory::class,
            default => null,
        };
        if ($parent) {
            $query->whereHas('category', fn ($q) => $q->whereNotNull('slug')->where('slug', '!=', ''))
                ->addSelect(['parent_slug' => $parent::select('slug')
                    ->whereColumn('id', $query->qualifyColumn('category_id'))->limit(1)]);
        } else {
            $query->selectRaw('null as parent_slug');
        }
    }
}
