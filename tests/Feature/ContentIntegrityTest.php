<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchid\Support\Facades\Dashboard;
use Tests\TestCase;

class ContentIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): void
    {
        $this->actingAs(User::factory()->create(['permissions' => Dashboard::getAllowAllPermission()->all()]));
    }

    private function submit(string $route, int $id, array $data)
    {
        Dashboard::flushState();

        return $this->post(route('platform.'.$route, [$id, 'method' => 'save']), $data);
    }

    public function test_publication_rules_agree_between_query_instance_and_route(): void
    {
        $this->freezeSecond();
        $category = \App\Models\ProductCategory::forceCreate(['title' => 'Стенды', 'slug' => 'stands']);
        $dates = ['null' => null, 'past' => now()->subDay(), 'now' => now(), 'future' => now()->addDay()];
        $n = 0;
        foreach ([\App\Models\Service::class, \App\Models\Product::class] as $model) {
            foreach ([null, 'draft', 'approved', 'published'] as $status) {
                foreach ([true, false] as $active) {
                    foreach ($dates as $label => $date) {
                        $slug = 'r'.(++$n);
                        $record = $model::forceCreate(['title' => 'Запись '.$n, 'slug' => $slug, 'active' => $active, 'published_at' => $date]
                            + ($model === \App\Models\Product::class ? ['category_id' => $category->id] : []));
                        if ($status !== null) {
                            $record->forceFill(['editorial_status' => $status])->save();
                        }
                        $case = class_basename($model)." status=$status active=".var_export($active, true)." date=$label";
                        $expected = in_array($status, [null, 'published'], true) && $active && $label !== 'future';
                        $fresh = $model::withoutGlobalScopes()->findOrFail($record->id);

                        $this->assertSame($expected, $model::withoutGlobalScopes()->forSite()->whereKey($record->id)->exists(), "forSite: $case");
                        $this->assertSame($expected, $model::withoutGlobalScopes()->visible()->whereKey($record->id)->exists(), "visible: $case");
                        $this->assertSame($expected, $fresh->isVisible(), "isVisible: $case");
                        $this->assertIsString($fresh->status, $case);
                        $this->assertSame($expected, $fresh->status === 'Опубликована', "status: $case");
                        $url = $model === \App\Models\Service::class ? "/services/$slug" : "/catalog/stands/$slug";
                        $this->get($url)->assertStatus($expected ? 200 : 404);
                    }
                }
            }
        }
        $this->assertStringStartsWith('Запланирована на', \App\Models\Product::withoutGlobalScopes()->where('published_at', '>', now())->firstOrFail()->status);
    }

    public function test_preview_matches_the_public_page_and_hides_other_drafts(): void
    {
        $this->admin();
        \App\Models\Page::forceCreate(['title' => 'Услуги', 'slug' => 'services']);
        $published = \App\Models\Service::forceCreate(['title' => 'Опубликованная услуга', 'slug' => 'pub']);
        $draft = \App\Models\Service::forceCreate(['title' => 'Черновая услуга', 'slug' => 'draft']);
        $draft->forceFill(['editorial_status' => 'draft'])->save();
        $key = 'ui_text_'.sha1('Это мы делаем');
        Dashboard::flushState();
        $this->post(route('platform.interface', ['section' => 'services.show', 'method' => 'save']), ['ui' => [$key => 'Локальная подпись']])
            ->assertSessionHasNoErrors();

        $this->get('/services/pub')->assertOk()->assertSee('Локальная подпись')->assertDontSee('Черновая услуга');
        Dashboard::flushState();
        $this->get(route('platform.services.preview', $published))->assertOk()->assertSee('Локальная подпись')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // Автор видит выбранный черновик, но не другие черновики.
        Dashboard::flushState();
        $response = $this->get(route('platform.services.preview', $draft))->assertOk()->assertSee('Черновая услуга');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->get('/services/draft')->assertNotFound();

        // Заголовки SEOTools копятся между запросами одного тестового процесса, поэтому сверяется содержимое страницы.
        $main = fn ($response) => \Illuminate\Support\Str::between($response->assertOk()->getContent(), '<main>', '</main>');
        $this->assertStringContainsString('Опубликованная услуга', $main($this->get('/services')));
        $this->assertStringNotContainsString('Черновая услуга', $main($this->get('/services')));
        $page = \App\Models\Page::where('slug', 'services')->sole();
        Dashboard::flushState();
        $preview = $main($this->get(route('platform.pages.preview', $page)));
        $this->assertStringContainsString('Опубликованная услуга', $preview);
        $this->assertStringNotContainsString('Черновая услуга', $preview);

        // Без права редактирования раздела предпросмотр закрыт.
        $this->actingAs(User::factory()->create(['permissions' => ['platform.index' => true]]));
        Dashboard::flushState();
        $this->get(route('platform.services.preview', $draft))->assertForbidden();
    }

    public function test_empty_seo_fields_stay_automatic_across_edits_and_revisions(): void
    {
        $this->admin();
        $service = \App\Models\Service::forceCreate(['title' => 'Монтаж', 'slug' => 'montazh', 'excerpt' => 'Анонс']);
        $seo = $service->seo()->firstOrFail();
        $this->assertNull($seo->getRawOriginal('title'));
        $this->assertSame('Монтаж', $seo->title);

        $form = fn (string $title, array $seo = []) => ['service' => ['title' => $title, 'slug' => 'montazh'], 'seo' => $seo + [
            'title' => null, 'description' => null, 'og_title' => null, 'og_description' => null, 'robots' => 'index, follow',
        ]];
        $edit = route('platform.services.edit', $service);
        foreach (['Монтаж вывесок', 'Монтаж и сервис'] as $title) {
            Dashboard::flushState();
            $html = $this->get($edit)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('~name="seo\[title\]"[^>]*value="[^"]+~u', $html);
            $this->assertStringContainsString('Автоматически: ', $html);
            $this->submit('services.edit', $service->id, $form($title))->assertSessionHasNoErrors();
            $seo->refresh();
            $this->assertNull($seo->getRawOriginal('title'));
            $this->assertNull($seo->getRawOriginal('og_title'));
            $this->assertSame($title, $seo->title);
        }
        $this->get('/services/montazh')->assertSee('<title>Монтаж и сервис</title>', false);

        // Явное значение сохраняется, очистка возвращает автозаполнение.
        $this->submit('services.edit', $service->id, $form('Монтаж и сервис', ['title' => 'Свой заголовок']))->assertSessionHasNoErrors();
        $this->assertSame('Свой заголовок', $seo->refresh()->getRawOriginal('title'));
        Dashboard::flushState();
        $this->get($edit)->assertSee('value="Свой заголовок"', false);
        $this->submit('services.edit', $service->id, $form('Монтаж и сервис'))->assertSessionHasNoErrors();
        $this->assertNull($seo->refresh()->getRawOriginal('title'));

        // Версия хранит разницу между NULL и явным текстом.
        $revisions = \App\Models\ContentRevision::history('services', $service)->get();
        $this->assertContains('Свой заголовок', $revisions->map(fn ($r) => $r->snapshot['seo']['title'])->all());
        $this->assertContains(null, $revisions->map(fn ($r) => $r->snapshot['seo']['title'])->all());

        // Отдельный экран SEO тоже показывает пустое поле.
        Dashboard::flushState();
        $html = $this->get(route('platform.seo.edit', $seo))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('~name="seo\[title\]"[^>]*value="[^"]+~u', $html);
    }

    public function test_editor_is_warned_when_a_system_page_is_hidden(): void
    {
        $this->admin();
        $page = \App\Models\Page::forceCreate(['title' => 'FAQ', 'slug' => 'faq']);
        $this->submit('pages.edit', $page->id, ['page' => ['title' => 'FAQ', 'slug' => 'faq', 'editorial_status' => 'draft']])
            ->assertSessionHasNoErrors();
        $this->assertStringContainsString('ответы FAQ не показываются в поиске', (string) session('flash_notification.message'));
    }

    public function test_article_edit_keeps_views_counted_after_the_form_was_opened(): void
    {
        $topic = BlogCategory::forceCreate(['title' => 'Свет', 'slug' => 'light']);
        $article = Blog::forceCreate(['category_id' => $topic->id, 'title' => 'Статья', 'slug' => 'statya', 'views' => 15, 'likes' => 2, 'published_at' => now()->subDay()]);
        $this->get('/blog/statya')->assertOk();
        $this->assertSame(16, $article->refresh()->views);

        $this->admin();
        $this->get(route('platform.blogs.edit', $article))->assertOk()->assertSee('Считается автоматически', false);
        $this->submit('blogs.edit', $article->id, ['blog' => [
            'category_id' => $topic->id, 'title' => 'Новый заголовок', 'slug' => 'statya', 'views' => 15, 'likes' => 3,
        ]])->assertSessionHasNoErrors();

        $article->refresh();
        $this->assertSame('Новый заголовок', $article->title);
        $this->assertSame(16, $article->views);
        $this->assertSame(3, $article->likes);
    }
}
