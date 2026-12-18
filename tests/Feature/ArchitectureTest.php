<?php

namespace Tests\Feature;

use App\Contracts\HasCropperConfig;
use App\Contracts\SettingsRepositoryInterface;
use App\Enums\SettingGroup;
use App\Models\Setting;
use App\Orchid\ContentSection;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_sections_support_the_fields_required_by_the_editor_and_revisions(): void
    {
        foreach (array_keys(ContentSection::ALL) as $name) {
            $section = new ContentSection($name);
            if (! $section->hasMedia()) {
                continue;
            }

            $model = new $section->model;
            $this->assertContains('editorial_status', $model::EDITOR_FIELDS, $name);
            $this->assertContains('h1', $model::EDITOR_FIELDS, $name);
            $this->assertTrue(method_exists($model, 'detail'), $name);
            if ($model instanceof HasCropperConfig) {
                foreach ([$model::getPreviewConfig(), $model::getDetailConfig()] as $config) {
                    $this->assertGreaterThan(0, $config['width'], $name);
                    $this->assertGreaterThan(0, $config['height'], $name);
                }
            }
        }
    }

    public function test_settings_changes_reach_existing_readers_and_shared_cache(): void
    {
        $service = app(SettingsService::class);
        $repository = app(SettingsRepositoryInterface::class);
        Setting::set('site_name', 'Первый вариант');
        $this->assertSame('Первый вариант', $service->get('site_name'));
        Setting::set('site_name', 'После правки');
        $this->assertSame('После правки', $service->get('site_name'));
        $this->assertSame('После правки', $repository->findByKey('site_name')['value']);
        $this->assertTrue(Setting::remove('site_name'));
        $this->assertNull($repository->findByKey('site_name'));
        $this->assertSame('По умолчанию', $service->get('site_name', 'По умолчанию'));
        $this->assertFalse(Setting::remove('site_name'));
    }

    public function test_settings_reader_works_with_a_substitute_repository(): void
    {
        $entry = new Setting(['key' => 'site_name', 'value' => 'Проверка']);
        $repo = $this->createMock(SettingsRepositoryInterface::class);
        $repo->expects($this->exactly(2))->method('all')->willReturn(new Collection([$entry]));
        $repo->expects($this->once())->method('clearCache');
        $repo->expects($this->once())->method('getGroup')->with('contacts')->willReturn([]);
        $service = new SettingsService($repo);
        $this->assertSame('Проверка', $service->get('site_name'));
        $this->assertSame(['site_name' => 'Проверка', 'missing' => null], $service->getMultiple(['site_name', 'missing']));
        $this->assertSame([], $service->getGroup(SettingGroup::CONTACTS));
        $service->clearCache();
        $this->assertSame('резерв', $service->get('missing', 'резерв'));
    }
}
