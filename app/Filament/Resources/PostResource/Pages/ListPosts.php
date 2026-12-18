<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Resources\PostResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('syncFacebook')
                ->label('Синхронизирай с Facebook')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->visible(fn (): bool => filled(config('services.facebook.page_id')) && filled(config('services.facebook.page_token')))
                ->action(function (): void {
                    $succeeded = Artisan::call('facebook:sync-posts') === 0;
                    $summary = Str::of(Artisan::output())->trim()->explode("\n")->last();

                    Notification::make()
                        ->title($succeeded ? 'Синхронизацията приключи' : 'Синхронизацията не успя')
                        ->body($summary)
                        ->status($succeeded ? 'success' : 'danger')
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
