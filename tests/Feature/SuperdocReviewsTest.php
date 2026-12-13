<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class SuperdocReviewsTest extends TestCase
{
    private string $viewsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->viewsPath = storage_path('framework/testing/superdoc-views');
        File::ensureDirectoryExists($this->viewsPath . '/partials/superdoc');
        View::getFinder()->prependLocation($this->viewsPath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->viewsPath);

        parent::tearDown();
    }

    public function test_doctors_page_renders_gonovski_superdoc_widget(): void
    {
        $this->get('/doctors')
            ->assertOk()
            ->assertSee('data-superdoc-reviews="gonovski"', false)
            ->assertSee('id="superdoc-reviews__1613_list"', false);
    }

    public function test_doctors_page_renders_kulevska_gonovska_superdoc_widget(): void
    {
        $this->get('/doctors')
            ->assertOk()
            ->assertSee('data-superdoc-reviews="kulevska-gonovska"', false)
            ->assertSee('id="superdoc-reviews__1622_list"', false);
    }

    public function test_reviews_section_is_hidden_for_doctor_without_embed_code(): void
    {
        $html = view('components.doctor-profile', [
            'name' => 'Д-р Тест',
            'title' => 'Тест',
            'img' => 'doctors/test.jpg',
            'phone' => '+359000000000',
            'whatsapp' => '+359000000000',
            'superdoc' => 'missing-doctor',
        ])->render();

        $this->assertStringNotContainsString('data-superdoc-reviews', $html);
    }

    public function test_doctors_page_renders_pasted_superdoc_embed_code(): void
    {
        File::put($this->viewsPath . '/partials/superdoc/kulevska-gonovska.blade.php', '<div id="superdoc-test-widget"></div>');

        $this->get('/doctors')
            ->assertOk()
            ->assertSee('<div id="superdoc-test-widget"></div>', false);
    }
}
