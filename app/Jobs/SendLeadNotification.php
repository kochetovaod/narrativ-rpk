<?php

namespace App\Jobs;

use App\Enums\RequestType;
use App\Mail\LeadReceived;
use App\Models\Lead;
use App\Models\Setting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class SendLeadNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public array $backoff = [10, 60];

    public function __construct(public int $leadId) {}

    public function handle(): void
    {
        Cache::lock('lead-mail:'.$this->leadId, 120)->block(5, function () {
            $lead = Lead::find($this->leadId);
            $state = $lead?->form_data['mail'] ?? '';
            if ($state !== 'queued' && ! ($state === 'failed' && $this->connection !== 'sync')) {
                return;
            }

            try {
                $status = $this->send($lead);
            } catch (Throwable) {
                // Ошибка SMTP может включать адреса и тело письма.
                if ($this->connection !== 'sync') {
                    throw new RuntimeException('Не удалось отправить уведомление о заявке №'.$this->leadId);
                }
                $status = 'failed';
            }

            $lead->updateQuietly(['form_data' => [...$lead->form_data, 'mail' => $status]]);
        });
    }

    private function send(Lead $lead): string
    {
        if (! Setting::get('email_notifications_enabled', true)) {
            return 'off';
        }
        $recipient = Setting::get($lead->request_type === RequestType::QUESTION ? 'email_support' : 'email_sales')
            ?: Setting::get('email_admin') ?: Setting::get('contact_email');
        if (! $recipient) {
            return 'missing';
        }

        $mailer = config('mail.default');
        if ($mailer === 'log') {
            return 'test';
        }
        // В стандартном failover вторым транспортом служит журнал.
        $pending = $mailer === 'failover' && in_array('log', config('mail.mailers.failover.mailers', []), true)
            ? Mail::mailer('smtp')->to($recipient) : Mail::to($recipient);
        $pending->send(new LeadReceived($lead));

        return $mailer === 'array' ? 'test' : 'sent';
    }

    public function failed(?Throwable $error = null): void
    {
        $lead = Lead::find($this->leadId);
        if (($lead?->form_data['mail'] ?? '') === 'queued') {
            $lead->updateQuietly(['form_data' => [...$lead->form_data, 'mail' => 'failed']]);
        }
    }
}
