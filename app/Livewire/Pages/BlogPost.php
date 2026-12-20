<?php

namespace App\Livewire\Pages;

use App\Models\Post;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

class BlogPost extends Component
{
    #[Url(as: 'slug')]
    public string $slug;

    public Post $post;

    public function mount()
    {
        $this->post = Post::where('slug', $this->slug)
            ->when(! $this->viewerCanPreviewDrafts(), fn (Builder $query) => $query->published())
            ->firstOrFail();
    }

    public function render()
    {
        $related = Post::published()
            ->where('id', '!=', $this->post->id)
            ->where('excerpt', $this->post->excerpt)
            ->latest()
            ->limit(3)
            ->get();

        if ($related->isEmpty()) {
            $related = Post::published()
                ->where('id', '!=', $this->post->id)
                ->latest()
                ->limit(3)
                ->get();
        }

        return view('livewire.pages.blog-post', [
            'related' => $related,
        ])
            ->layout('layouts.app', [
                'metaTitle' => $this->post->title.' | Блог на Doctors Gonovski',
                'metaDescription' => Str::of(strip_tags($this->post->content))->squish()->limit(160)->toString(),
                'metaKeywords' => $this->post->excerpt ?? 'блог, здраве, медицински съвети, лекари, ортопедия, кардиология',
                'metaAuthor' => 'Doctors Gonovski',
                'ogType' => 'article',
                'ogImage' => $this->post->image ? asset('storage/'.$this->post->image) : null,
                'structuredData' => $this->structuredData(),
            ]);
    }

    /**
     * schema.org BlogPosting, so Google can show the article with its date and image.
     *
     * @return array<string, mixed>
     */
    private function structuredData(): array
    {
        $publishedAt = Carbon::parse($this->post->published_at ?? $this->post->created_at);
        $clinic = [
            '@type' => 'MedicalClinic',
            'name' => 'Doctors Gonovski',
            'url' => url('/'),
            'logo' => asset('images/logo_heart-1.png'),
        ];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => Str::limit($this->post->title, 105),
            'datePublished' => $publishedAt->toIso8601String(),
            'dateModified' => ($this->post->updated_at ?? $publishedAt)->toIso8601String(),
            'image' => $this->post->image ? [asset('storage/'.$this->post->image)] : null,
            'mainEntityOfPage' => route('blog.show', $this->post->slug),
            'author' => $clinic,
            'publisher' => $clinic,
        ]);
    }

    /**
     * Admins can open a draft from the panel ("Виж") to preview it; everyone else gets a 404.
     */
    private function viewerCanPreviewDrafts(): bool
    {
        $user = auth()->user();

        return $user instanceof FilamentUser && $user->canAccessPanel(Filament::getPanel('admin'));
    }
}
