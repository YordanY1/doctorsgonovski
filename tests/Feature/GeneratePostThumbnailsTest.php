<?php

namespace Tests\Feature;

use App\Console\Commands\GeneratePostThumbnails;
use App\Models\Post;
use Database\Factories\PostFactory;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GeneratePostThumbnailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_large_covers_get_a_small_webp_copy_used_by_the_cards(): void
    {
        $this->storeImage('blogs/wide.jpg', 2048, 1152);
        $this->storeImage('blogs/small.png', 400, 500, 'png');
        $wide = PostFactory::new()->create(['image' => 'blogs/wide.jpg']);
        $small = PostFactory::new()->create(['image' => 'blogs/small.png']);

        $this->assertSame(asset('storage/blogs/wide.jpg'), $wide->coverUrl());

        $this->artisan('posts:thumbnails')
            ->expectsOutputToContain('Създадени умалени копия: 2.')
            ->assertSuccessful();

        $disk = Storage::disk('public');
        [$width, $height, $type] = getimagesize($disk->path('blogs/thumbs/wide.jpg.webp'));

        $this->assertSame([GeneratePostThumbnails::WIDTH, 450, IMAGETYPE_WEBP], [$width, $height, $type]);
        $this->assertSame(400, getimagesize($disk->path('blogs/thumbs/small.png.webp'))[0]);
        $this->assertSame(asset('storage/blogs/thumbs/wide.jpg.webp'), $wide->coverUrl());
        $this->assertSame(asset('storage/blogs/thumbs/small.png.webp'), $small->coverUrl());

        $this->get(route('blog'))->assertSee('storage/blogs/thumbs/', false);
        $this->get(route('blog.show', $wide->slug))->assertSee('src="'.asset('storage/blogs/wide.jpg').'"', false);
    }

    public function test_existing_copies_and_missing_or_broken_files_are_skipped(): void
    {
        $this->storeImage('blogs/wide.jpg', 1600, 900);
        Storage::disk('public')->put('blogs/broken.jpg', 'not an image');
        PostFactory::new()->create(['image' => 'blogs/wide.jpg']);
        PostFactory::new()->create(['image' => 'blogs/broken.jpg']);
        PostFactory::new()->create(['image' => 'blogs/deleted.jpg']);
        PostFactory::new()->create(['image' => null]);

        $this->artisan('posts:thumbnails')->expectsOutputToContain('Създадени умалени копия: 1.')->assertSuccessful();
        $this->artisan('posts:thumbnails')->expectsOutputToContain('Създадени умалени копия: 0.')->assertSuccessful();

        $this->assertSame(['blogs/thumbs/wide.jpg.webp'], Storage::disk('public')->files('blogs/thumbs'));
        $this->assertSame(asset('storage/blogs/broken.jpg'), Post::query()->where('image', 'blogs/broken.jpg')->sole()->coverUrl());
    }

    public function test_thumbnails_are_made_every_fifteen_minutes(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'posts:thumbnails'));

        $this->assertNotNull($event);
        $this->assertSame('*/15 * * * *', $event->expression);
    }

    private function storeImage(string $path, int $width, int $height, string $format = 'jpeg'): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 249, 115, 22));

        ob_start();
        $format === 'png' ? imagepng($image) : imagejpeg($image, null, 90);
        Storage::disk('public')->put($path, (string) ob_get_clean());
    }
}
