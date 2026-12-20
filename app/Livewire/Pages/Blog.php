<?php

namespace App\Livewire\Pages;

use App\Models\Post;
use Livewire\Component;

class Blog extends Component
{
    public const PAGE_SIZE = 12;

    /** Featured article plus the grid; "Покажи още" adds another page. */
    public int $visible = self::PAGE_SIZE + 1;

    public function showMore(): void
    {
        $this->visible += self::PAGE_SIZE;
    }

    public function render()
    {
        $posts = Post::published()->latest()->limit($this->visible + 1)->get();

        return view('livewire.pages.blog', [
            'posts' => $posts->take($this->visible),
            'hasMore' => $posts->count() > $this->visible,
        ])->layout('layouts.app', [
            'metaTitle' => 'Блог | Здравни съвети от д-р Гоновски',
            'metaDescription' => 'Прочетете съвети от ортопед и кардиолог, полезни за вашето здраве.',
            'metaKeywords' => 'здраве, ортопед, кардиолог, блог, доктор Гоновски, медицински статии',
            'metaAuthor' => 'Doctors Gonovski',
        ]);
    }
}
