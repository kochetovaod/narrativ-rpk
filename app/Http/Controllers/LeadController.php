<?php

namespace App\Http\Controllers;

use App\Jobs\SendLeadNotification;
use App\Models\Lead;
use App\Services\SettingsService;
use App\Services\SiteTraffic;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class LeadController extends Controller
{
    public function store(Request $request, SettingsService $settings)
    {
        $data = $request->validate([
            'submission_id' => ['sometimes', 'uuid'],
            'request_type' => ['required', Rule::in(['calculate', 'callback', 'question', 'consultation'])],
            'name' => ['nullable', 'required_unless:request_type,callback,question', 'string', 'max:120', 'regex:/^[^<>\r\n]+$/u'],
            'phone' => ['nullable', 'required_unless:request_type,question', 'string', 'max:20', 'regex:/^(?:\+?7|8)(?:[ ()-]*\d){10}$/D'],
            'email' => ['nullable', 'required_if:request_type,question', 'email:rfc', 'max:254'],
            'message' => ['nullable', 'required_if:request_type,question', 'string', 'max:5000'],
            'consent' => 'accepted',
            'website' => 'prohibited',
            'sketch' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf', 'extensions:jpg,jpeg,png,pdf'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
        ], [
            'phone.required_unless' => ui_text('Укажите телефон.'),
            'phone.regex' => ui_text('Укажите номер телефона с кодом страны +7.'),
            'consent.accepted' => ui_text('Подтвердите согласие на обработку данных.'),
            'sketch.*' => ui_text('Прикрепите JPG, PNG или PDF размером до 5 МБ.'),
            'email.*' => ui_text('Укажите адрес электронной почты.'),
            'message.required_if' => ui_text('Введите вопрос.'),
            'name.*' => ui_text('Проверьте имя.'),
        ]);

        if ($request->has('tool') || $request->has('sign')) {
            $quote = app(\App\Services\SignQuote::class)->make($request);
            $data['message'] = $quote['summary']."\n".($data['message'] ?? '');
        }
        $key = isset($data['submission_id'])
            ? hash_hmac('sha256', $request->session()->getId().'|'.strtolower($data['submission_id']), config('app.key'))
            : null;
        unset($data['submission_id']);
        $notify = $settings->get('email_notifications_enabled', true);
        try {
            $lead = $key
                ? Cache::lock('lead-submit:'.$key, 60)->block(5, fn () =>
                    Lead::where('created_at', '>=', now()->subDay())->where('form_data->submission', $key)->first()
                    ?? $this->createLead($request, $data, $key, $notify)
                )
                : $this->createLead($request, $data, null, $notify);
        } catch (LockTimeoutException) {
            abort(429, 'Заявка ещё обрабатывается.');
        }

        if ($lead->wasRecentlyCreated) {
            SiteTraffic::record($request, $data['request_type']);
            if ($notify) {
                $job = new SendLeadNotification($lead->id);
                try {
                    if ($settings->get('email_queue_enabled', false) && config('queue.default') !== 'sync') {
                        Bus::dispatch($job->onQueue('notifications')->afterCommit());
                    } else {
                        Bus::dispatchAfterResponse($job);
                    }
                } catch (Throwable) {
                    $job->failed();
                }
            }
        }

        $reply = ui_text('Заявка принята. Номер').' '.$lead->lead_number;

        return $request->expectsJson()
            ? response()->json(['message' => $reply, 'submission_id' => (string) Str::uuid()], 201)
            : back()->with('feedback', $reply);
    }

    private function createLead(Request $request, array $data, ?string $key, bool $notify): Lead
    {
        $path = $request->file('sketch')?->store('lead-sketches', 'local');
        abort_if($path === false, 503, 'Не удалось сохранить файл.');
        $data['name'] ??= $data['request_type'] === 'callback' ? 'Обратный звонок' : 'Вопрос с сайта';
        $data['phone'] ??= '';
        $data['source'] = 'website';
        $data['preferred_contact'] = $data['phone'] ? 'phone' : 'email';
        $data['form_data'] = [
            'sketch' => $path, 'consent_at' => now()->toIso8601String(),
            'submission' => $key, 'mail' => $notify ? 'queued' : 'off',
        ];
        unset($data['sketch'], $data['consent'], $data['website']);
        try {
            // Две формы могут одновременно получить один номер. Повторяем только вставку.
            return retry(3, fn () => Lead::create($data), 25, fn (Throwable $error) =>
                $error instanceof UniqueConstraintViolationException
                && str_contains($error->getPrevious()?->getMessage() ?? '', 'lead_number')
            );
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    public function download(Request $request, Lead $lead)
    {
        abort_unless($request->user()?->hasAnyAccess(['platform.leads.view', 'platform.leads.edit']), 403);
        $path = $lead->form_data['sketch'] ?? '';
        abort_unless(preg_match('~^lead-sketches/[a-zA-Z0-9]+\.(?:jpe?g|png|pdf)$~D', $path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'sketch.'.pathinfo($path, PATHINFO_EXTENSION), ['X-Content-Type-Options' => 'nosniff']);
    }
}
