<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HotelResource\Pages;
use App\Filament\Resources\HotelResource\RelationManagers;
use App\Models\destination;
use App\Models\Hotel;
use Filament\Forms;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class HotelResource extends Resource
{
    use \App\Filament\Concerns\SharedCatalogue;

    protected static ?string $model = Hotel::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Hotels';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Hotels';

    protected static ?string $modelLabel = 'hotel';

    protected static ?string $pluralModelLabel = 'hotels';

    protected static ?string $recordTitleAttribute = 'hotelName';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(2)->schema([
                Select::make('hotel_category_id')
                    ->label('Hotel type')
                    ->relationship('hotel_category', 'category', fn ($query) => HotelCategoryResource::own($query))
                    ->required(),
                static::nameField()->label('Hotel name'),
                Select::make('destination_id')
                    ->label('Destination')
                    ->createOptionForm([DestinationResource::nameField()->label('Destination')])
                    ->createOptionUsing(fn (array $data) => destination::share($data)->getKey())
                    ->relationship('destination', 'Title', fn ($query) => DestinationResource::own($query))
                    ->required(),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('hotelName')
                    ->label('Hotel name')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('hotel_category.category')
                    ->label('Hotel type')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('destination.Title')
                    ->label('Destination')
                    ->sortable()
                    ->searchable(),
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
            'index' => Pages\ListHotels::route('/'),
            'create' => Pages\CreateHotel::route('/create'),
            'edit' => Pages\EditHotel::route('/{record}/edit'),
        ];
    }
}
