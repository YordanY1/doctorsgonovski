<?php

namespace Tests\Feature;

use App\Livewire\Pages\BlogPost;
use App\Models\Post;
use Database\Factories\PostFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    public function test_blog_index_shows_empty_state_without_posts(): void
    {
        $this->get(route('blog'))
            ->assertOk()
            ->assertSee('Няма публикувани статии');
    }

    public function test_blog_index_lists_posts_newest_first_with_links(): void
    {
        $older = PostFactory::new()->create(['title' => 'По-стара статия', 'created_at' => now()->subWeek()]);
        $newest = PostFactory::new()->create(['title' => 'Най-нова статия', 'created_at' => now()]);

        $this->get(route('blog'))
            ->assertOk()
            ->assertDontSee('Няма публикувани статии')
            ->assertSeeInOrder([$newest->title, $older->title])
            ->assertSee('href="/blog/'.$newest->slug.'"', false)
            ->assertSee('href="/blog/'.$older->slug.'"', false);
    }

    public function test_blog_post_page_renders_the_post(): void
    {
        $post = PostFactory::new()
            ->inCategory('Съвети')
            ->withExternalUrl('https://example.com/source')
            ->create([
                'title' => 'Как да пазим ставите си',
                'content' => '<h2>Движение</h2><p>Редовното раздвижване помага.</p>',
            ]);

        $response = $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSeeLivewire(BlogPost::class)
            ->assertSee('<title>Как да пазим ставите си | Блог на Doctors Gonovski</title>', false)
            ->assertSee('<h2>Движение</h2><p>Редовното раздвижване помага.</p>', false)
            ->assertSee('href="https://example.com/source"', false)
            ->assertSee('Прочети оригиналния източник');

        $this->assertMatchesRegularExpression(
            '#<meta name="keywords"\s+content="Съвети">#u',
            (string) $response->getContent(),
        );
    }

    public function test_blog_post_page_without_external_url_hides_the_source_link(): void
    {
        $post = PostFactory::new()->create();

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertDontSee('Прочети оригиналния източник');
    }

    public function test_blog_post_page_shows_related_posts_from_the_same_category(): void
    {
        $post = PostFactory::new()->inCategory('Новини')->create();
        $sameCategory = PostFactory::new()->inCategory('Новини')->create(['title' => 'Свързана новина']);
        $otherCategory = PostFactory::new()->inCategory('Интервю')->create(['title' => 'Интервю от друга рубрика']);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('Още от блога')
            ->assertSee($sameCategory->title)
            ->assertDontSee($otherCategory->title)
            ->assertDontSee('href="/blog/'.$post->slug.'"', false);
    }

    public function test_blog_post_page_falls_back_to_latest_posts_when_no_category_match(): void
    {
        $post = PostFactory::new()->inCategory('Новини')->create();
        $other = PostFactory::new()->inCategory('Интервю')->create(['title' => 'Друга статия']);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('Още от блога')
            ->assertSee($other->title);
    }

    public function test_missing_blog_post_returns_not_found(): void
    {
        $this->get(route('blog.show', 'no-such-post'))->assertNotFound();
    }

    public function test_slug_is_generated_from_title_when_omitted(): void
    {
        $post = Post::create([
            'title' => 'Healthy Heart Tips',
            'excerpt' => 'Съвети',
            'content' => '<p>Content</p>',
        ]);

        $this->assertSame('healthy-heart-tips', $post->slug);
        $this->get('/blog/healthy-heart-tips')->assertOk()->assertSee('Healthy Heart Tips');
    }

    public function test_cyrillic_title_is_transliterated_to_a_stable_slug(): void
    {
        $post = Post::create([
            'title' => 'Кога да посетим кардиолог',
            'excerpt' => 'Съвети',
            'content' => '<p>Content</p>',
        ]);

        $this->assertSame('koga-da-posetim-kardiolog', $post->slug);
        $this->get('/blog/koga-da-posetim-kardiolog')->assertOk();
    }
}
