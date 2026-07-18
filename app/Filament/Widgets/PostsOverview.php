<?php

namespace App\Filament\Widgets;

use App\Models\Post;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class PostsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $months = collect(range(5, 0))->map(fn (int $i): Carbon => now()->subMonths($i));

        $monthlyCounts = $months->map(
            fn (Carbon $month): int => Post::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->count()
        )->all();

        $total = Post::count();
        $categories = Post::query()->distinct()->count('excerpt');
        $thisMonth = Post::whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();
        $latest = Post::latest()->first();

        return [
            Stat::make('Общо статии', $total)
                ->description('Публикувани в блога')
                ->descriptionIcon('heroicon-m-document-text')
                ->chart($monthlyCounts)
                ->color('primary'),

            Stat::make('Категории', $categories)
                ->description('Различни рубрики')
                ->descriptionIcon('heroicon-m-tag')
                ->color('gray'),

            Stat::make('Този месец', $thisMonth)
                ->description('Нови статии')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('success'),

            Stat::make('Последна статия', $latest?->created_at?->translatedFormat('d M Y') ?? '—')
                ->description($latest?->title ? \Illuminate\Support\Str::limit($latest->title, 32) : 'Все още няма статии')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
        ];
    }
}
