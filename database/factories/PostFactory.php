<?php

namespace Database\Factories;

use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Post does not use the HasFactory trait, so build instances with PostFactory::new().
 *
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @var class-string<Post>
     */
    protected $model = Post::class;

    /**
     * Mirrors the category options offered by the Filament PostResource form.
     *
     * @var list<string>
     */
    public const CATEGORIES = ['Интервю', 'Съвети', 'Новини', 'Обща информация'];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(5), '.');

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'excerpt' => fake()->randomElement(self::CATEGORIES),
            'content' => collect(fake()->paragraphs(3))
                ->map(fn (string $paragraph): string => "<p>{$paragraph}</p>")
                ->implode(''),
            'external_url' => null,
            'image' => null,
            'published_at' => now(),
        ];
    }

    public function inCategory(string $category): static
    {
        return $this->state(fn (array $attributes): array => [
            'excerpt' => $category,
        ]);
    }

    public function withExternalUrl(string $url = 'https://example.com/original-article'): static
    {
        return $this->state(fn (array $attributes): array => [
            'external_url' => $url,
        ]);
    }
}
