<?php

namespace Tests\Feature;

use App\Enums\LeadPriority;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Orchid\Platform\Models\Role;
use Orchid\Support\Facades\Dashboard;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_demo_accounts_are_local_only_and_existing_users_are_untouched(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, AdminUserSeeder::class]);
        $this->assertDatabaseCount('users', 2);
        $manager = User::where('email', 'manager@example.test')->sole();
        $this->assertTrue($manager->hasAccess('platform.leads.view'));
        $this->assertFalse($manager->hasAccess('platform.settings.manage'));
        $manager->roles()->detach();
        $manager->update(['name' => 'Реальный менеджер']);
        $password = $manager->password;
        $role = Role::where('slug', 'manager')->sole();
        $role->update(['name' => 'Другая роль']);
        $this->seed([RolesAndPermissionsSeeder::class, AdminUserSeeder::class]);
        $this->assertSame($password, $manager->refresh()->password);
        $this->assertSame('Реальный менеджер', $manager->name);
        $this->assertCount(0, $manager->roles);
        $this->assertSame('Другая роль', $role->refresh()->name);
        $this->app['env'] = 'production';
        try {
            (new AdminUserSeeder)->run();
            $this->fail('В production нельзя создавать демонстрационных пользователей');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('локально', $e->getMessage());
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_private_settings_and_upgrade_do_not_disclose_secrets(): void
    {
        $this->actingAs(User::factory()->create(['permissions' => Dashboard::getAllowAllPermission()->all()]));
        $url = route('platform.settings', ['method' => 'save']);
        $this->post($url, ['settings' => ['telegram_bot_token' => 'private-token', 'contact_email' => 'bad']])
            ->assertSessionHasErrors('settings.contact_email');
        $this->assertNull(session()->getOldInput('settings.telegram_bot_token'));
        $this->post($url, ['settings' => ['telegram_bot_token' => 'private-token']])->assertSessionHasNoErrors();
        $row = Setting::where('key', 'telegram_bot_token')->sole();
        $this->assertStringNotContainsString('private-token', $row->value);
        $this->assertSame('private-token', setting('telegram_bot_token'));
        $this->assertSame('••••••', $row->display_value);
        $this->assertArrayNotHasKey('telegram_bot_token', Setting::export());
        DB::table('settings')->where('id', $row->id)->update(['value' => 'legacy']);
        $this->artisan('settings:encrypt-secrets')->expectsOutput('Нужно зашифровать записей — 1')->assertSuccessful();
        $this->assertSame('legacy', $row->refresh()->value);
        $this->artisan('settings:encrypt-secrets --apply')->assertSuccessful();
        $encrypted = $row->refresh()->value;
        $this->assertNotSame('legacy', $encrypted);
        $this->artisan('settings:encrypt-secrets --apply')->expectsOutput('Зашифровано записей — 0')->assertSuccessful();
        $this->assertSame($encrypted, $row->refresh()->value);
        $this->assertSame('legacy', setting('telegram_bot_token'));
    }

    public function test_overdue_uses_the_same_deadlines_as_cards(): void
    {
        $this->freezeSecond();
        foreach (LeadPriority::cases() as $priority) {
            foreach ([-1, 0, 1] as $seconds) {
                $lead = Lead::forceCreate([
                    'name' => 'Тест', 'phone' => '+79000000001', 'request_type' => 'callback',
                    'created_at' => now()->subHours($priority->maxResponseHours())->subSeconds($seconds),
                    'priority' => $priority, 'status' => LeadStatus::QUALIFIED,
                ]);
                $this->assertSame($seconds > 0, $lead->is_overdue);
                $this->assertSame($lead->is_overdue, Lead::overdue()->whereKey($lead)->exists());
            }
        }
        $this->assertSame(4, Lead::overdue()->count());
        $leads = Lead::overdue()->get();
        $leads[0]->update(['processed_at' => now()]);
        $leads[1]->update(['status' => 'closed']);
        $this->assertSame(2, Lead::overdue()->count());
        $this->actingAs(User::factory()->create(['permissions' => Dashboard::getAllowAllPermission()->all()]));
        $this->get(route('platform.leads.list', ['overdue' => 1]))->assertOk()
            ->assertSee($leads[2]->lead_number)->assertDontSee($leads[1]->lead_number);
    }

    public function test_conversion_requires_explicit_action_and_does_not_duplicate_clients(): void
    {
        $this->actingAs(User::factory()->create(['permissions' => Dashboard::getAllowAllPermission()->all()]));
        $lead = Lead::create(['name' => 'Тест', 'phone' => '+79000000001', 'request_type' => 'callback']);
        $this->post(route('platform.leads.edit', [$lead, 'method' => 'save']), ['lead' => [
            'name' => 'Тест', 'phone' => $lead->phone, 'request_type' => 'callback', 'priority' => 'low', 'status' => 'converted',
        ]])->assertSessionHasErrors('lead.status');
        $this->assertSame(LeadStatus::NEW, $lead->refresh()->status);
        $url = route('platform.leads.edit', [$lead, 'method' => 'convertToClient']);
        $this->post($url)->assertRedirect();
        $this->post($url)->assertRedirect();
        $this->assertSame(LeadStatus::CONVERTED, $lead->refresh()->status);
        $this->assertNotNull($lead->converted_to_client_id);
        $this->assertDatabaseCount('clients', 1);
    }
}
