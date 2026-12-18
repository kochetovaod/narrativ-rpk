<?php

namespace App\Orchid\Screens\Lead;

use App\Models\Lead;
use App\Orchid\Layouts\Lead\LeadListLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;

class LeadListScreen extends Screen
{
    /**
     * @var string
     */
    public $name = 'Управление заявками';

    /**
     * @var string
     */
    public $description = 'CRM - все входящие заявки и лиды';

    public function permission(): array
    {
        return ['platform.leads.list', 'platform.leads.view', 'platform.leads.edit'];
    }

    private function filtered()
    {
        return Lead::with(['assignedTo', 'processedBy'])->filters()
            ->when(request()->boolean('attention'), fn ($query) => $query->requiringAttention())
            ->when(request()->boolean('overdue'), fn ($query) => $query->overdue())
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Query data.
     */
    public function query(): array
    {
        return [
            'metrics' => [
                'total' => Lead::count(),
                'new' => Lead::where('status', 'new')->count(),
                'in_progress' => Lead::whereIn('status', ['assigned', 'in_progress', 'waiting'])->count(),
                'attention' => Lead::requiringAttention()->count(),
                'overdue' => Lead::overdue()->count(),
                'conversion' => Lead::getConversionRate(),
            ],
            'leads' => $this->filtered()->paginate()->withQueryString(),
        ];
    }

    /**
     * Button commands.
     */
    public function commandBar(): array
    {
        return [
            Link::make('Создать заявку')
                ->icon('bs.plus')
                ->route('platform.leads.create')->canSee(auth()->user()->hasAccess('platform.leads.edit')),

            Link::make('Экспорт')
                ->icon('bs.download')
                ->route('platform.leads.export', request()->only(['filter', 'sort', 'attention', 'overdue']))->canSee(auth()->user()->hasAccess('platform.leads.export')),
        ];
    }

    /**
     * Views.
     */
    public function layout(): array
    {
        return [
            Layout::metrics([
                'Всего заявок' => 'metrics.total', 'Новые' => 'metrics.new',
                'В работе' => 'metrics.in_progress', 'Требуют внимания' => 'metrics.attention', 'Просрочены' => 'metrics.overdue',
                'Конверсия, %' => 'metrics.conversion',
            ]),
            LeadListLayout::class,
        ];
    }

    /**
     * Export leads to CSV.
     */
    public function export(Request $request)
    {
        abort_unless($request->user()->hasAccess('platform.leads.export'), 403);
        $leads = $this->filtered()->get();

        $filename = 'leads_export_'.date('Y-m-d_His').'.csv';
        $handle = fopen('php://temp', 'w+');

        // Заголовки CSV (BOM для UTF-8)
        fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($handle, [
            'ID',
            'Номер заявки',
            'Дата создания',
            'Имя',
            'Телефон',
            'Email',
            'Компания',
            'Тип заявки',
            'Статус',
            'Приоритет',
            'Источник',
            'Бюджет',
            'Сообщение',
            'Ответственный',
        ], ';', '"', ''); // Используем точку с запятой как разделитель для Excel

        // Данные
        foreach ($leads as $lead) {
            $cells = [
                $lead->id,
                $lead->lead_number,
                $lead->created_at?->format('d.m.Y H:i'),
                $lead->name,
                $lead->phone,
                $lead->email ?? '',
                $lead->company_name ?? '',
                $lead->request_type?->label() ?? '',
                $lead->status?->label() ?? '',
                $lead->priority?->label() ?? '',
                $lead->source ?? '',
                $lead->budget_range ?? '',
                $lead->message ?? '',
                $lead->assignedTo?->name ?? '',
            ];
            $safe = array_map(fn ($value) => preg_match('/^[\s]*[=+@-]/u', (string) $value) ? "'".$value : $value, $cells);
            fputcsv($handle, $safe, ';', '"', '');
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return Response::make($content, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename={$filename}",
        ]);
    }
}
