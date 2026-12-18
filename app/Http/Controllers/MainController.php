<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Equipment;
use App\Models\Portfolio;
use App\Models\ProductCategory;
use App\Models\Service;
use App\Models\Slider;
use App\Services\SettingsService;

class MainController extends Controller
{
    public function index(SettingsService $settings)
    {
        $products = ProductCategory::with('preview')->orderBy('sort')->get();
        $services = Service::with('preview')->orderBy('sort')->get();
        $equipment = Equipment::with('preview')->orderBy('sort')->limit(5)->get();
        $portfolio = Portfolio::with('preview')->orderBy('sort')->limit(9)->get();
        $articles = Blog::with('preview')->latest('published_at')->limit(3)->get();

        $mode = $settings->get('hero_mode', 'bridge');
        $slides = [];
        if (in_array($mode, ['gallery', 'captions'], true)) {
            $ids = array_map('intval', $settings->get('hero_slides', []));
            $rows = Slider::with(['preview', 'detail'])->whereIn('id', $ids)->get()
                ->sortBy(fn (Slider $slide) => array_search($slide->id, $ids, true));
            foreach ($rows as $item) {
                if ($url = $item->detail->url ?: $item->preview->url) {
                    $slides[] = ['slide-'.$item->id, $item->title, strip_tags($item->excerpt ?? ''), $url, $item->detail_alt ?: $item->preview_alt ?: $item->title];
                }
            }
        }

        return view('pages.home1', compact('mode', 'slides', 'products', 'services', 'equipment', 'portfolio', 'articles'));
    }
}
