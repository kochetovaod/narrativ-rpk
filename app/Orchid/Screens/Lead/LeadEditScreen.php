<?php

namespace App\Orchid\Screens\Lead;

use App\Enums\LeadPriority;
use App\Enums\LeadStatus;
use App\Enums\PreferredContact;
use App\Enums\RequestType;
use App\Enums\TaskPriority;
use App\Models\Lead;
use App\Orchid\Layouts\Lead\LeadEditLayout;
use App\Orchid\Layouts\Lead\LeadInfoLayout;
use App\Orchid\Layouts\Lead\LeadStatusHistoryLayout;
use App\Orchid\Layouts\Lead\LeadTaskModal;
use App\Orchid\Layouts\Lead\LeadTasksLayout;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class LeadEditScreen extends Screen
{
    public $lead;

    public function query(Lead $lead): array
    {
        $lead->load(['assignedTo', 'processedBy', 'product', 'service', 'portfolio']);

        return [
            'lead' => $lead,
            'lead_version' => $lead->exists ? $lead->editVersion() : null,
            'status_history' => $lead->statusHistory()->with('creator')->latest('id')->get(),
            'tasks' => $lead->tasks()->with('assignedTo')->orderBy('due_date')->get(),
        ];
    }

    public function name(): ?string
    {
        return $this->lead->exists
            ? 'Редактирование заявки #'.$this->lead->lead_number
            : 'Создание новой заявки';
    }

    public function description(): ?string
    {
        return $this->lead->exists
            ? 'Просмотр и редактирование заявки'
            : 'Создание новой заявки в CRM';
    }

    public function permission(): ?iterable
    {
        if (request()->isMethod('GET') && request()->routeIs('platform.leads.edit')) {
            return ['platform.leads.view', 'platform.leads.edit'];
        }

        return ['platform.leads.edit'];
    }

    public function commandBar(): array
    {
        if (! auth()->user()->hasAccess('platform.leads.edit')) {
            return [];
        }
        $commands = [
            Button::make('Сохранить')
                ->icon('bs.check-circle')
                ->method('save'),
        ];

        if ($this->lead->exists) {
            $commands[] = Button::make('Удалить')
                ->icon('bs.trash')
                ->method('delete')->novalidate()->canSee(auth()->user()->hasAccess('platform.leads.delete'))
                ->confirm('Вы уверены, что хотите удалить эту заявку?');

            if ($this->lead->status !== LeadStatus::LOST
                && ($this->lead->status !== LeadStatus::CONVERTED || ! $this->lead->converted_to_client_id)) {
                $commands[] = Button::make('Конвертировать в клиента')
                    ->icon('bs.person-up')
                    ->method('convertToClient')->canSee(auth()->user()->hasAccess('platform.clients.edit'))
                    ->confirm('Создать клиента на основе этой заявки?');
            }

            if ($this->lead->status->value === 'lost') {
                $commands[] = Button::make('Восстановить')
                    ->icon('bs.arrow-repeat')
                    ->method('restore');
            }
        }

        return $commands;
    }

    public function layout(): array
    {
        if (! auth()->user()->hasAccess('platform.leads.edit')) {
            return [LeadInfoLayout::class, LeadStatusHistoryLayout::class];
        }
        if ($this->lead->exists) {
            return [
                Layout::tabs([
                    'Основная информация' => [
                        LeadInfoLayout::class,
                    ],
                    'Редактирование' => [
                        LeadEditLayout::class,
                    ],
                    'История и комментарии' => [
                        LeadStatusHistoryLayout::class,
                    ],
                    'Задачи' => [
                        LeadTasksLayout::class,
                        Layout::rows([

                            ModalToggle::make('Добавить задачу')
                                ->icon('bs.plus')
                                ->modal('taskModal')->method('createTask')
                                ->class('btn btn-primary mt-3'),
                        ]),
                    ],
                ]),

                Layout::modal('taskModal', LeadTaskModal::class)
                    ->title('Новая задача')
                    ->applyButton('Создать задачу'),
            ];
        }

        return [
            LeadEditLayout::class,
        ];
    }

    public function save(Request $request, Lead $lead): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'lead.name' => 'required|string|max:255',
            'lead.phone' => 'nullable|required_without:lead.email|string|max:20',
            'lead.email' => 'nullable|email|max:255',
            'lead.request_type' => ['required', Rule::enum(RequestType::class)],
            'lead.status' => [
                'required', Rule::enum(LeadStatus::class),
                $lead->status === LeadStatus::CONVERTED
                    ? Rule::in([LeadStatus::CONVERTED->value])
                    : Rule::notIn([LeadStatus::CONVERTED->value]),
            ],
            'lead.priority' => ['required', Rule::enum(LeadPriority::class)],
            'lead.preferred_contact' => ['sometimes', 'required', Rule::enum(PreferredContact::class)],
            'lead.message' => 'nullable|string',
            'lead.company_name' => 'nullable|string|max:255',
            'lead.position' => 'nullable|string|max:255',
            'lead.telegram' => 'nullable|string|max:255',
            'lead.whatsapp' => 'nullable|string|max:20',
            'lead.service_type' => 'nullable|string|max:255',
            'lead.service_id' => 'nullable|integer|exists:services,id,deleted_at,NULL',
            'lead.product_id' => 'nullable|integer|exists:products,id,deleted_at,NULL',
            'lead.portfolio_id' => 'nullable|integer|exists:portfolio,id,deleted_at,NULL',
            'lead.source' => 'nullable|string|max:100',
            'lead.campaign' => 'nullable|string|max:255',
            'lead.call_attempts' => 'sometimes|required|integer|min:0',
            'lead.budget_from' => 'nullable|numeric|min:0|max:9999999999999.99',
            'lead.budget_to' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', Rule::when($request->filled('lead.budget_from'), 'gte:lead.budget_from')],
            'lead.desired_date' => 'nullable|date',
            'lead.desired_time' => 'nullable|date_format:H:i',
            'lead.assigned_to' => 'nullable|integer|exists:users,id',
            'lead.processed_by' => 'nullable|integer|exists:users,id',
            'lead.assigned_at' => 'nullable|date',
            'lead.processed_at' => 'nullable|date',
            'lead.called_at' => 'nullable|date',
            'lead.next_call_at' => 'nullable|date',
            'lead.manager_notes' => 'nullable|string|max:10000',
            'comment' => 'nullable|string|max:5000',
            'lead.loss_reason' => 'nullable|string|max:500',
            'lead_version' => 'nullable|string|max:64',
        ], [
            'lead.status.not_in' => 'Для конвертации используйте кнопку «Конвертировать в клиента».',
            'lead.status.in' => 'Заявка уже конвертирована в клиента. Статус конвертации не меняется из формы.',
        ]);

        $isNew = ! $lead->exists;
        $version = $data['lead_version'] ?? null;

        $data['lead']['phone'] ??= '';
        $lead->getConnection()->transaction(function () use ($lead, $data, $version) {
            if ($lead->exists) {
                // Сверка с текущей строкой под блокировкой: старая вкладка не перезапишет новые данные.
                $current = Lead::lockForUpdate()->findOrFail($lead->getKey());
                if ($version !== null && ! hash_equals($current->editVersion(), $version)) {
                    throw ValidationException::withMessages([
                        'lead_version' => 'Заявку изменили после открытия формы. Обновите страницу, сверьте данные и повторите правку.',
                    ]);
                }
                if ($current->status === LeadStatus::CONVERTED && $data['lead']['status'] !== LeadStatus::CONVERTED->value) {
                    throw ValidationException::withMessages(['lead.status' => 'Заявка уже конвертирована в клиента.']);
                }
                $lead->setRawAttributes($current->getAttributes(), true);
            }
            $lead->fill($data['lead']);
            if ($lead->isDirty('assigned_to')) {
                $lead->assigned_at = $lead->assigned_to ? now() : null;
            }
            if ($lead->isDirty('status') && in_array($lead->status, [LeadStatus::IN_PROGRESS, LeadStatus::CLOSED], true)) {
                $lead->processed_by ??= auth()->id();
                $lead->processed_at ??= now();
            }
            $lead->saveWithComment($data['comment'] ?? null);
        });

        Toast::info($isNew ? 'Заявка успешно создана' : 'Заявка успешно обновлена');

        return $isNew
            ? redirect()->route('platform.leads.edit', $lead)
            : back();
    }

    public function delete(Lead $lead): \Illuminate\Http\RedirectResponse
    {
        abort_unless(auth()->user()->hasAccess('platform.leads.delete'), 403);
        $lead->delete();
        Toast::info('Заявка удалена');

        return redirect()->route('platform.leads.list');
    }

    public function convertToClient(Lead $lead): void
    {
        abort_unless(auth()->user()->hasAccess('platform.clients.edit'), 403);
        abort_unless($lead->exists, 404);
        $lead->convertToClient();
        Toast::success('Заявка связана с клиентом.');
    }

    public function restore(Lead $lead): void
    {
        $lead->status = LeadStatus::IN_PROGRESS;
        $lead->loss_reason = null;
        $lead->save();
        Toast::info('Заявка восстановлена');
    }

    public function completeTask(Request $request, Lead $lead): void
    {

        $task = $lead->tasks()->findOrFail($request->integer('task'));
        $task->complete();
        Toast::success('Задача выполнена');
    }

    public function createTask(Request $request, Lead $lead): void
    {
        $data = $request->validate([
            'task.title' => 'required|string|max:255',
            'task.description' => 'nullable|string',
            'task.priority' => ['required', Rule::enum(TaskPriority::class)],
            'task.due_date' => 'nullable|date',
            'task.assigned_to' => 'nullable|integer|exists:users,id',
        ]);

        abort_unless($lead->exists, 404);
        $lead->tasks()->create($data['task'] + ['created_by' => auth()->id()]);

        Toast::success('Задача добавлена');
    }
}
