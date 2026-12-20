<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchid\Support\Facades\Dashboard;
use Tests\TestCase;

class CrmIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['permissions' => Dashboard::getAllowAllPermission()->all()]));
    }

    private function save(Lead $lead, array $fields, ?string $version)
    {
        Dashboard::flushState();
        $form = ['lead' => $fields + [
            'name' => 'Тест', 'phone' => '+79000000001', 'request_type' => 'callback', 'priority' => 'low', 'status' => 'new',
        ]];
        if ($version !== null) {
            $form['lead_version'] = $version;
        }

        return $this->post(route('platform.leads.edit', [$lead, 'method' => 'save']), $form);
    }

    public function test_stale_form_does_not_cancel_conversion(): void
    {
        $lead = Lead::create(['name' => 'Тест', 'phone' => '+79000000001', 'request_type' => 'callback']);
        $version = $lead->refresh()->editVersion();
        $this->get(route('platform.leads.edit', $lead))->assertOk()->assertSee('value="'.$version.'"', false);

        Dashboard::flushState();
        $this->post(route('platform.leads.edit', [$lead, 'method' => 'convertToClient']))->assertRedirect();
        $clientId = $lead->refresh()->converted_to_client_id;
        $this->assertNotNull($clientId);

        $this->save($lead, ['status' => 'new'], $version)->assertSessionHasErrors('lead.status');
        $this->save($lead, ['status' => 'converted', 'name' => 'Старая вкладка'], $version)->assertSessionHasErrors('lead_version');
        $this->save($lead, ['status' => 'new'], null)->assertSessionHasErrors('lead.status');

        $lead->refresh();
        $this->assertSame(LeadStatus::CONVERTED, $lead->status);
        $this->assertSame($clientId, $lead->converted_to_client_id);
        $this->assertNotNull($lead->converted_at);
        $this->assertSame(100.0, (float) Lead::getConversionRate());

        // Обычная правка контакта у конвертированной заявки разрешена и не меняет статус.
        $this->save($lead, ['status' => 'converted', 'name' => 'Новое имя'], $lead->editVersion())->assertSessionHasNoErrors();
        $this->assertSame('Новое имя', $lead->refresh()->name);
        $this->assertSame(LeadStatus::CONVERTED, $lead->status);
        $this->assertDatabaseCount('clients', 1);
    }

    public function test_task_deadline_is_overdue_only_after_the_due_day_and_while_open(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 21)->setTime(12, 0));
        $lead = Lead::create(['name' => 'Тест', 'phone' => '+79000000001', 'request_type' => 'callback']);
        $task = fn (?string $due, string $status = 'pending') => $lead->tasks()->create([
            'title' => 'Задача', 'priority' => 'medium', 'due_date' => $due, 'status' => $status,
        ]);

        $this->assertFalse($task('2026-12-21')->isOverdue(), 'сегодня');
        $this->assertTrue($task('2026-12-20')->isOverdue(), 'вчера');
        $this->assertFalse($task('2026-12-22')->isOverdue(), 'завтра');
        $this->assertFalse($task(null)->isOverdue(), 'без срока');
        $this->assertTrue($task('2026-12-20', 'in_progress')->isOverdue(), 'в работе');
        $this->assertFalse($task('2026-12-20', 'cancelled')->isOverdue(), 'отменена');
        $this->assertFalse($task('2026-12-20', 'completed')->isOverdue(), 'выполнена');

        $today = $task('2026-12-21')->fresh();
        $this->travelTo(now()->setDate(2026, 12, 21)->setTime(23, 59, 59));
        $this->assertFalse($today->isOverdue(), 'до полуночи');
        $this->travelTo(now()->setDate(2026, 12, 22)->setTime(0, 0, 1));
        $this->assertTrue($today->isOverdue(), 'после полуночи');

        $today->complete();
        $completedAt = $today->fresh()->completed_at;
        $this->travel(2)->hours();
        $today->fresh()->complete();
        $this->assertEquals($completedAt, $today->fresh()->completed_at);

        $cancelled = $task('2026-12-20', 'cancelled');
        $cancelled->complete();
        $this->assertNull($cancelled->fresh()->completed_at);
        $this->assertSame('cancelled', $cancelled->fresh()->status->value);

        $this->get(route('platform.leads.edit', $lead))->assertOk()->assertSee('text-danger', false);
    }

    public function test_export_streams_all_filtered_leads_in_stable_order(): void
    {
        $now = now()->startOfSecond();
        $rows = [];
        foreach (range(1, 1100) as $i) {
            $rows[] = ['lead_number' => sprintf('LEAD-T-%04d', $i), 'name' => $i === 7 ? '=СУММ(A1)' : "Клиент $i", 'phone' => '+7900'.$i,
                'request_type' => 'callback', 'status' => $i % 2 ? 'new' : 'closed', 'priority' => 'low',
                'created_at' => $now->copy()->subMinutes(intdiv($i, 2)), 'updated_at' => $now];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            \Illuminate\Support\Facades\DB::table('leads')->insert($chunk);
        }

        $selects = 0;
        \Illuminate\Support\Facades\DB::listen(function ($query) use (&$selects) {
            if (str_starts_with(strtolower($query->sql), 'select') && str_contains($query->sql, '"leads"')) {
                $selects++;
            }
        });
        $response = $this->get(route('platform.leads.export', ['filter' => ['status' => 'new']]))->assertOk();
        $this->assertStringContainsString('attachment; filename=leads_export_', $response->headers->get('Content-Disposition'));
        $csv = $response->streamedContent();
        $this->assertGreaterThanOrEqual(2, $selects, 'выгрузка читается порциями');

        $lines = array_values(array_filter(explode("\n", trim(substr($csv, 3)))));
        $this->assertCount(551, $lines);
        $numbers = array_map(fn ($line) => str_getcsv($line, ';', '"', '')[1], array_slice($lines, 1));
        $expected = collect($rows)->filter(fn ($row) => $row['status'] === 'new')
            ->sortBy([['created_at', 'desc'], ['lead_number', 'desc']])->pluck('lead_number')->values()->all();
        $this->assertSame($expected, $numbers);
        $this->assertStringContainsString(";'=СУММ(A1);", $csv);
    }

    public function test_user_roles_change_only_when_the_roles_block_is_submitted(): void
    {
        $role = \Orchid\Platform\Models\Role::create(['name' => 'Редактор', 'slug' => 'editor', 'permissions' => ['platform.products.view' => true]]);
        $user = User::factory()->create(['permissions' => ['platform.index' => true]]);
        $user->roles()->attach($role);
        $save = function (array $user) use (&$target) {
            Dashboard::flushState();

            return $this->post(route('platform.systems.users.edit', [$target, 'method' => 'save']), ['user' => $user + [
                'name' => 'Сотрудник', 'email' => $target->email,
            ]]);
        };
        $target = $user;

        // Частичная форма без блока ролей и без прав сохраняет прежние роли и права.
        $save([])->assertSessionHasNoErrors();
        $this->assertSame([$role->id], $user->roles()->pluck('id')->all());
        $this->assertTrue($user->refresh()->hasAccess('platform.index'));
        $this->assertSame('Сотрудник', $user->name);

        // Форма с блоком ролей и пустым выбором снимает последнюю роль.
        Dashboard::flushState();
        $this->get(route('platform.systems.users.edit', $user))->assertOk()->assertSee('name="user[roles_present]"', false);
        $save(['roles_present' => '1'])->assertSessionHasNoErrors();
        $this->assertSame([], $user->roles()->pluck('id')->all());
        $save(['roles' => [$role->id]])->assertSessionHasNoErrors();
        $this->assertSame([$role->id], $user->roles()->pluck('id')->all());

        // Удалить себя по-прежнему нельзя.
        Dashboard::flushState();
        $this->post(route('platform.systems.users.edit', [auth()->user(), 'method' => 'remove']));
        $this->assertModelExists(auth()->user());
    }

    public function test_concurrent_edit_is_reported_and_keeps_newer_data(): void
    {
        $lead = Lead::create(['name' => 'Тест', 'phone' => '+79000000001', 'request_type' => 'callback']);
        $first = $lead->refresh()->editVersion();
        $this->save($lead, ['phone' => '+79000000002'], $first)->assertSessionHasNoErrors();

        $this->save($lead, ['name' => 'Старая вкладка'], $first)
            ->assertSessionHasErrors('lead_version')
            ->assertSessionHasInput('lead.name', 'Старая вкладка');
        $this->assertSame('+79000000002', $lead->refresh()->phone);
        $this->assertSame('Тест', $lead->name);
    }
}
