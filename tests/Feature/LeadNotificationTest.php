<?php

namespace Tests\Feature;

use App\Jobs\SendLeadNotification;
use App\Mail\LeadReceived;
use App\Models\Lead;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Orchid\Support\Facades\Dashboard;
use Tests\TestCase;

class LeadNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK = ['request_type' => 'callback', 'phone' => '+79000000000', 'consent' => 'on'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Setting::set('email_admin', 'sales@example.test');
    }

    public function test_same_form_retry_records_one_lead_sketch_event_and_notification(): void
    {
        Mail::fake();
        Storage::fake('local');
        $this->withCredentials()->withCookie(config('session.cookie'), Str::random(40));
        $data = self::CALLBACK + ['submission_id' => (string) Str::uuid()];
        $post = fn () => $this->postJson('/feedback', $data + [
            'sketch' => UploadedFile::fake()->create('sketch.pdf', 10, 'application/pdf'),
        ])->assertCreated();
        $first = $post();
        $post()->assertJsonPath('message', $first->json('message'));
        $this->assertDatabaseCount('leads', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('site_statistics', 1);
        Mail::assertSent(LeadReceived::class, 1);
        $this->assertNotSame($data['submission_id'], $first->json('submission_id'));
        $this->postJson('/feedback', self::CALLBACK + ['submission_id' => $first->json('submission_id')])->assertCreated();
        $this->assertDatabaseCount('leads', 2);
        $this->withCookie(config('session.cookie'), Str::random(40))->postJson('/feedback', $data)->assertCreated();
        $this->assertDatabaseCount('leads', 3);
    }

    public function test_worker_uses_current_settings_and_skips_completed_mail(): void
    {
        Mail::fake();
        config(['queue.default' => 'database']);
        Setting::set('email_queue_enabled', true);
        $this->postJson('/feedback', [
            'request_type' => 'question', 'email' => 'customer@example.test', 'message' => 'Подскажите цену', 'consent' => true,
        ])->assertCreated();
        $lead = Lead::sole();
        $this->assertSame('queued', $lead->form_data['mail']);
        Mail::assertNothingSent();
        $payload = DB::table('jobs')->where('queue', 'notifications')->sole()->payload;
        $this->assertStringNotContainsString('customer@example.test', $payload);
        Setting::set('email_support', 'support@example.test');
        $job = Queue::connection('database')->pop('notifications');
        $job->fire();
        $this->assertSame('test', $lead->refresh()->form_data['mail']);
        (new SendLeadNotification($lead->id))->handle();
        $this->assertDatabaseCount('jobs', 0);
        Mail::assertSent(LeadReceived::class, fn ($mail) => $mail->hasTo('support@example.test'));
        Mail::assertSent(LeadReceived::class, 1);
    }

    public function test_log_channel_does_not_write_the_message_and_queue_failure_preserves_the_lead(): void
    {
        Mail::fake();
        config(['mail.default' => 'log']);
        $this->postJson('/feedback', self::CALLBACK)->assertCreated();
        $this->assertSame('test', Lead::sole()->form_data['mail']);
        Mail::assertNothingSent();
        config(['queue.default' => 'unavailable']);
        Setting::set('email_queue_enabled', true);
        app(\App\Services\SettingsService::class)->clearCache();
        $this->postJson('/feedback', self::CALLBACK)->assertCreated();
        $this->assertSame('failed', Lead::latest('id')->first()->form_data['mail']);
    }

    public function test_worker_hides_smtp_error_details_and_allows_retry_after_failure(): void
    {
        $lead = Lead::create(self::CALLBACK + [
            'name' => 'Проверка', 'form_data' => ['mail' => 'queued'],
        ]);
        $job = new SendLeadNotification($lead->id);
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('Timeout sales@example.test'));
        try {
            $job->handle();
            $this->fail('Обработчик должен сообщить очереди о сбое');
        } catch (\RuntimeException $error) {
            $this->assertStringNotContainsString('sales@example.test', $error->getMessage());
            $this->assertNull($error->getPrevious());
        }
        $this->assertSame('queued', $lead->refresh()->form_data['mail']);
        $job->failed();
        $this->assertSame('failed', $lead->refresh()->form_data['mail']);
        Setting::set('email_notifications_enabled', false);
        $job->handle();
        $this->assertSame('off', $lead->refresh()->form_data['mail']);
    }

    public function test_queue_is_opt_in_in_admin_panel(): void
    {
        $this->actingAs(User::factory()->create(['permissions' => Dashboard::getAllowAllPermission()->all()]));
        $this->get(route('platform.settings'))->assertOk()->assertSee('Отправлять через очередь');
        $this->post(route('platform.settings', ['method' => 'save']), [
            'settings' => ['email_queue_enabled' => '1'],
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Setting::get('email_queue_enabled'));
        $this->get(route('platform.settings'))->assertOk()->assertSee('settings[email_queue_enabled]');
    }
}
