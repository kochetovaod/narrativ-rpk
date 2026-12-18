<?php

namespace Tests\Feature;

use App\Mail\LeadReceived;
use App\Models\Lead;
use App\Models\Setting;
use App\Models\SiteStatistic;
use App\Models\Slider;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Orchid\Support\Facades\Dashboard;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['permissions' => Dashboard::getAllowAllPermission()->all()])->save();
        $this->actingAs($user);

        return $user;
    }

    private function save(array $settings)
    {
        Dashboard::flushState();

        $route = str_starts_with(array_key_first($settings), 'hero_') ? 'platform.cover' : 'platform.settings';

        return $this->post(route($route, ['method' => 'save']), compact('settings'));
    }

    private function configure(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::set($key, $value);
        }
        app(SettingsService::class)->clearCache();
    }

    public function test_maintenance_protects_pages_and_forms_but_not_dashboard(): void
    {
        $this->configure(['maintenance_mode' => true, 'maintenance_message' => 'Проводим работы']);
        $this->get('/')->assertStatus(503)->assertSee('Проводим работы')->assertDontSee('bridge1');
        $this->get('/catalog')->assertStatus(503);
        $this->postJson('/feedback', [])->assertStatus(503);
        $this->get(route('platform.login'))->assertOk();
        $this->actingAs(User::factory()->create())->get('/')->assertStatus(503);
        $this->admin();
        $this->get('/')->assertOk()->assertSee('bridge1');
        $this->get(route('platform.settings'))->assertOk()->assertSee('Обложка и слайдер');
        $this->assertDatabaseCount('site_statistics', 0);
    }

    public function test_maintenance_can_be_limited_to_one_dashboard_user(): void
    {
        $owner = $this->admin();
        $this->save(['maintenance_mode' => 1, 'maintenance_user_id' => $owner->id, 'hero_video' => null])
            ->assertSessionHasNoErrors();
        $this->get('/')->assertOk();
        $this->admin();
        $this->get('/')->assertStatus(503);
        $this->get(route('platform.settings'))->assertOk()->assertSee($owner->email);
        $this->save(['maintenance_user_id' => 0])->assertSessionHasNoErrors();
        $this->get('/')->assertOk();
    }

    public function test_number_collision_retries_only_the_insert(): void
    {
        Mail::fake();
        $this->configure(['email_sales' => 'office@example.test', 'email_notifications_enabled' => true]);
        $existing = Lead::create(['request_type' => 'callback', 'phone' => '+79000000000', 'name' => 'Тест']);
        $attempt = 0;
        Lead::creating(function (Lead $lead) use ($existing, &$attempt) {
            if (++$attempt === 1) {
                $lead->lead_number = $existing->lead_number;
            }
        });
        $this->postJson('/feedback', ['request_type' => 'callback', 'phone' => '+79000000001', 'consent' => true])
            ->assertCreated();
        $this->assertSame(2, $attempt);
        $this->assertDatabaseCount('leads', 2);
        $this->assertDatabaseCount('site_statistics', 1);
        Mail::assertSent(LeadReceived::class, 1);
    }

    public function test_website_lead_can_be_assigned_commented_and_closed(): void
    {
        Mail::fake();
        $this->postJson('/feedback', [
            'request_type' => 'calculate', 'name' => 'Анна', 'phone' => '+79000000000',
            'consent' => true, 'message' => 'Нужна вывеска', 'status' => 'closed',
        ])->assertCreated();
        $lead = Lead::sole();
        $this->assertSame('new', $lead->status->value);
        $user = $this->admin();
        $this->get(route('platform.leads.list', ['filter' => ['status' => 'new']]))->assertSee($lead->lead_number);
        $edit = route('platform.leads.edit', $lead);
        $this->get($edit)->assertOk()->assertSee('Нужна вывеска')->assertSee('Новый комментарий');
        $url = route('platform.leads.edit', [$lead, 'method' => 'save']);
        $fields = [
            'name' => 'Анна', 'phone' => $lead->phone, 'request_type' => 'calculate', 'priority' => 'urgent',
            'assigned_to' => $user->id, 'status' => 'in_progress', 'manager_notes' => 'Замер',
            'next_call_at' => '2027-02-05 10:00:00',
        ];
        $this->post($url, ['lead' => $fields, 'comment' => 'Назначен выезд'])->assertSessionHasNoErrors();
        $this->assertSame('urgent', $lead->refresh()->priority->value);
        $this->assertTrue($lead->assignedTo->is($user));
        $this->assertNotNull($lead->assigned_at);
        $this->assertSame($user->id, $lead->processed_by);
        $this->assertSame('Назначен выезд', $lead->statusHistory()->sole()->comment);
        $this->post($url, ['lead' => $fields, 'comment' => '<b>Согласовано</b>'])->assertSessionHasNoErrors();
        $fields['status'] = 'closed';
        $fields['next_call_at'] = null;
        $this->post($url, ['lead' => $fields, 'comment' => 'Получена оплата'])->assertSessionHasNoErrors();
        $this->assertSame('closed', $lead->refresh()->status->value);
        $this->assertSame('Нужна вывеска', $lead->message);
        $this->assertSame(3, $lead->statusHistory()->where('created_by', $user->id)->count());
        $this->get($edit)->assertSee('Получена оплата')->assertSee('Назначен выезд')->assertDontSee('<b>Согласовано</b>', false);
        $this->actingAs(User::factory()->create(['permissions' => ['platform.index' => true, 'platform.leads.view' => true]]));
        $this->get($edit)->assertOk()->assertDontSee('Новый комментарий');
        $this->post($url, ['lead' => $fields, 'comment' => 'Подмена'])->assertForbidden();
    }

    public function test_guest_tracking_respects_preferences_and_settings(): void
    {
        $this->withHeader('DNT', '1')->get('/request')->assertOk();
        $this->withHeader('DNT', '0')->withHeader('User-Agent', 'ExampleBot')->get('/request')->assertOk();
        $this->configure(['traffic_enabled' => false]);
        $this->withHeader('User-Agent', 'Browser')->get('/request')->assertOk();
        $this->assertDatabaseCount('site_statistics', 0);
    }

    public function test_sketch_is_private_and_contact_is_saved_and_mailed(): void
    {
        Storage::fake('local');
        Mail::fake();
        $this->configure(['email_sales' => 'leads@example.test', 'email_notifications_enabled' => true]);
        $this->get('/request?secret=private')->assertOk();
        $data = ['consent' => 'on', 'name' => 'Ирина', 'request_type' => 'calculate', 'phone' => '+7 900 000 00 01', 'message' => 'Стелла'];
        $this->postJson('/feedback', $data+['website' => 'spam'])->assertUnprocessable();
        $this->postJson('/feedback', $data+['sketch' => UploadedFile::fake()->create('payload.php')])->assertUnprocessable();
        $this->postJson('/feedback', $data+['sketch' => UploadedFile::fake()->image('photo.png')])->assertCreated();
        $lead = Lead::sole();
        $this->assertSame('new', $lead->status->value);
        $this->assertSame('Стелла', $lead->message);
        Storage::disk('local')->assertExists($lead->form_data['sketch']);
        Mail::assertSent(LeadReceived::class, fn ($mail) => $mail->hasTo('leads@example.test') && str_contains($mail->render(), $lead->lead_number));
        $this->assertDatabaseHas('site_statistics', ['event_type' => 'page_view', 'page_url' => '/request']);
        $this->assertDatabaseHas('site_statistics', ['event_type' => 'form_submit', 'page_url' => '/request']);
        $this->assertNotSame(session()->getId(), SiteStatistic::first()->session_id);
        $url = route('platform.leads.sketch', $lead);
        $this->get($url)->assertRedirect();
        $this->actingAs(User::factory()->create(['permissions' => ['platform.index' => true]]))->get($url)->assertForbidden();
        $this->admin();
        $this->get($url)->assertDownload('sketch.png');
        $this->get(route('platform.leads.edit', $lead))->assertOk()->assertSee('Скачать файл');
        $this->get(route('platform.analytics'))->assertOk()->assertSee('/request')->assertDontSee('secret=private');
    }

    public function test_mail_failure_does_not_drop_the_lead_and_question_can_be_processed(): void
    {
        $this->configure(['email_admin' => 'test@example.test']);
        Mail::shouldReceive('to')->twice()->andThrow(new \RuntimeException('Test offline'));
        $this->postJson('/feedback', ['request_type' => 'callback', 'phone' => '+79000000000', 'consent' => true])->assertCreated();
        $this->assertSame('failed', Lead::sole()->form_data['mail']);
        $this->postJson('/feedback', ['request_type' => 'question', 'message' => 'Как заказать?', 'email' => 'question@example.test', 'consent' => true])->assertCreated();
        $question = Lead::where('request_type', 'question')->sole();
        $this->admin();
        $this->post(route('platform.leads.edit', [$question, 'method' => 'save']), ['lead' => [
            'name' => $question->name, 'email' => $question->email, 'phone' => '', 'request_type' => 'question',
            'status' => 'in_progress', 'priority' => 'medium',
        ]])->assertSessionHasNoErrors();
        $this->assertSame('in_progress', $question->refresh()->status->value);
    }

    public function test_tool_access_estimate_and_submission_use_admin_rates(): void
    {
        Mail::fake();
        $this->get('/calc')->assertNotFound();
        $this->get('/primerka')->assertNotFound();
        $this->configure(['calc_enabled' => true, 'rate_letters' => 100, 'rate_install' => 500, 'rate_box' => 2000, 'rate_neon' => 1500]);
        $this->get('/calc')->assertOk()->assertDontSee('href="'.route('primerka').'"', false);
        $data = ['tool' => 'calc', 'sign' => ['kind' => 'letters', 'text' => 'А Б', 'height' => 20, 'width' => 100, 'count' => 2,
            'font' => 'Georgia', 'color' => '#aa1122', 'install' => 1]];
        $this->postJson('/sign-estimate', $data)->assertOk()->assertJsonPath('cost', 8500);
        $data['sign']['kind']='box';
        $this->postJson('/sign-estimate', $data)->assertJsonPath('cost', 1300);
        $data['sign']['kind']='neon';
        $data['sign']['length']=2;
        $data['tool']='primerka';
        $this->postJson('/sign-estimate', $data)->assertNotFound();
        $this->configure(['primerka_enabled' => true]);
        $this->get('/primerka')->assertOk()->assertSee('<canvas', false);
        $this->postJson('/sign-estimate', $data)->assertJsonPath('cost', 6500);
        $this->postJson('/feedback', $data+['name' => 'Олег', 'phone' => '+79000000000', 'request_type' => 'calculate', 'consent' => true, 'cost' => 1])->assertCreated();
        $this->assertStringContainsString('6 500 ₽', Lead::sole()->message);
        $this->configure(['rate_neon' => 0]);
        $this->postJson('/sign-estimate', $data)->assertJsonPath('price', 'По запросу');
    }

    public function test_faq_shows_published_answers_in_editor_order(): void
    {
        \App\Models\Page::forceCreate(['title' => 'FAQ', 'slug' => 'faq', 'active' => true]);
        $category = \App\Models\FaqCategory::forceCreate(['title' => 'Заказ', 'excerpt' => 'arrow', 'active' => true]);
        foreach ([2, 1, 3] as $sort) {
            $category->questions()->forceCreate([
                'title' => 'Вопрос '.$sort, 'excerpt' => 'Ответ '.$sort, 'sort' => $sort, 'active' => $sort !== 3,
            ]);
        }
        $this->get('/faq')->assertOk()->assertSeeInOrder(['Вопрос 1', 'Ответ 1', 'Вопрос 2', 'Ответ 2'])
            ->assertDontSee('Ответ 3');
    }

    public function test_admin_controls_cover_modes_and_max(): void
    {
        $this->admin();
        Storage::fake('public');
        Storage::disk('public')->put('test/photo.png', 'photo');
        Storage::disk('public')->put('test/film.mp4', 'video');
        $image = DB::table('attachments')->insertGetId(['mime' => 'image/png', 'name' => 'photo', 'original_name' => 'photo.png', 'extension' => 'png', 'path' => 'test/']);
        $video = DB::table('attachments')->insertGetId(['mime' => 'video/mp4', 'name' => 'film', 'original_name' => 'film.mp4', 'extension' => 'mp4', 'path' => 'test/']);
        $slide = Slider::forceCreate(['title' => 'Собственная подпись', 'preview_id' => $image, 'active' => true]);
        $this->get(route('platform.cover'))->assertOk()->assertSee('Собственная подпись')->assertSee('Слайды и порядок');
        $this->save(['social_max' => 'https://max.ru/example'])->assertSessionHasNoErrors();
        $this->save(['hero_mode' => 'image', 'hero_image' => $image, 'hero_link_url' => '#products'])->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertSee('max.ru/example')->assertSee('photo.png')->assertDontSee('data-bridge', false);
        $this->save(['hero_mode' => 'captions', 'hero_slides' => [$slide->id]])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Собственная подпись')->assertSee('bridge--custom');
        $this->save(['hero_mode' => 'gallery', 'hero_slides' => [$slide->id]])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('bridge--gallery')->assertDontSee('class="bridge__title"', false);
        $second = Slider::forceCreate(['title' => 'Второй баннер', 'preview_id' => $image, 'active' => true]);
        $this->save(['hero_mode' => 'captions', 'hero_slides' => [$second->id, $slide->id]])->assertSessionHasNoErrors();
        $this->get('/')->assertSeeInOrder(['Второй баннер', 'Собственная подпись']);
        $this->get(route('platform.cover'))->assertSeeInOrder(['Второй баннер', 'Собственная подпись']);
        $this->save(['hero_mode' => 'gallery', 'hero_slides' => []])->assertSessionHasErrors('settings.hero_slides');
        $this->save(['hero_mode' => 'video', 'hero_video' => $video])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('<video', false)->assertSee('film.mp4');
        $this->save(['hero_mode' => 'frame', 'hero_frame' => 'https://example.test/cover'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('<iframe', false)->assertSee('sandbox=');
        $this->save(['hero_mode' => 'svg', 'hero_svg' => '<svg xmlns="http://www.w3.org/2000/svg"><circle r="10"/></svg>'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('data:image/svg+xml;base64,', false);
        $this->save(['hero_mode' => 'svg', 'hero_svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>', 'hero_frame' => 'javascript:bad', 'hero_link_url' => 'javascript:bad'])->assertSessionHasErrors(['settings.hero_svg', 'settings.hero_frame', 'settings.hero_link_url']);
    }

    public function test_page_settings_isolate_replacements_and_ordered_rows(): void
    {
        $this->admin();
        $key = 'ui_text_'.sha1('Продукция');
        $this->get(route('platform.interface', ['section' => 'home']))->assertOk()
            ->assertSee('Бесплатная консультация и замер')->assertSee($key)->assertSee('ui_svg_pages-home1-1');
        $url = route('platform.interface', ['section' => 'home', 'method' => 'save']);
        $data = ['rows_present' => 1, 'ui' => [$key => 'Витрина главной'], 'pairs' => [
            4 => ['text' => 'Быстро', 'icon' => 'arrow'], 2 => ['text' => 'Без наценки', 'icon' => ''],
        ]];
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Витрина главной')->assertSeeInOrder(['Быстро', 'Без наценки'])
            ->assertDontSee('Бесплатная консультация и замер');
        $this->get('/request')->assertOk()->assertDontSee('Витрина главной')->assertDontSee('Без наценки');
        $this->get(route('platform.interface', ['section' => 'home']))->assertOk()->assertSee('Витрина главной');
        $data['pairs'][2]['icon'] = 'bad';
        $this->post($url, $data)->assertSessionHasErrors('pairs.2.icon');
        $this->post($url, ['rows_present' => 1, 'reset_rows' => 1, 'ui' => [$key => null]])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Бесплатная консультация и замер')->assertDontSee('Витрина главной');
        foreach (array_keys(\App\Services\InterfaceCatalog::PAGES) as $section) {
            $this->get(route('platform.interface', compact('section')))->assertOk()->assertSee('Добавить строку');
        }
    }

    public function test_tools_have_separate_settings_and_check_permissions(): void
    {
        $this->admin();
        foreach (['calculator', 'fitting', 'cover'] as $screen) {
            $this->get(route('platform.'.$screen))->assertOk()->assertSee('Перейти на сайт');
        }
        $this->get(route('platform.settings'))->assertDontSee('settings[calc_enabled]', false);
        $this->post(route('platform.calculator', ['method' => 'save']), ['settings' => [
            'calc_enabled' => 1, 'rate_box' => 4500, 'primerka_enabled' => 1,
        ]])->assertSessionHasNoErrors();
        $this->assertFalse(Setting::has('primerka_enabled'));
        $this->get('/calc')->assertOk();
        $this->get('/primerka')->assertNotFound();
        $this->post(route('platform.fitting', ['method' => 'save']), ['settings' => [
            'primerka_enabled' => 1, 'rate_box' => 15,
        ]])->assertSessionHasNoErrors();
        $this->get('/primerka')->assertOk();
        $this->assertSame(4500, setting('rate_box'));
        $this->actingAs(User::factory()->create(['permissions' => ['platform.index' => true]]));
        foreach (['calculator', 'fitting', 'cover', 'interface'] as $screen) {
            $this->get(route('platform.'.$screen))->assertForbidden();
            $this->post(route('platform.'.$screen, ['method' => 'save']))->assertForbidden();
        }
    }

    public function test_editable_interface_escapes_text_and_rejects_active_svg(): void
    {
        $this->admin();
        $key = 'ui_text_'.sha1('Продукция');
        $this->get(route('platform.interface'))->assertOk()->assertSee($key)->assertSee('ui_svg_social_max');
        $url = route('platform.interface', ['method' => 'save']);
        $this->post($url, ['ui' => [$key => '<b>Витрина</b>', 'ui_svg_social_max' => '<svg xmlns="http://www.w3.org/2000/svg" onload="bad()"/>']])->assertSessionHasErrors('ui.ui_svg_social_max');
        $this->assertFalse(Setting::has($key));
        $this->assertNull(setting($key));
        $this->post($url, ['ui' => [$key => '<b>Витрина</b>', 'ui_svg_partials-header-moon' => '<svg xmlns="http://www.w3.org/2000/svg"><circle r="12"/></svg>']])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('<b>Витрина</b>')->assertDontSee('<b>Витрина</b>', false)->assertSee('data:image/svg+xml;base64,', false);
        $this->get(route('platform.interface'))->assertSee('Витрина');
        $this->post($url, ['ui' => [$key => null]])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Продукция');
    }
}
