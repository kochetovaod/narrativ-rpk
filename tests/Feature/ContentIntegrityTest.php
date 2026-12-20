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
