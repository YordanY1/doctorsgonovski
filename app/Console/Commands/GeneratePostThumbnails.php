<?php

namespace App\Console\Commands;

use App\Models\Post;
use GdImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Blog cards are ~400px wide, but covers are uploaded and imported at up to
 * 2048px (250 KB+ each). This makes an 800px WebP copy of every cover
 * (Post::coverUrl() uses it once it exists). Scheduled, so covers uploaded in
 * the admin or imported from Facebook get theirs within minutes.
 */
class GeneratePostThumbnails extends Command
{
    protected $signature = 'posts:thumbnails';

    protected $description = 'Създава малки WebP копия на кориците за картите в блога';

    public const WIDTH = 800;

    private const QUALITY = 80;

    public function handle(): int
    {
        if (! function_exists('imagewebp')) {
            $this->warn('PHP GD няма поддръжка на WebP — пропускам.');

            return self::SUCCESS;
        }

        $disk = Storage::disk('public');
        $created = 0;

        Post::query()->whereNotNull('image')->pluck('image')->filter()->unique()->each(function (string $image) use ($disk, &$created): void {
            $thumbnail = Post::thumbnailPathFor($image);

            if ($disk->exists($thumbnail) || ! $disk->exists($image)) {
                return;
            }

            $disk->makeDirectory(dirname($thumbnail));

            if ($this->createThumbnail($disk->path($image), $disk->path($thumbnail))) {
                $created++;
            }
        });

        $this->info("Създадени умалени копия: {$created}.");

        return self::SUCCESS;
    }

    private function createThumbnail(string $sourcePath, string $targetPath): bool
    {
        try {
            $image = $this->load($sourcePath);

            if ($image === null) {
                return false;
            }

            if (imagesx($image) > self::WIDTH) {
                $image = imagescale($image, self::WIDTH) ?: $image;
            }

            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);

            return imagewebp($image, $targetPath, self::QUALITY);
        } catch (Throwable $exception) {
            $this->warn('Пропусната: '.basename($sourcePath).' ('.$exception->getMessage().')');

            return false;
        }
    }

    /**
     * Phone photos keep their rotation in EXIF, which GD ignores. Without the
     * exif extension such photos are left alone (the card shows the original)
     * rather than risk a sideways copy.
     */
    private function load(string $path): ?GdImage
    {
        $type = @getimagesize($path)[2] ?? null;

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            default => false,
        };

        if (! $image instanceof GdImage) {
            return null;
        }

        if ($type !== IMAGETYPE_JPEG) {
            return $image;
        }

        if (! function_exists('exif_read_data')) {
            return str_contains((string) file_get_contents($path, length: 65536), "Exif\0\0") ? null : $image;
        }

        $angle = match ((int) (@exif_read_data($path)['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }
}
