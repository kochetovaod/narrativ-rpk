<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadTask extends Model
{
    use \Orchid\Screen\AsSource;

    protected $table = 'lead_tasks';

    protected $fillable = [
        'lead_id',
        'created_by',
        'title',
        'description',
        'status',
        'priority',
        'due_date',
        'assigned_to',
        'completed_at',
    ];

    protected $casts = [
        'status' => TaskStatus::class,
        'priority' => TaskPriority::class,
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'pending',
        'priority' => 'medium',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Завершить открытую задачу. Повторный вызов и отменённая задача ничего не меняют.
     */
    public function complete(): self
    {
        if ($this->status->isFinal()) {
            return $this;
        }

        $this->status = TaskStatus::COMPLETED;
        $this->completed_at = now();
        $this->save();

        return $this;
    }

    /**
     * Срок хранится датой без времени: задача просрочена со следующего дня
     * в часовом поясе приложения и только пока она открыта.
     */
    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && $this->status->isActive()
            && $this->due_date->toDateString() < now()->toDateString();
    }
}
