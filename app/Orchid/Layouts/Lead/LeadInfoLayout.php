<?php

namespace App\Orchid\Layouts\Lead;

use App\Models\Lead;
use Orchid\Screen\Layouts\Legend;
use Orchid\Screen\Sight;

class LeadInfoLayout extends Legend
{
    protected $target = 'lead';

    protected function columns(): iterable
    {
        return [
            Sight::make('lead_number', 'Номер заявки'),

            Sight::make('created_at', 'Создана')
                ->render(fn (Lead $lead) => $lead->created_at?->format('d.m.Y H:i:s') ?? '—'),

            Sight::make('name', 'Клиент'),

            Sight::make('phone', 'Телефон'),

            Sight::make('email', 'Email'),

            Sight::make('company_name', 'Компания'),

            Sight::make('position', 'Должность'),
            Sight::make('message', 'Сообщение')->render(fn (Lead $lead) => nl2br(e($lead->message ?? '—'))),
            Sight::make('form_data', 'Почтовое уведомление')->render(fn (Lead $lead) => [
                'queued' => 'Ожидает отправки',
                'sent' => 'Передано почтовому сервису', 'test' => 'Тестовый почтовый канал', 'failed' => 'Ошибка отправки', 'off' => 'Отключено', 'missing' => 'Не задан адрес',
            ][$lead->form_data['mail'] ?? ''] ?? '—'),
            Sight::make('sketch', 'Эскиз')->render(fn (Lead $lead) => empty($lead->form_data['sketch']) ? '—' :
                \Orchid\Screen\Actions\Link::make('Скачать файл')->href(route('platform.leads.sketch', $lead))->rawClick()),
            Sight::make('manager_notes', 'Заметки менеджера')->render(fn (Lead $lead) => e($lead->manager_notes ?? '—')),

            Sight::make('request_type', 'Тип заявки')
                ->render(fn (Lead $lead) => $lead->request_type?->label() ?? '—'),

            Sight::make('service_type', 'Услуга/продукт'),

            Sight::make('service_id', 'Услуга')->render(fn (Lead $lead) => e($lead->service?->title ?? '—')),
            Sight::make('product_id', 'Товар')->render(fn (Lead $lead) => e($lead->product?->title ?? '—')),
            Sight::make('portfolio_id', 'Проект')->render(fn (Lead $lead) => e($lead->portfolio?->title ?? '—')),

            Sight::make('status', 'Статус')
                ->render(fn (Lead $lead) => $lead->status_badge),

            Sight::make('priority', 'Приоритет')
                ->render(fn (Lead $lead) => $lead->priority_badge),

            Sight::make('budget_range', 'Бюджет')
                ->render(fn (Lead $lead) => $lead->budget_range ?? '—'),

            Sight::make('source', 'Источник'),

            Sight::make('campaign', 'Кампания'),

            Sight::make('assigned_to', 'Ответственный')
                ->render(fn (Lead $lead) => $lead->assignedTo?->name ?? '—'),

            Sight::make('processed_by', 'Обработал')
                ->render(fn (Lead $lead) => $lead->processedBy?->name ?? '—'),

            Sight::make('next_call_at', 'Следующий звонок')
                ->render(fn (Lead $lead) => $lead->next_call_at?->format('d.m.Y H:i') ?? '—'),

            Sight::make('loss_reason', 'Причина проигрыша')
                ->render(fn (Lead $lead) => e($lead->loss_reason ?? '—')),

            Sight::make('response_deadline', 'Дедлайн реакции')
                ->render(fn (Lead $lead) => $lead->response_deadline?->format('d.m.Y H:i') ?? '—'),

            Sight::make('is_overdue', 'Просрочено')
                ->render(function (Lead $lead) {
                    if ($lead->is_overdue) {
                        return '<span class="badge badge-danger">Да</span>';
                    }

                    return '<span class="badge badge-success">Нет</span>';
                }),
        ];
    }
}
