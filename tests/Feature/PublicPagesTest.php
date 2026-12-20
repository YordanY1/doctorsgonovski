<?php

namespace Tests\Feature;

use App\Livewire\CookieConsent;
use App\Livewire\Pages\About;
use App\Livewire\Pages\Blog;
use App\Livewire\Pages\Contact;
use App\Livewire\Pages\Doctors;
use App\Livewire\Pages\Home;
use App\Livewire\Pages\TermsOfUse;
use Database\Factories\PostFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\DetectsApplicationDeprecations;
use Tests\TestCase;

/**
 * Smoke tests for every public GET route. A Blade, Livewire or framework upgrade that breaks the
 * shared layout (header, footer, cookie banner, @vite, @livewireScripts) turns every page into a 500,
 * so each page is rendered end-to-end through the HTTP kernel.
 */
class PublicPagesTest extends TestCase
{
    use DetectsApplicationDeprecations;
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: class-string, 2: string, 3: string}>
     */
    public static function publicPageProvider(): array
    {
        return [
            'home' => [
                '/',
                Home::class,
                'Медицински кабинет Гоновски | Специалисти по ортопедия и кардиология в Пловдив',
                'Грижа за сърцето и',
            ],
            'about' => [
                '/about',
                About::class,
                'За нас | Медицински кабинет на д-р Гоновски и д-р Кулевска-Гоновска - Пловдив',
                'Медицински кабинет',
            ],
            'doctors' => [
                '/doctors',
                Doctors::class,
                'Нашите лекари | Д-р Гоновски и д-р Кулевска-Гоновска – Пловдив',
                'Специалистите, на които',
            ],
            'contact' => [
                '/contact',
                Contact::class,
                'Свържете се с нас | Медицински кабинет Гоновски',
                'Изпратете запитване',
            ],
            'blog' => [
                '/blog',
                Blog::class,
                'Блог | Здравни съвети от д-р Гоновски',
                'Здравни съвети и',
            ],
            'terms of use' => [
                '/terms-of-use',
                TermsOfUse::class,
                'Политика за поверителност и условия за ползване | Doctors Gonovski',
                'Общи условия и защита на личните данни',
            ],
        ];
    }

    #[DataProvider('publicPageProvider')]
    public function test_public_page_renders_inside_the_site_layout(
        string $uri,
        string $pageComponent,
        string $expectedTitle,
        string $expectedHeading,
    ): void {
        $response = $this->get($uri);

        $response->assertOk()
            ->assertSeeLivewire($pageComponent)
            ->assertSeeLivewire(CookieConsent::class)
            ->assertSee('<html lang="bg"', false)
            ->assertSee("<title>{$expectedTitle}</title>", false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical" href="'.url($uri === '/' ? '' : $uri).'">', false)
            ->assertSee('<main id="main"', false)
            ->assertSee('<footer', false)
            ->assertSee($expectedHeading);
    }

    #[DataProvider('publicPageProvider')]
    public function test_header_navigation_links_to_every_public_section(string $uri): void
    {
        $response = $this->get($uri);

        $response->assertOk();

        foreach (['home', 'about', 'doctors', 'blog', 'contact'] as $routeName) {
            $response->assertSee('href="'.route($routeName).'"', false);
        }

        $response->assertSee('href="'.route('terms-of-use').'"', false);
    }

    public function test_livewire_script_is_injected_and_served(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '#<script[^>]+src="([^"]*livewire(?:\.min)?\.js[^"]*)"[^>]*data-update-uri="[^"]+"#',
            $html,
            '@livewireScripts did not render the Livewire script tag.',
        );

        preg_match('#<script[^>]+src="([^"]*livewire(?:\.min)?\.js[^"]*)"#', $html, $matches);

        $scriptPath = parse_url($matches[1], PHP_URL_PATH);
        $scriptQuery = parse_url($matches[1], PHP_URL_QUERY);

        $this->get($scriptPath.($scriptQuery ? "?{$scriptQuery}" : ''))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=utf-8');
    }

    #[DataProvider('publicPageProvider')]
    public function test_public_page_renders_without_application_deprecations(string $uri): void
    {
        $deprecations = $this->collectApplicationDeprecations(fn () => $this->get($uri)->assertOk());

        $this->assertSame([], $deprecations);
    }

    public function test_blog_pages_with_posts_render_without_application_deprecations(): void
    {
        $posts = PostFactory::new()->count(4)->create();

        $deprecations = $this->collectApplicationDeprecations(function () use ($posts): void {
            $this->get(route('blog'))->assertOk();
            $this->get(route('blog.show', $posts->first()->slug))->assertOk();
        });

        $this->assertSame([], $deprecations);
    }

    public function test_health_check_endpoint_responds(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_unknown_url_returns_not_found(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound();
    }
}
