<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\SitemapGenerator;
use App\Models\Post;
use Database\Factories\PostFactory;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Livewire;
use SimpleXMLElement;
use Tests\Concerns\InteractsWithAdminPanel;
use Tests\TestCase;

/**
 * public/sitemap.xml is the live sitemap of a working copy (regenerated nightly, not tracked by git),
 * so every test that can trigger generation first points public_path() at a throw-away directory
 * and finally asserts the real file is untouched.
 */
class SitemapGeneratorTest extends TestCase
{
    use InteractsWithAdminPanel;
    use RefreshDatabase;

    private string $committedSitemapPath;

    private ?string $committedSitemapHash;

    private ?string $sandboxPublicPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->committedSitemapPath = public_path('sitemap.xml');
        $this->committedSitemapHash = is_file($this->committedSitemapPath) ? md5_file($this->committedSitemapPath) : null;

        $this->actingAsPanelAdmin();
    }

    protected function tearDown(): void
    {
        if ($this->sandboxPublicPath !== null) {
            File::deleteDirectory($this->sandboxPublicPath);
        }

        parent::tearDown();
    }

    public function test_sitemap_page_renders_for_an_admin(): void
    {
        $this->get(SitemapGenerator::getUrl())
            ->assertOk()
            ->assertSeeLivewire(SitemapGenerator::class)
            ->assertSee('Генериране на Sitemap')
            ->assertSee('Генерирай Sitemap');

        $this->assertCommittedSitemapIsUntouched();
    }

    public function test_sitemap_page_reports_a_missing_sitemap(): void
    {
        $this->sandboxPublicPath();

        Livewire::test(SitemapGenerator::class)
            ->assertOk()
            ->assertSee('Все още не е генериран')
            ->assertDontSee('Отвори sitemap.xml');
    }

    public function test_generate_action_writes_a_sitemap_with_pages_and_posts(): void
    {
        $sandbox = $this->sandboxPublicPath();
        $posts = PostFactory::new()->count(2)->create();

        Livewire::test(SitemapGenerator::class)
            ->assertActionExists('generate')
            ->callAction('generate')
            ->assertHasNoActionErrors()
            ->assertNotified('Sitemap беше генериран успешно')
            ->assertSee('Sitemap е наличен')
            ->assertSee('Отвори sitemap.xml');

        $locations = $this->sitemapLocations($sandbox.DIRECTORY_SEPARATOR.'sitemap.xml');

        $expectedLocations = [
            route('home'),
            route('about'),
            route('doctors'),
            route('contact'),
            route('blog'),
            route('terms-of-use'),
            ...$posts->map(fn (Post $post): string => route('blog.show', $post->slug))->all(),
        ];

        $this->assertEqualsCanonicalizing($expectedLocations, $locations);
        $this->assertCommittedSitemapIsUntouched();
    }

    public function test_sitemap_generate_command_writes_the_sitemap(): void
    {
        $sandbox = $this->sandboxPublicPath();
        $post = PostFactory::new()->create();

        $this->artisan('sitemap:generate')->assertSuccessful();

        $this->assertContains(
            route('blog.show', $post->slug),
            $this->sitemapLocations($sandbox.DIRECTORY_SEPARATOR.'sitemap.xml'),
        );
        $this->assertCommittedSitemapIsUntouched();
    }

    public function test_the_sitemap_is_regenerated_every_night(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'sitemap:generate'));

        $this->assertNotNull($event);
        $this->assertSame('0 3 * * *', $event->expression);
        $this->assertSame('Europe/Sofia', $event->timezone);

        $this->assertCommittedSitemapIsUntouched();
    }

    public function test_sitemap_leaves_out_draft_posts(): void
    {
        $sandbox = $this->sandboxPublicPath();
        $published = PostFactory::new()->create();
        $draft = PostFactory::new()->draft()->create();

        $this->artisan('sitemap:generate')->assertSuccessful();

        $locations = $this->sitemapLocations($sandbox.DIRECTORY_SEPARATOR.'sitemap.xml');

        $this->assertContains(route('blog.show', $published->slug), $locations);
        $this->assertNotContains(route('blog.show', $draft->slug), $locations);
        $this->assertCommittedSitemapIsUntouched();
    }

    private function sandboxPublicPath(): string
    {
        $this->sandboxPublicPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sitemap-test-'.Str::random(12);

        File::ensureDirectoryExists($this->sandboxPublicPath);

        $this->app->usePublicPath($this->sandboxPublicPath);

        $this->assertNotSame(
            realpath(dirname($this->committedSitemapPath)),
            realpath(dirname(public_path('sitemap.xml'))),
            'public_path() still points at the real public directory; refusing to generate a sitemap.',
        );

        return $this->sandboxPublicPath;
    }

    /**
     * @return list<string>
     */
    private function sitemapLocations(string $path): array
    {
        $this->assertFileExists($path);

        $xml = new SimpleXMLElement(File::get($path));
        $xml->registerXPathNamespace('sm', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        return array_map(fn (SimpleXMLElement $loc): string => trim((string) $loc), $xml->xpath('//sm:url/sm:loc'));
    }

    private function assertCommittedSitemapIsUntouched(): void
    {
        $this->assertSame(
            $this->committedSitemapHash,
            is_file($this->committedSitemapPath) ? md5_file($this->committedSitemapPath) : null,
            'The committed public/sitemap.xml was modified by a test.',
        );
    }
}
