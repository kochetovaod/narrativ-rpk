<?php

namespace App\Orchid\Screens;

use App\Enums\StatisticsEventType;
use App\Models\SiteStatistic;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;

class AnalyticsScreen extends Screen
{
    public function name(): string
    {
        return 'Статистика сайта за 30 дней';
    }

    public function permission(): array
    {
        return ['platform.analytics'];
    }

    public function query(): array
    {
        $query = SiteStatistic::where('recorded_at', '>=', today()->subDays(29))->toBase();
        $views = (clone $query)->where('event_type', StatisticsEventType::PAGE_VIEW->value);
        $forms = (clone $query)->where('event_type', StatisticsEventType::FORM_SUBMIT->value);
        $visits = (clone $views)->distinct()->count('session_id');
        $conversions = (clone $forms)
            ->whereIn('session_id', (clone $views)->select('session_id'))
            ->distinct()->count('session_id');
        $groups = fn ($key) => (clone $views)->selectRaw("$key, count(*) as events")->groupBy($key)->orderByDesc('events')->limit(20)->get();

        return [
            'visits' => $visits,
            'events' => (clone $views)->count(),
            'leads' => (clone $forms)->count(),
            'conversion' => ($visits ? round(100 * $conversions / $visits, 1) : 0).' %',
            'devices' => $groups('device_type'),
            'sources' => $groups('referrer'),
            'daily' => (clone $query)->selectRaw("date(recorded_at) as day, count(distinct case when event_type = 'page_view' then session_id end) as visits,
                sum(case when event_type = 'page_view' then 1 else 0 end) as views,
                sum(case when event_type = 'form_submit' then 1 else 0 end) as leads")
                ->groupByRaw('date(recorded_at)')->orderByDesc('day')->get(),
            'pages' => (clone $query)->selectRaw("page_url, count(*) as events,
                sum(case when event_type = 'form_submit' then 1 else 0 end) as leads")
                ->groupBy('page_url')->orderByDesc('events')->paginate(25),
        ];
    }

    public function layout(): array
    {
        return [
            Layout::metrics(['Просмотры' => 'events', 'Сеансы' => 'visits', 'Заявки' => 'leads', 'Сеансы с заявкой' => 'conversion']),
            Layout::table('daily', [
                TD::make('day', 'Дата')->render(fn ($row) => $row->day),
                TD::make('visits', 'Сеансы')->render(fn ($row) => $row->visits),
                TD::make('views', 'Просмотры')->render(fn ($row) => $row->views),
                TD::make('leads', 'Заявки')->render(fn ($row) => $row->leads),
            ]),
            Layout::columns([
                Layout::table('devices', [
                    TD::make('device_type', 'Устройство')->render(fn ($row) => ['mobile' => 'Телефон', 'tablet' => 'Планшет', 'desktop' => 'Компьютер'][$row->device_type] ?? 'Неизвестно'),
                    TD::make('events', 'Просмотры')->render(fn ($row) => $row->events),
                ]),
                Layout::table('sources', [
                    TD::make('referrer', 'Источник')->render(fn ($row) => e(parse_url($row->referrer ?? '', PHP_URL_HOST) ?: ($row->referrer ?: 'Прямой или внутренний'))),
                    TD::make('events', 'Просмотры')->render(fn ($row) => $row->events),
                ]),
            ]),
            Layout::table('pages', [
                TD::make('page_url', 'Страница')->render(fn ($row) => e(parse_url($row->page_url ?? '', PHP_URL_PATH) ?: '—')),
                TD::make('events', 'События')->render(fn ($row) => $row->events),
                TD::make('leads', 'Заявки')->render(fn ($row) => $row->leads),
            ]),
        ];
    }
}
