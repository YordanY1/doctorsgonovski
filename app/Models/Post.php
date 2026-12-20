<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    protected $guarded = ['id'];

    private const WORDS_PER_MINUTE = 180;

    public static function boot()
    {
        parent::boot();

        static::creating(function ($post) {
            if (! $post->slug) {
                $post->slug = Str::slug($post->title);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_draft' => 'boolean',
        ];
    }

    /**
     * Posts that are visible on the public site (drafts are hidden).
     *
     * @param  Builder<Post>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_draft', false);
    }

    public function isFromFacebook(): bool
    {
        return filled($this->facebook_post_id);
    }

    /**
     * Counted with a Unicode-aware split: str_word_count() only knows Latin
     * letters and counted Cyrillic text about five times too long.
     */
    public function readingMinutes(): int
    {
        $text = html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $words = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return max(1, (int) ceil(count($words) / self::WORDS_PER_MINUTE));
    }

    /**
     * Small WebP copy made by `posts:thumbnails` for the blog cards; the full
     * image is used until the copy exists.
     */
    public function coverUrl(): ?string
    {
        if (blank($this->image)) {
            return null;
        }

        $thumbnail = self::thumbnailPathFor($this->image);

        return asset('storage/'.(Storage::disk('public')->exists($thumbnail) ? $thumbnail : $this->image));
    }

    public static function thumbnailPathFor(string $image): string
    {
        return 'blogs/thumbs/'.basename($image).'.webp';
    }
}
