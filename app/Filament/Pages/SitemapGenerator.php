<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;

class SitemapGenerator extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static string $view = 'filament.pages.sitemap-generator';

    protected static ?string $navigationLabel = 'Sitemap';

    protected static ?string $navigationGroup = 'Инструменти';

    protected static ?string $title = 'Генериране на Sitemap';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label('Генерирай Sitemap')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->action(function (): void {
                    Artisan::call('sitemap:generate');

                    Notification::make()
                        ->title('Sitemap беше генериран успешно')
                        ->body('Файлът sitemap.xml е обновен.')
                        ->success()
                        ->send();
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $path = public_path('sitemap.xml');
        $exists = file_exists($path);

        return [
            'exists' => $exists,
            'lastGenerated' => $exists ? Carbon::createFromTimestamp(filemtime($path)) : null,
            'sitemapUrl' => url('sitemap.xml'),
        ];
    }
}
