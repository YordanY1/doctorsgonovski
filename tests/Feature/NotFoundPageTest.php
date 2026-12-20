<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_pages_get_a_branded_404_with_ways_back(): void
    {
        $this->get('/nqma-takava-stranica')
            ->assertNotFound()
            ->assertSee('Страницата не е намерена')
            ->assertSee('<title>Страницата не е намерена | Doctors Gonovski</title>', false)
            ->assertSee('<footer', false)
            ->assertSee('href="'.route('blog').'"', false);
    }

    public function test_a_missing_article_gets_the_same_page(): void
    {
        $this->get(route('blog.show', 'iztrita-statia'))
            ->assertNotFound()
            ->assertSee('Страницата не е намерена');
    }
}
