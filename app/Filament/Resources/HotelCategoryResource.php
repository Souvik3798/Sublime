<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HotelCategoryResource\Pages;
use App\Filament\Resources\HotelCategoryResource\RelationManagers;
use App\Models\HotelCategory;
use Filament\Forms;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class HotelCategoryResource extends Resource
{
    use \App\Filament\Concerns\SharedCatalogue;

    protected static ?string $model = HotelCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationGroup = 'Hotels';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Hotel types';

    protected static ?string $modelLabel = 'hotel type';

    protected static ?string $pluralModelLabel = 'hotel types';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(2)->schema([
                static::nameField()->label('Hotel type'),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('category')
                    ->label('Hotel type')
                    ->searchable()
                    ->sortable(),
                ...static::sharedColumns(),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                ...static::sharedFilters(),
            ])
            ->actions([
                ...static::sharedActions(),
                Tables\Actions\EditAction::make(),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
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
            'index' => Pages\ListHotelCategories::route('/'),
            'create' => Pages\CreateHotelCategory::route('/create'),
            'edit' => Pages\EditHotelCategory::route('/{record}/edit'),
        ];
    }
}
