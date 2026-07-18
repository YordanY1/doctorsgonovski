<?php

namespace App\Filament\Widgets;

use App\Models\Post;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestPosts extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Последни статии';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Post::query()->latest())
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Корица')
                    ->disk('public')
                    ->height(44)
                    ->width(44)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover'])
                    ->defaultImageUrl(asset('images/logo_heart-1.png')),

                Tables\Columns\TextColumn::make('title')
                    ->label('Заглавие')
                    ->weight('semibold')
                    ->limit(48)
                    ->searchable()
                    ->tooltip(fn (Post $record): string => $record->title),

                Tables\Columns\TextColumn::make('excerpt')
                    ->label('Категория')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Дата')
                    ->since()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Виж')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (Post $record): string => url('/blog/'.$record->slug))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('edit')
                    ->label('Редактирай')
                    ->icon('heroicon-m-pencil-square')
                    ->url(fn (Post $record): string => \App\Filament\Resources\PostResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
