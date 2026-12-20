<?php

use App\Models\Post;
use App\Support\FacebookPostTitle;
use Illuminate\Database\Migrations\Migration;

/**
 * Titles of imported Facebook posts used to be cut at 130 characters with "…"
 * ("…конгреса на Европейската асоциация по … към Европейското…"). They are
 * rebuilt from the post text with the rules in FacebookPostTitle. Only titles
 * that still end with "…" are touched, so titles edited in the admin stay,
 * and slugs (the article URLs) never change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Post::query()
            ->whereNotNull('facebook_post_id')
            ->where('title', 'like', '%…')
            ->each(function (Post $post): void {
                $title = FacebookPostTitle::fromContent((string) $post->content, $post->created_at ?? now());

                if ($title !== $post->title && ! str_starts_with($title, 'Новина от')) {
                    $post->title = $title;
                    $post->save();
                }
            });
    }

    public function down(): void
    {
        //
    }
};
