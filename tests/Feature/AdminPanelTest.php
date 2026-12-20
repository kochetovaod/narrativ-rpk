<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\Lead;
use App\Models\Portfolio;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SEO;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Orchid\ContentSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchid\Support\Facades\Dashboard;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $user->forceFill(['permissions' => Dashboard::getAllowAllPermission()->all()])->save();
        $this->actingAs($user);
    }

    private function submit(string $route, array $data, ?int $id = null, string $method = 'save')
    {
        Dashboard::flushState();
        $params = $id === null ? [] : [$id];
        $params['method'] = $method;

        return $this->post(route('platform.'.$route, $params), $data);
    }

    public function test_content_round_trip(): void
    {
        $this->withoutExceptionHandling();
        $ids = [];
        $names = ['product-categories', 'product-filters', 'filter-values', 'blog-categories', 'tags', 'employees', 'faq-categories', 'clients', 'services', 'products'];
        foreach (array_unique([...$names, ...array_keys(ContentSection::ALL)]) as $name) {
            Dashboard::flushState();
            $section = new ContentSection($name);
            $field = $section->labelField();
            $url = route($section->route('list'));
            $this->get(route($section->route('create')))->assertOk();
            $row = [$field => 'Тест '.$name];
            if ($section->hasSort()) {
                $row += ['active' => 1, 'sort' => 3];
            }
            $row += match ($name) {
                'knowledge' => ['topic' => 'terms', 'content' => 'Словарь'],
                'product-filters' => ['category_id' => $ids['product-categories'], 'code' => 'wood', 'type' => 'checkbox'],
                'filter-values' => ['filter_id' => $ids['product-filters']],
                'services' => ['price_from' => 225, 'guarantee' => 'Год', 'properties' => [['key' => 'Размер', 'value' => '5 м']]],
                'products' => ['category_id' => $ids['product-categories'], 'price_from' => 210, 'filterValues' => [$ids['filter-values']],
                    'properties' => [['key' => 'Высота', 'value' => '10 см']]],
                'portfolio' => ['client_id' => $ids['clients'], 'services' => [$ids['services']], 'products' => [$ids['products']], 'city' => 'Самара'],
                'equipment' => ['category' => 'laser', 'manufacturer' => 'Производитель', 'year' => 2020],
                'blogs' => ['category_id' => $ids['blog-categories'], 'tags' => [$ids['tags']], 'author_id' => $ids['employees']],
                'faqs' => ['category_id' => $ids['faq-categories'], 'excerpt' => 'Ответ'],
                default => [],
            };
            $form = [$section->key => $row];
            if ($section->hasMedia()) {
                $form[$section->key] += ['content' => '<p>Описание</p>', 'published_at' => '2026-01-02 00:00:00'];
            }
            if ($section->hasSeo()) {
                $form['seo'] = ['title' => 'Заголовок '.$name, 'robots' => 'index, follow'];
            }
            $this->submit("$name.create", $form)->assertRedirect($url);
            $record = $section->model::where($field, $row[$field])->sole();
            $ids[$name] = $record->id;
            $this->get($url)->assertOk()->assertSee($row[$field]);
            $edit = route($section->route('edit'), $record->id);
            $this->get($edit)->assertOk()->assertSee($row[$field]);
            if ($section->hasSeo()) {
                $this->assertSame('Заголовок '.$name, $record->seo->title);
            }
            $form[$section->key][$field] = 'Обновлено '.$name;
            $this->submit("$name.edit", $form + ['redirect' => 'edit'], $record->id)->assertRedirect($edit);
            $this->assertSame('Обновлено '.$name, $record->refresh()->$field);
        }

        $this->assertSame('10 см', Product::first()->properties['Высота']);
        $this->assertCount(1, Product::first()->filterValues);
        $this->assertCount(1, Product::first()->portfolios);
        $this->assertCount(1, Portfolio::first()->services);
        $this->assertCount(1, \App\Models\Blog::first()->tags);
        $this->get(route('platform.seo.list'))->assertOk();
        $this->get(route('platform.seo.edit', SEO::first()))->assertOk();

        foreach (array_reverse($ids, true) as $name => $id) {
            $section = new ContentSection($name);
            $this->submit("$name.edit", [], $id, 'remove')->assertRedirect(route($section->route('list')));
            $this->assertNull($section->model::find($id));
        }
    }

    public function test_system_pages(): void
    {
        $this->withoutExceptionHandling();
        foreach (['main', 'analytics', 'settings', 'profile', 'systems.users', 'systems.users.create', 'systems.roles', 'systems.roles.create', 'leads.list', 'leads.create', 'seo.list', 'seo.create'] as $name) {
            $this->get(route('platform.'.$name))->assertOk();
        }
    }

    public function test_crm_workflow(): void
    {
        $this->withoutExceptionHandling();
        $service = Service::forceCreate(['title' => 'Монтаж вывески']);
        $row = ['service_id' => $service->id, 'name' => 'Тест', 'phone' => '+7 (000) 000-00-00', 'status' => 'new', 'priority' => 'medium',
            'request_type' => 'callback', 'preferred_contact' => 'phone', 'company_name' => 'Тест Компания',
            'budget_from' => 1050, 'manager_notes' => 'Заметка', 'desired_time' => '12:30', 'assigned_to' => auth()->id()];
        $this->submit('leads.create', ['lead' => $row])->assertRedirect();
        $lead = Lead::sole();
        $this->assertSame('Заметка', $lead->manager_notes);
        $url = route('platform.leads.edit', $lead);
        $this->get($url)->assertOk()->assertSee('name="lead[status]"', false)->assertSee('Монтаж вывески');
        $this->assertTrue($lead->service->is($service));
        $row['status'] = 'in_progress';
        $this->submit('leads.edit', ['lead' => $row], $lead->id)->assertRedirect();
        $this->assertSame('in_progress', $lead->statusHistory()->sole()->new_status->value);
        $this->submit('leads.edit', ['task' => ['title' => 'Позвонить', 'priority' => 'medium']], $lead->id, 'createTask')->assertRedirect();
        $this->get($url)->assertOk()->assertSee('Позвонить');
        $task = $lead->tasks()->sole();
        $this->submit('leads.edit', ['task' => $task->id], $lead->id, 'completeTask')->assertRedirect();
        $this->assertSame('completed', $task->refresh()->status->value);
        $this->get(route('platform.leads.list'))->assertOk()->assertSee($lead->lead_number);
        $this->assertStringContainsString($lead->lead_number, $this->get(route('platform.leads.export'))->assertOk()->streamedContent());
        $this->assertStringNotContainsString($lead->lead_number, $this->get(route('platform.leads.export', ['filter' => ['status' => 'new']]))->assertOk()->streamedContent());
        $this->submit('leads.edit', [], $lead->id, 'convertToClient')->assertRedirect();
        $this->assertSame('Тест Компания', $lead->refresh()->convertedToClient->title);
        $this->assertFalse((bool) $lead->convertedToClient->active);
        $this->submit('leads.edit', [], $lead->id, 'delete')->assertRedirect();
        $this->assertSoftDeleted($lead);
    }

    public function test_settings_and_seo(): void
    {
        $this->withoutExceptionHandling();
        Setting::set('about.hero.title', 'Прежний текст', \App\Enums\SettingType::TEXT, \App\Enums\SettingGroup::CONTENT);
        Setting::set('telegram_bot_token', 'test-secret');
        $this->get(route('platform.settings'))->assertOk()->assertSee('Прежний текст')->assertDontSee('test-secret');
        $this->submit('settings', ['settings' => ['site_name' => 'Нарратив', 'about__hero__title' => 'Новый текст', 'map_zoom' => '10',
            'social_viber' => 'viber://chat?number=12345', 'maintenance_mode' => '0', 'telegram_bot_token' => null, 'unlisted' => 'ignored']])->assertRedirect();
        $this->assertSame(10, setting('map_zoom'));
        $this->assertFalse(setting('maintenance_mode'));
        $this->assertSame('Новый текст', setting('about.hero.title'));
        $this->assertSame('test-secret', setting('telegram_bot_token'));
        $this->assertNull(setting('unlisted'));
        $this->assertSame('Нарратив', app(\App\Services\SettingsService::class)->get('site_name'));
        $id = \DB::table('services')->insertGetId(['title' => 'Тест SEO', 'slug' => 'seo-test']);
        $this->get(route('platform.seo.create'))->assertOk()->assertSee('Тест SEO');
        $this->submit('seo.create', ['target' => 'services:'.$id, 'seo' => ['title' => 'Заголовок']])->assertRedirect();
        $seo = SEO::sole();
        $this->assertTrue($seo->seoable->is(Service::find($id)));
        $this->submit('seo.edit', ['seo' => ['description' => 'Описание']], $seo->id)->assertRedirect();
        $this->assertSame('Описание', $seo->refresh()->description);
        $this->submit('seo.edit', [], $seo->id, 'remove')->assertRedirect();
        $this->assertDatabaseCount('seo', 0);
    }

    public function test_read_only_permissions(): void
    {
        $reader = User::factory()->create();
        $reader->forceFill(['permissions' => ['platform.index' => true, 'platform.products.view' => true, 'platform.leads.list' => true]])->save();
        $this->actingAs($reader);
        $this->get(route('platform.products.list'))->assertOk();
        $this->get(route('platform.products.create'))->assertForbidden();
        $this->submit('products.create', ['product' => ['title' => 'Нельзя']])->assertForbidden();
        $this->get(route('platform.settings'))->assertForbidden();
        $this->get(route('platform.leads.export'))->assertForbidden();
        $this->get(route('platform.leads.list'))->assertOk();
        $this->get(route('platform.leads.create'))->assertForbidden();
    }

    public function test_users_roles_profile_and_statistics(): void
    {
        $this->withoutExceptionHandling();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $admin = \Orchid\Platform\Models\Role::where('slug', 'admin')->sole();
        $this->assertTrue($admin->permissions['platform.pages.edit']);
        $this->submit('systems.roles.create', [
            'role' => ['name' => 'Редактор', 'slug' => 'editor'],
            'permissions' => [base64_encode('platform.products.view') => '1'],
        ])->assertRedirect();
        $role = \Orchid\Platform\Models\Role::where('slug', 'editor')->sole();
        $this->assertTrue($role->permissions['platform.products.view']);
        $this->get(route('platform.systems.roles.edit', $role))->assertOk();
        $row = ['name' => 'Редактор', 'email' => 'editor@example.test', 'roles' => [$role->id]];
        $this->submit('systems.users.create', ['user' => $row + ['password' => \Illuminate\Support\Str::random(24)]])->assertRedirect();
        $editor = User::where('email', $row['email'])->sole();
        $this->assertTrue($editor->hasAccess('platform.products.view'));
        $this->get(route('platform.systems.users.edit', $editor))->assertOk();
        $this->submit('systems.roles.edit', [], $role->id, 'remove')->assertRedirect();
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
        $row['name'] = 'Контент-редактор';
        $this->submit('systems.users.edit', ['user' => $row], $editor->id)->assertRedirect();
        $this->assertSame($row['name'], $editor->refresh()->name);
        $this->submit('profile', ['user' => ['name' => 'Профиль', 'email' => auth()->user()->email]])->assertRedirect();
        $this->assertSame('Профиль', auth()->user()->refresh()->name);
        $this->submit('systems.users.edit', [], $editor->id, 'remove')->assertRedirect();
        $this->submit('systems.roles.edit', [], $role->id, 'remove')->assertRedirect();
        \App\Models\SiteStatistic::create(['event_type' => 'page_view', 'page_url' => '/about?query=test']);
        $this->get(route('platform.analytics'))->assertOk()->assertSee('/about')->assertDontSee('query=test');
    }

    public function test_gallery_detach_and_form_fields(): void
    {
        $file = \DB::table('attachments')->insertGetId([
            'mime' => 'image/png', 'name' => 'photo', 'original_name' => 'photo.png', 'extension' => 'png', 'path' => 'test/',
        ]);
        $category = ProductCategory::forceCreate(['title' => 'Стенды']);
        $data = ['title' => 'Стенд', 'category_id' => $category->id, 'price_unit' => 'шт.', 'preview_id' => $file,
            'attachments' => [$file], 'properties' => [['key' => 'Размер', 'value' => '5 м']]];
        $this->submit('products.create', ['product' => $data, 'full_form' => 1])->assertRedirect();
        $product = Product::sole();
        $this->assertCount(1, $product->attachments);
        $this->get(route('platform.products.edit', $product))->assertOk()
            ->assertSee('name="product[properties][0][key]"', false)
            ->assertSee('name="product[filterValues][]"', false)
            ->assertSee('data-upload-name="product[attachments]"', false)
            ->assertSee('Размер');
        unset($data['attachments'],$data['properties']);
        $this->submit('products.edit', ['product' => $data, 'full_form' => 1], $product->id)->assertRedirect();
        $this->assertCount(0, $product->refresh()->attachments);
        $this->assertSame([], $product->properties);
        $data['title'] = 'Второй стенд';
        $this->submit('products.create', ['product' => $data, 'full_form' => 1])->assertSessionHasErrors('product.price_unit');
        $data['price_unit'] = null;
        $this->submit('products.create', ['product' => $data, 'full_form' => 1])->assertRedirect();
        $this->submit('products.list', ['id' => $product->id], null, 'remove')->assertRedirect();
        $this->assertSoftDeleted($product);
        $this->assertDatabaseHas('attachments', ['id' => $file]);
        $this->assertSame($file, Product::sole()->preview_id);
    }

    public function test_filter_validation_and_protected_relations(): void
    {
        $one = ProductCategory::forceCreate(['title' => 'Первая']);
        $two = ProductCategory::forceCreate(['title' => 'Вторая']);
        $filter = $one->filters()->create(['title' => 'Цвет', 'code' => 'color', 'type' => 'checkbox']);
        $value = $filter->values()->create(['value' => 'Синий']);
        $this->submit('products.create', ['product' => ['title' => 'Ошибка', 'category_id' => $two->id, 'filterValues' => [$value->id]]])
            ->assertSessionHasErrors('product.filterValues');
        $this->assertDatabaseCount('products', 0);
        $this->submit('product-categories.edit', [], $one->id, 'remove')->assertSessionHasErrors('record');
        $this->assertFalse($one->refresh()->trashed());
    }

    public function test_publication_preview_history_and_bulk_approval(): void
    {
        $this->withoutVite();
        $row = ['title' => 'Заголовок', 'slug' => 'test-draft', 'h1' => 'Название H1', 'editorial_status' => 'draft',
            'active' => 1, 'editor_comment' => 'Внутренняя заметка', 'preview_alt' => 'Пример работы',
            'info_blocks' => [['key' => 'Конструкция', 'value' => 'Описание блока']]];
        $this->submit('services.create', ['service' => $row])->assertSessionHasNoErrors();
        $item = Service::sole();
        $this->get(route('platform.services.list'))->assertOk()->assertSee('name="selected[]"', false);
        $this->get(route('platform.services.preview', $item))->assertOk()->assertSee('Название H1')->assertSee('Описание блока');
        $this->get('/services/test-draft')->assertNotFound();
        $this->get('/')->assertDontSee('test-draft');
        $this->submit('services.list', ['selected' => [$item->id]], null, 'approve')->assertRedirect();
        $this->assertSame('approved', $item->refresh()->editorial_status);
        $this->get('/services/test-draft')->assertNotFound();
        $row['title'] = 'После правки';
        $row['editorial_status'] = 'published';
        $this->submit('services.edit', ['service' => $row], $item->id)->assertSessionHasNoErrors();
        $this->get('/services/test-draft')->assertOk()->assertSee('Пример работы')->assertDontSee('Внутренняя заметка');
        $old = \App\Models\ContentRevision::sole();
        $this->assertSame('Заголовок', $old->snapshot['title']);
        $this->get(route('platform.services.edit', [$item->id, 'revision' => $old->id]))->assertOk()
            ->assertSee('value="Заголовок"', false)->assertSee('Загрузить в редактор');
        $this->assertSame('После правки', $item->refresh()->title);
        $this->submit('services.edit', ['service' => ['title' => 'Заголовок']], $item->id)->assertSessionHasNoErrors();
        $this->assertSame(2, \App\Models\ContentRevision::count());
        $this->assertSame('Заголовок', $item->refresh()->title);
    }

    public function test_knowledge_is_private_and_versions_are_scoped(): void
    {
        $data = ['title' => 'Памятка', 'topic' => 'editorial', 'content' => 'Внутренний стандарт'];
        $this->submit('knowledge.create', ['article' => $data])->assertRedirect();
        $article = \App\Models\KnowledgeArticle::sole();
        $this->assertNull(\App\Models\Page::find($article->id));
        $this->get(route('platform.pages.edit', $article->id))->assertNotFound();
        $preview = route('platform.knowledge.preview', $article->id);
        $this->get($preview)->assertOk()->assertSee($data['content']);
        $data['content'] = 'Изменение';
        $this->submit('knowledge.edit', ['article' => $data], $article->id)->assertRedirect();
        $revision = \App\Models\ContentRevision::sole();
        $this->assertSame(0, \App\Models\Page::count());
        $this->assertSame(1, \App\Models\KnowledgeArticle::count());
        $other = \App\Models\KnowledgeArticle::forceCreate($data + ['slug' => 'other']);
        $this->get(route('platform.knowledge.edit', [$other->id, 'revision' => $revision->id]))->assertNotFound();
        $user = User::factory()->create();
        $user->forceFill(['permissions' => ['platform.index' => true]])->save();
        $this->actingAs($user);
        $this->get($preview)->assertForbidden();
        $this->get(route('platform.knowledge.list'))->assertForbidden();
    }

    public function test_legacy_properties_and_publication_dates(): void
    {
        $this->withoutVite();
        $category = ProductCategory::forceCreate(['title' => 'Стенды']);
        $props = ['Свет' => false, 'Размер' => '5 м'];
        $id = \DB::table('products')->insertGetId(['category_id' => $category->id, 'slug' => 'old', 'title' => 'Старый товар',
            'active' => true, 'properties' => json_encode(json_encode($props))]);
        $product = Product::findOrFail($id);
        $this->assertSame($props, $product->getProperties());
        $this->assertSame('published', $product->editorial_status);
        $this->get(route('platform.products.edit', $id))->assertOk()->assertSee('Нет');
        $this->submit('products.edit', ['product' => ['title' => $product->title, 'category_id' => $category->id,
            'editorial_status' => 'published', 'editor_comment' => 'Служебное', 'h1' => 'Новый H1',
            'properties' => [['key' => 'Свет', 'value' => 'Нет'], ['key' => 'Размер', 'value' => '5 м']]]], $id)->assertSessionHasNoErrors();
        $this->assertSame($props, $product->refresh()->properties);
        $this->assertSame('Новый H1', $product->h1);
        $this->assertStringNotContainsString('Служебное', $product->toJson(JSON_UNESCAPED_UNICODE));
        $this->get(route('platform.products.edit', $id))->assertOk()->assertSee('Новый H1');
        $this->get('/catalog/'.$category->slug.'/old')->assertOk()->assertSee('Новый H1');
        $product->forceFill(['published_at' => now()->addDay()])->save();
        $this->get('/catalog/'.$category->slug.'/old')->assertNotFound();
        $product->forceFill(['published_at' => null, 'active' => false])->save();
        $this->get('/catalog/'.$category->slug.'/old')->assertNotFound();
    }

    public function test_page_without_content_or_properties(): void
    {
        $this->withoutVite();
        foreach (ContentSection::PAGE_SLUGS as $slug) {
            $this->get('/'.$slug)->assertNotFound();
            \DB::table('pages')->insert(['title' => $slug, 'slug' => $slug, 'properties' => null]);
            $this->get('/'.$slug)->assertOk();
        }
    }

    public function test_preview_for_public_sections(): void
    {
        $this->withoutExceptionHandling();
        $this->withoutVite();
        $category = ProductCategory::forceCreate(['title' => 'Стенды']);
        $product = Product::forceCreate(['title' => 'Образец', 'category_id' => $category->id]);
        $project = Portfolio::forceCreate(['title' => 'Проект']);
        $blog = \App\Models\Blog::forceCreate(['title' => 'Статья', 'published_at' => now(), 'category_id' => BlogCategory::create(['title' => 'Тема', 'slug' => 'theme'])->id]);
        foreach (['products' => $product, 'product-categories' => $category, 'portfolio' => $project, 'blogs' => $blog] as $name => $item) {
            $this->get(route("platform.$name.preview", $item->id))->assertOk();
        }
        foreach (ContentSection::PAGE_SLUGS as $slug) {
            $page = \App\Models\Page::forceCreate(['title' => $slug, 'slug' => $slug, 'editorial_status' => 'draft']);
            $this->get(route('platform.pages.preview', $page))->assertOk();
        }
        $this->assertSame(0, $blog->refresh()->views);
    }
}
