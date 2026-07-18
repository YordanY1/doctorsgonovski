<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostResource\Pages;
use App\Models\Post;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $activeNavigationIcon = 'heroicon-s-newspaper';

    protected static ?string $navigationLabel = 'Блог';

    protected static ?string $navigationGroup = 'Съдържание';

    protected static ?string $modelLabel = 'статия';

    protected static ?string $pluralModelLabel = 'статии';

    protected static ?int $navigationSort = 1;

    /** @var array<string, string> */
    protected const CATEGORIES = [
        'Интервю' => 'Интервю',
        'Съвети' => 'Съвети',
        'Новини' => 'Новини',
        'Обща информация' => 'Обща информация',
    ];

    public static function getNavigationBadge(): ?string
    {
        return (string) Post::count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Group::make()
                    ->schema([
                        Section::make('Съдържание')
                            ->description('Основната информация за статията.')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                TextInput::make('title')
                                    ->label('Заглавие')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, ?string $state, string $operation): void {
                                        if ($operation === 'create') {
                                            $set('slug', Str::slug((string) $state));
                                        }
                                    })
                                    ->columnSpanFull(),

                                TextInput::make('slug')
                                    ->label('URL адрес (slug)')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->prefix('/blog/')
                                    ->helperText('Генерира се автоматично от заглавието — може да се редактира.')
                                    ->columnSpanFull(),

                                RichEditor::make('content')
                                    ->label('Съдържание')
                                    ->required()
                                    ->toolbarButtons([
                                        'bold', 'italic', 'underline', 'strike', 'link',
                                        'h2', 'h3', 'bulletList', 'orderedList', 'blockquote',
                                        'undo', 'redo',
                                    ])
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Group::make()
                    ->schema([
                        Section::make('Публикуване')
                            ->icon('heroicon-o-calendar-days')
                            ->schema([
                                Select::make('excerpt')
                                    ->label('Категория')
                                    ->required()
                                    ->native(false)
                                    ->options(self::CATEGORIES),

                                DateTimePicker::make('published_at')
                                    ->label('Дата на публикуване')
                                    ->default(now())
                                    ->native(false)
                                    ->displayFormat('d.m.Y H:i'),

                                TextInput::make('external_url')
                                    ->label('Външен линк')
                                    ->placeholder('https://...')
                                    ->url()
                                    ->helperText('По избор — към оригиналния източник.'),

                                Placeholder::make('created_at_info')
                                    ->label('Създадена')
                                    ->content(fn (?Post $record): string => $record?->created_at?->translatedFormat('d F Y, H:i') ?? 'Нова статия')
                                    ->visible(fn (?Post $record): bool => $record !== null),
                            ]),

                        Section::make('Корица')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                FileUpload::make('image')
                                    ->label('Изображение')
                                    ->image()
                                    ->directory('blogs')
                                    ->imageEditor()
                                    ->imageEditorAspectRatios(['16:9', '4:3', '1:1'])
                                    ->downloadable()
                                    ->visibility('public')
                                    ->disk('public'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Корица')
                    ->disk('public')
                    ->height(48)
                    ->width(64)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover'])
                    ->defaultImageUrl(asset('images/logo_heart-1.png')),

                Tables\Columns\TextColumn::make('title')
                    ->label('Заглавие')
                    ->weight('semibold')
                    ->description(fn (Post $record): ?string => $record->external_url ? 'Външен източник' : null)
                    ->limit(55)
                    ->tooltip(fn (Post $record): string => $record->title)
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('excerpt')
                    ->label('Категория')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Новини' => 'info',
                        'Съвети' => 'success',
                        'Интервю' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\IconColumn::make('external_url')
                    ->label('Линк')
                    ->boolean()
                    ->trueIcon('heroicon-o-link')
                    ->falseIcon('heroicon-o-minus-small')
                    ->getStateUsing(fn (Post $record): bool => filled($record->external_url)),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('excerpt')
                    ->label('Категория')
                    ->options(self::CATEGORIES),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Виж')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (Post $record): string => url('/blog/'.$record->slug))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Все още няма статии')
            ->emptyStateDescription('Създайте първата статия за блога.')
            ->emptyStateIcon('heroicon-o-newspaper');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
