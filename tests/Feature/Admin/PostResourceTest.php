<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\PostResource;
use App\Filament\Resources\PostResource\Pages\CreatePost;
use App\Filament\Resources\PostResource\Pages\EditPost;
use App\Filament\Resources\PostResource\Pages\ListPosts;
use App\Models\Post;
use Database\Factories\PostFactory;
use Filament\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteAction as TableDeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithAdminPanel;
use Tests\TestCase;

class PostResourceTest extends TestCase
{
    use InteractsWithAdminPanel;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelAdmin();
    }

    public function test_index_page_renders_with_posts(): void
    {
        $posts = PostFactory::new()->count(3)->create();

        $response = $this->get(PostResource::getUrl('index'))->assertOk();

        foreach ($posts as $post) {
            $response->assertSee(Str::limit($post->title, 55));
        }
    }

    public function test_create_page_renders(): void
    {
        $this->get(PostResource::getUrl('create'))
            ->assertOk()
            ->assertSeeLivewire(CreatePost::class);
    }

    public function test_edit_page_renders(): void
    {
        $post = PostFactory::new()->create();

        $this->get(PostResource::getUrl('edit', ['record' => $post]))
            ->assertOk()
            ->assertSeeLivewire(EditPost::class);
    }

    public function test_table_lists_searches_and_filters_posts(): void
    {
        $news = PostFactory::new()->inCategory('Новини')->create(['title' => 'Нов кабинет в Асеновград']);
        $advice = PostFactory::new()->inCategory('Съвети')->create(['title' => 'Съвети за здраво сърце']);

        Livewire::test(ListPosts::class)
            ->assertCanSeeTableRecords([$news, $advice])
            ->assertCountTableRecords(2)
            ->searchTable('Асеновград')
            ->assertCanSeeTableRecords([$news])
            ->assertCanNotSeeTableRecords([$advice])
            ->searchTable(null)
            ->filterTable('excerpt', 'Съвети')
            ->assertCanSeeTableRecords([$advice])
            ->assertCanNotSeeTableRecords([$news]);

        $this->assertSame('2', PostResource::getNavigationBadge());
    }

    public function test_table_view_action_links_to_the_public_post(): void
    {
        $post = PostFactory::new()->create();

        Livewire::test(ListPosts::class)
            ->assertTableActionHasUrl('view', url('/blog/'.$post->slug), record: $post);
    }

    public function test_slug_is_generated_from_title_while_creating(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm(['title' => 'Healthy Joints After Forty'])
            ->assertFormSet(['slug' => 'healthy-joints-after-forty'])
            ->fillForm(['title' => 'Кога да посетим кардиолог'])
            ->assertFormSet(['slug' => 'koga-da-posetim-kardiolog']);
    }

    public function test_admin_can_create_a_post_with_rich_editor_content(): void
    {
        $content = '<h2>Профилактика</h2><p>Редовните <strong>прегледи</strong> спасяват животи.</p>'
            .'<ul><li>Кръвно налягане</li><li>Холестерол</li></ul>';

        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Кога да посетим кардиолог',
                'slug' => 'koga-da-posetim-kardiolog',
                'content' => $content,
                'excerpt' => 'Съвети',
                'published_at' => '2026-10-01 09:30:00',
                'external_url' => 'https://example.com/kardiolog',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $post = Post::query()->where('slug', 'koga-da-posetim-kardiolog')->sole();

        $this->assertSame('Кога да посетим кардиолог', $post->title);
        $this->assertSame('Съвети', $post->excerpt);
        $this->assertSame('https://example.com/kardiolog', $post->external_url);
        $this->assertStringContainsString('<h2>Профилактика</h2>', $post->content);
        $this->assertStringContainsString('<strong>прегледи</strong>', $post->content);
        $this->assertSame('2026-10-01 09:30:00', $post->published_at);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('<h2>Профилактика</h2>', false)
            ->assertSee('<li>Холестерол</li>', false);
    }

    public function test_create_redirects_to_the_edit_page(): void
    {
        $component = Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Пренасочване след създаване',
                'content' => '<p>Съдържание</p>',
                'excerpt' => 'Новини',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::query()->sole();

        $component->assertRedirect(PostResource::getUrl('edit', ['record' => $post]));
    }

    public function test_admin_can_upload_a_cover_image(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Статия с корица',
                'content' => '<p>Съдържание</p>',
                'excerpt' => 'Новини',
                'image' => UploadedFile::fake()->image('cover.jpg', 1200, 675),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::query()->sole();

        $this->assertNotNull($post->image);
        $this->assertStringStartsWith('blogs/', $post->image);
        Storage::disk('public')->assertExists($post->image);
    }

    public function test_cover_upload_rejects_non_images(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Невалидна корица',
                'content' => '<p>Съдържание</p>',
                'excerpt' => 'Новини',
                'image' => UploadedFile::fake()->create('malware.pdf', 10, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasFormErrors(['image']);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_create_requires_title_slug_content_and_category(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => '',
                'slug' => '',
                'content' => '',
                'excerpt' => null,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'title' => 'required',
                'slug' => 'required',
                'content' => 'required',
                'excerpt' => 'required',
            ]);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_create_rejects_a_duplicate_slug_and_invalid_external_url(): void
    {
        PostFactory::new()->create(['slug' => 'taken-slug']);

        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Some title',
                'slug' => 'taken-slug',
                'content' => '<p>Body</p>',
                'excerpt' => 'Новини',
                'external_url' => 'not a url',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'slug' => 'unique',
                'external_url' => 'url',
            ]);

        $this->assertDatabaseCount('posts', 1);
    }

    public function test_edit_form_is_filled_with_the_record(): void
    {
        $post = PostFactory::new()->inCategory('Интервю')->create();

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->assertFormSet([
                'title' => $post->title,
                'slug' => $post->slug,
                'content' => $post->content,
                'excerpt' => 'Интервю',
            ]);
    }

    public function test_admin_can_update_a_post_without_regenerating_its_slug(): void
    {
        $post = PostFactory::new()->create(['slug' => 'stable-slug']);

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm([
                'title' => 'Изцяло ново заглавие',
                'content' => '<p>Обновено <em>съдържание</em></p>',
                'excerpt' => 'Обща информация',
            ])
            ->assertFormSet(['slug' => 'stable-slug'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $post->refresh();

        $this->assertSame('Изцяло ново заглавие', $post->title);
        $this->assertSame('stable-slug', $post->slug);
        $this->assertSame('Обща информация', $post->excerpt);
        $this->assertStringContainsString('<em>съдържание</em>', $post->content);
    }

    public function test_edit_allows_keeping_the_records_own_slug(): void
    {
        $post = PostFactory::new()->create(['slug' => 'own-slug']);

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['slug' => 'own-slug'])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_admin_can_delete_a_post_from_the_edit_page(): void
    {
        $post = PostFactory::new()->create();

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertModelMissing($post);
    }

    public function test_admin_can_delete_posts_from_the_table(): void
    {
        $post = PostFactory::new()->create();
        $bulk = PostFactory::new()->count(2)->create();

        Livewire::test(ListPosts::class)
            ->callTableAction(TableDeleteAction::class, $post)
            ->callTableBulkAction(DeleteBulkAction::class, $bulk);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_admin_can_save_a_post_as_a_draft(): void
    {
        $post = PostFactory::new()->create();

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['is_draft' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($post->refresh()->is_draft);
    }

    public function test_edit_form_marks_posts_imported_from_facebook(): void
    {
        $imported = PostFactory::new()->fromFacebook()->create();
        $manual = PostFactory::new()->create();

        Livewire::test(EditPost::class, ['record' => $imported->getRouteKey()])
            ->assertSee('Импортирана автоматично от Facebook страницата.');

        Livewire::test(EditPost::class, ['record' => $manual->getRouteKey()])
            ->assertDontSee('Импортирана автоматично от Facebook страницата.');
    }

    public function test_edit_form_shows_the_video_of_a_reel(): void
    {
        $reel = PostFactory::new()->fromFacebook()->withVideo('blogs/facebook-1.mp4')->create();
        $article = PostFactory::new()->create();

        Livewire::test(EditPost::class, ['record' => $reel->getRouteKey()])
            ->assertSee('Показва се в статията вместо снимката')
            ->assertSee(asset('storage/blogs/facebook-1.mp4'));

        Livewire::test(EditPost::class, ['record' => $article->getRouteKey()])
            ->assertDontSee('Показва се в статията вместо снимката');
    }

    public function test_bulk_actions_publish_and_hide_posts(): void
    {
        $drafts = PostFactory::new()->draft()->count(2)->create();
        $other = PostFactory::new()->draft()->create();

        Livewire::test(ListPosts::class)
            ->callTableBulkAction('publish', $drafts)
            ->assertNotified('Публикувани статии: 2');

        $this->assertSame([false, false], $drafts->map(fn (Post $post): bool => $post->refresh()->is_draft)->all());
        $this->assertTrue($other->refresh()->is_draft);

        Livewire::test(ListPosts::class)
            ->callTableBulkAction('unpublish', $drafts)
            ->assertNotified('Скрити статии: 2');

        $this->assertSame([true, true], $drafts->map(fn (Post $post): bool => $post->refresh()->is_draft)->all());
    }

    public function test_table_filters_by_status_and_source(): void
    {
        $published = PostFactory::new()->create();
        $draft = PostFactory::new()->draft()->create();
        $imported = PostFactory::new()->fromFacebook()->create();

        Livewire::test(ListPosts::class)
            ->filterTable('is_draft', true)
            ->assertCanSeeTableRecords([$draft])
            ->assertCanNotSeeTableRecords([$published, $imported])
            ->resetTableFilters()
            ->filterTable('facebook_post_id', true)
            ->assertCanSeeTableRecords([$imported])
            ->assertCanNotSeeTableRecords([$published, $draft])
            ->resetTableFilters()
            ->filterTable('facebook_post_id', false)
            ->assertCanSeeTableRecords([$published, $draft])
            ->assertCanNotSeeTableRecords([$imported]);
    }

    public function test_facebook_sync_action_is_hidden_until_the_page_is_configured(): void
    {
        config(['services.facebook.page_id' => null, 'services.facebook.page_token' => null]);

        Livewire::test(ListPosts::class)->assertActionHidden('syncFacebook');
    }

    public function test_facebook_sync_action_runs_the_sync_and_reports_the_result(): void
    {
        config([
            'services.facebook.graph_version' => 'v25.0',
            'services.facebook.page_id' => '111222333',
            'services.facebook.page_token' => 'secret-page-token',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/*' => Http::sequence()
                ->push(['data' => []])
                ->push(['error' => ['message' => 'Invalid OAuth access token', 'code' => 190]], 400),
        ]);

        Livewire::test(ListPosts::class)
            ->assertActionVisible('syncFacebook')
            ->callAction('syncFacebook')
            ->assertNotified('Синхронизацията приключи');

        Livewire::test(ListPosts::class)
            ->callAction('syncFacebook')
            ->assertNotified('Синхронизацията не успя');

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/111222333/posts'));
    }
}
