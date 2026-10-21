<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\PostResource;
use App\Filament\Widgets\LatestPosts;
use App\Filament\Widgets\PostsChart;
use App\Filament\Widgets\PostsOverview;
use Database\Factories\PostFactory;
use Filament\Pages\Dashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\Concerns\InteractsWithAdminPanel;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    use InteractsWithAdminPanel;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelAdmin();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_mounts_every_widget(): void
    {
        $this->get(Dashboard::getUrl())
            ->assertOk()
            ->assertSeeLivewire(PostsOverview::class)
            ->assertSeeLivewire(PostsChart::class)
            ->assertSeeLivewire(LatestPosts::class);
    }

    public function test_posts_overview_widget_renders_stats(): void
    {
        PostFactory::new()->inCategory('Новини')->create(['created_at' => now()->subDays(2)]);
        $latest = PostFactory::new()->inCategory('Съвети')->create([
            'title' => 'Последната публикувана статия в блога',
            'created_at' => now(),
        ]);

        Livewire::test(PostsOverview::class)
            ->assertOk()
            ->assertSee('Общо статии')
            ->assertSee('Категории')
            ->assertSee('Този месец')
            ->assertSee(Str::limit($latest->title, 32));
    }

    public function test_posts_overview_widget_renders_without_posts(): void
    {
        Livewire::test(PostsOverview::class)
            ->assertOk()
            ->assertSee('Все още няма статии');
    }

    public function test_posts_chart_counts_posts_per_month_for_the_last_year(): void
    {
        Carbon::setTestNow('2026-10-15 12:00:00');
        $this->app->setLocale('en');

        PostFactory::new()->count(2)->create(['created_at' => '2026-10-03 10:00:00']);
        PostFactory::new()->create(['created_at' => '2026-09-20 10:00:00']);
        PostFactory::new()->create(['created_at' => '2025-11-05 10:00:00']);
        PostFactory::new()->create(['created_at' => '2025-10-05 10:00:00']);

        Livewire::test(PostsChart::class)
            ->assertOk()
            ->assertSee('Публикации по месеци');

        $data = $this->chartData();

        $this->assertCount(12, $data['labels']);
        $this->assertSame('Nov 2025', $data['labels'][0]);
        $this->assertSame('Oct 2026', $data['labels'][11]);
        $this->assertSame([1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 2], $data['datasets'][0]['data']);
    }

    public function test_latest_posts_widget_lists_the_five_newest_posts(): void
    {
        $posts = collect(range(5, 0))->map(
            fn (int $daysAgo) => PostFactory::new()->create(['created_at' => now()->subDays($daysAgo)]),
        );

        $oldest = $posts->first();
        $newestFiveNewestFirst = $posts->slice(1)->reverse()->values();
        $newest = $newestFiveNewestFirst->first();

        Livewire::test(LatestPosts::class)
            ->assertOk()
            ->assertCanSeeTableRecords($newestFiveNewestFirst, inOrder: true)
            ->assertCanNotSeeTableRecords([$oldest])
            ->assertTableActionHasUrl('view', url('/blog/'.$newest->slug), record: $newest)
            ->assertTableActionHasUrl('edit', PostResource::getUrl('edit', ['record' => $newest]), record: $newest);
    }

    /**
     * @return array{labels: list<string>, datasets: list<array{data: list<int>}>}
     */
    private function chartData(): array
    {
        $getData = new ReflectionMethod(PostsChart::class, 'getData');

        return $getData->invoke(new PostsChart);
    }
}
