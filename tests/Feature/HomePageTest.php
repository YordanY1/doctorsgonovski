<?php

namespace Tests\Feature;

use Database\Factories\PostFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_three_latest_published_articles_are_shown(): void
    {
        $oldest = PostFactory::new()->create(['title' => 'Най-старата статия', 'created_at' => now()->subDays(4)]);
        $third = PostFactory::new()->create(['title' => 'Трета статия', 'created_at' => now()->subDays(3)]);
        $second = PostFactory::new()->create(['title' => 'Втора статия', 'created_at' => now()->subDays(2)]);
        PostFactory::new()->draft()->create(['title' => 'Скрита чернова', 'created_at' => now()]);
        $newest = PostFactory::new()->create(['title' => 'Най-новата статия', 'created_at' => now()->subDay()]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Последни')
            ->assertSeeInOrder([$newest->title, $second->title, $third->title])
            ->assertSee('href="'.route('blog.show', $newest->slug).'"', false)
            ->assertDontSee($oldest->title)
            ->assertDontSee('Скрита чернова');
    }

    public function test_the_news_section_is_hidden_without_articles(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Всички статии');
    }
}
