<?php

namespace Tests\Feature;

use App\Livewire\Pages\Blog;
use App\Livewire\Pages\BlogPost;
use App\Models\Post;
use Database\Factories\PostFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithAdminPanel;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use InteractsWithAdminPanel;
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

    public function test_drafts_are_hidden_from_the_blog_index_and_related_posts(): void
    {
        $published = PostFactory::new()->inCategory('Новини')->create(['title' => 'Публикувана новина']);
        $draft = PostFactory::new()->inCategory('Новини')->draft()->create(['title' => 'Скрита чернова']);

        $this->get(route('blog'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee($draft->title);

        $this->get(route('blog.show', $published->slug))
            ->assertOk()
            ->assertDontSee($draft->title);
    }

    public function test_a_draft_is_hidden_from_visitors_but_admins_can_preview_it(): void
    {
        $draft = PostFactory::new()->draft()->create(['title' => 'Чернова за преглед']);

        $this->get(route('blog.show', $draft->slug))->assertNotFound();

        $this->actingAs($this->createUserOutsideAllowList())
            ->get(route('blog.show', $draft->slug))
            ->assertNotFound();

        $this->actingAs($this->createPanelAdmin())
            ->get(route('blog.show', $draft->slug))
            ->assertOk()
            ->assertSee('Чернова за преглед');
    }

    public function test_meta_description_of_a_cyrillic_post_is_cut_on_whole_characters(): void
    {
        $post = PostFactory::new()->create([
            'content' => '<p>'.str_repeat('Профилактиката на сърдечно-съдовите заболявания е важна. ', 6).'</p>',
        ]);

        $html = (string) $this->get(route('blog.show', $post->slug))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<meta name="description"\s+content="(Профилактиката[^"]{100,}\.\.\.)">#u', $html);
        $this->assertTrue(mb_check_encoding($html, 'UTF-8'));
    }

    public function test_a_post_with_a_video_plays_it_in_the_article_with_the_cover_as_poster(): void
    {
        $post = PostFactory::new()->withVideo('blogs/facebook-1.mp4', 'blogs/facebook-1.jpg')->create();

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('<video src="'.asset('storage/blogs/facebook-1.mp4').'"', false)
            ->assertSee('poster="'.asset('storage/blogs/facebook-1.jpg').'"', false)
            ->assertSee('controls playsinline preload="metadata"', false);
    }

    public function test_the_article_cover_keeps_its_own_proportions(): void
    {
        $withImage = PostFactory::new()->create(['image' => 'blogs/portrait.jpg']);
        $withoutImage = PostFactory::new()->create(['image' => null]);

        $this->get(route('blog.show', $withImage->slug))
            ->assertOk()
            ->assertDontSee('<video', false)
            ->assertSee('alt="'.e($withImage->title).'"', false)
            ->assertSee('class="relative mx-auto block max-h-[80vh] w-auto max-w-full"', false);

        $this->get(route('blog.show', $withoutImage->slug))
            ->assertOk()
            ->assertDontSee('storage/"', false)
            ->assertDontSee('max-h-[80vh]', false);
    }

    public function test_every_article_ends_with_a_booking_prompt(): void
    {
        $post = PostFactory::new()->create();

        $html = (string) $this->get(route('blog.show', $post->slug))->assertOk()->getContent();
        $prompt = substr($html, (int) strpos($html, 'data-article-booking'));

        $this->assertStringContainsString('Имате въпрос към нашите лекари?', $prompt);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('contact'), '#').'" data-booking#', $prompt);
    }

    public function test_covers_sit_on_a_light_backdrop_and_videos_on_a_dark_one(): void
    {
        $article = PostFactory::new()->create(['image' => 'blogs/article.jpg']);
        $reel = PostFactory::new()->withVideo()->create(['image' => 'blogs/reel.jpg']);

        $this->get(route('blog'))->assertOk()
            ->assertSee('<div class="absolute inset-0 bg-ink-100">', false)
            ->assertDontSee('bg-ink-950">', false);

        $this->get(route('blog.show', $article->slug))->assertOk()
            ->assertSee('rounded-4xl shadow-soft bg-ink-100', false);

        $this->get(route('blog.show', $reel->slug))->assertOk()
            ->assertSee('rounded-4xl shadow-soft bg-ink-950', false);
    }

    public function test_blog_cards_show_the_whole_cover_and_mark_videos(): void
    {
        $reel = PostFactory::new()->withVideo()->create(['created_at' => now()->subDay()]);
        $article = PostFactory::new()->create(['image' => 'blogs/article.jpg', 'created_at' => now()->subDays(2)]);
        PostFactory::new()->create(['created_at' => now()]);

        $html = (string) $this->get(route('blog'))->assertOk()->getContent();

        $this->assertStringNotContainsString('object-cover transition', $html);
        $this->assertSame(2, substr_count($html, 'class="absolute inset-0 h-full w-full object-contain"'));
        $this->assertSame(1, substr_count($html, 'fa-play'));
        $this->assertStringContainsString('alt="'.e($reel->title).'"', $html);
        $this->assertStringContainsString('alt="'.e($article->title).'"', $html);
    }

    public function test_reading_time_counts_cyrillic_words(): void
    {
        $post = PostFactory::new()->make([
            'content' => '<p>'.str_repeat('Профилактиката на сърцето е важна. ', 90).'</p>',
        ]);

        $this->assertSame(3, $post->readingMinutes());
        $this->assertSame(1, PostFactory::new()->make(['content' => '<p>Кратко.</p>'])->readingMinutes());
    }

    public function test_dates_are_shown_in_bulgarian(): void
    {
        $post = PostFactory::new()->create(['created_at' => '2026-12-08 10:00:00']);

        $this->get(route('blog'))->assertOk()->assertSee('08 декември 2026')->assertDontSee('December');
        $this->get(route('blog.show', $post->slug))->assertOk()->assertSee('08 декември 2026');
    }

    public function test_a_shared_article_shows_its_own_cover_and_is_described_for_google(): void
    {
        $post = PostFactory::new()->create([
            'title' => 'Нов апарат за ехокардиография',
            'image' => 'blogs/echo.jpg',
            'published_at' => '2026-11-04 15:27:27',
        ]);

        $response = $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:image" content="'.asset('storage/blogs/echo.jpg').'">', false);

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', (string) $response->getContent(), $blocks);
        $article = json_decode(end($blocks[1]), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('BlogPosting', $article['@type']);
        $this->assertSame('Нов апарат за ехокардиография', $article['headline']);
        $this->assertSame([asset('storage/blogs/echo.jpg')], $article['image']);
        $this->assertStringStartsWith('2026-11-04T15:27:27', $article['datePublished']);
        $this->assertSame(route('blog.show', $post->slug), $article['mainEntityOfPage']);

        $this->get(route('blog'))
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:image" content="'.asset('images/logo_heart-1.png').'">', false);
    }

    public function test_the_blog_shows_thirteen_articles_and_more_on_request(): void
    {
        foreach (range(1, 30) as $daysAgo) {
            PostFactory::new()->create(['title' => "Статия {$daysAgo} дни назад", 'created_at' => now()->subDays($daysAgo)]);
        }

        Livewire::test(Blog::class)
            ->assertViewHas('posts', fn ($posts): bool => $posts->count() === 13)
            ->assertSee('Статия 13 дни назад')
            ->assertDontSee('Статия 14 дни назад')
            ->assertSee('Покажи още статии')
            ->call('showMore')
            ->assertViewHas('posts', fn ($posts): bool => $posts->count() === 25)
            ->call('showMore')
            ->assertViewHas('posts', fn ($posts): bool => $posts->count() === 30)
            ->assertSee('Статия 30 дни назад')
            ->assertDontSee('Покажи още статии');
    }
}
