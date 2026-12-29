<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockImagesResource\Pages;
use App\Filament\Resources\StockImagesResource\RelationManagers;
use App\Models\StockImages;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class StockImagesResource extends Resource
{
    protected static ?string $model = StockImages::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationLabel = 'Stock photos';

    protected static ?string $modelLabel = 'stock photo';

    protected static ?string $navigationGroup = 'Tools';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                FileUpload::make('image')
                    ->image()
                    ->directory('uploads/StockImages')
                    ->uploadingMessage('Uploading Images...')
                    ->required(),
                Forms\Components\TextInput::make('name'),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Stack::make([
                    Tables\Columns\TextColumn::make('name')
                        ->searchable(),
                    Tables\Columns\ImageColumn::make('image')
                        ->height(200),
                ])
            ])
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Action::make('Download')
                    ->icon('heroicon-s-arrow-down-tray')
                    ->color('success')
                    ->action(function (StockImages $record) {
                        $filePath = 'uploads/StockImages/' . basename($record->image);
                        if (Storage::disk('public')->missing($filePath)) {
                            Notification::make()->danger()->title('This photo\'s file is missing')->send();

                            return null;
                        }

                        return Storage::disk('public')->download($filePath);
                    }),

            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockImages::route('/'),
            'create' => Pages\CreateStockImages::route('/create'),
            'edit' => Pages\EditStockImages::route('/{record}/edit'),
        ];
    }


    public static function canCreate(): bool
    {
        return (bool) Auth::user()?->isAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) Auth::user()?->isAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return (bool) Auth::user()?->isAdmin();
    }
}
