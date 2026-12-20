<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContactMessageResource\Pages;
use App\Models\ContactMessage;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Patient inquiries from the contact form. They are also e-mailed, but the
 * admin keeps every one of them, even when the e-mail goes missing.
 */
class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox';

    protected static ?string $activeNavigationIcon = 'heroicon-s-inbox';

    protected static ?string $navigationLabel = 'Запитвания';

    protected static ?string $modelLabel = 'запитване';

    protected static ?string $pluralModelLabel = 'запитвания';

    protected static ?int $navigationSort = 0;

    public static function getNavigationBadge(): ?string
    {
        $unhandled = ContactMessage::query()->unhandled()->count();

        return $unhandled > 0 ? (string) $unhandled : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                TextEntry::make('name')->label('Име'),
                TextEntry::make('phone')
                    ->label('Телефон')
                    ->url(fn (ContactMessage $record): string => 'tel:'.preg_replace('/[^0-9+]/', '', $record->phone))
                    ->copyable(),
                TextEntry::make('email')
                    ->label('Имейл')
                    ->placeholder('не е посочен')
                    ->url(fn (ContactMessage $record): ?string => $record->email ? 'mailto:'.$record->email : null)
                    ->copyable(),
                TextEntry::make('doctor')
                    ->label('Лекар')
                    ->formatStateUsing(fn (ContactMessage $record): string => $record->doctorName() ?? 'не е избран')
                    ->placeholder('не е избран'),
                TextEntry::make('created_at')->label('Получено')->dateTime('d.m.Y H:i'),
                TextEntry::make('handled_at')->label('Обработено')->dateTime('d.m.Y H:i')->placeholder('Не'),
                TextEntry::make('message')->label('Съобщение')->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-line']),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Получено')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Име')
                    ->weight('semibold')
                    ->description(fn (ContactMessage $record): string => $record->phone)
                    ->searchable(['name', 'phone', 'email']),
                Tables\Columns\TextColumn::make('doctor')
                    ->label('Лекар')
                    ->formatStateUsing(fn (ContactMessage $record): string => $record->doctorName() ?? '—')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('message')
                    ->label('Съобщение')
                    ->limit(70)
                    ->wrap(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->state(fn (ContactMessage $record): string => $record->isHandled() ? 'Обработено' : 'Ново')
                    ->color(fn (string $state): string => $state === 'Ново' ? 'warning' : 'success'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('handled_at')
                    ->label('Статус')
                    ->nullable()
                    ->placeholder('Всички')
                    ->trueLabel('Обработени')
                    ->falseLabel('Нови'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('markHandled')
                    ->label('Обработено')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ContactMessage $record): bool => ! $record->isHandled())
                    ->action(fn (ContactMessage $record) => $record->update(['handled_at' => now()])),
                Tables\Actions\Action::make('markUnhandled')
                    ->label('Върни като ново')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn (ContactMessage $record): bool => $record->isHandled())
                    ->action(fn (ContactMessage $record) => $record->update(['handled_at' => null])),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('markHandled')
                        ->label('Маркирай като обработени')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            ContactMessage::query()->whereKey($records->modelKeys())->update(['handled_at' => now()]);

                            Notification::make()->title('Обработени запитвания: '.$records->count())->success()->send();
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Няма запитвания')
            ->emptyStateDescription('Тук се появяват съобщенията от контактната форма на сайта.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageContactMessages::route('/'),
        ];
    }
}
