<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RoomCategoryResource\Pages;
use App\Filament\Resources\RoomCategoryResource\RelationManagers;
use App\Models\RoomCategory;
use Filament\Forms;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RoomCategoryResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = RoomCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'Hotels';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Room types';

    protected static ?string $modelLabel = 'room type';

    protected static ?string $pluralModelLabel = 'room types';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('category')
                    ->label('Room type')
                    ->required(),
                Forms\Components\Select::make('hotel_id')
                    ->label('Hotel')
                    ->relationship('hotel', 'hotelName', fn ($query) => HotelResource::own($query))
                    ->required(),
                Forms\Components\TextInput::make('cp')
                    ->label('CP – breakfast')
                    ->prefix('₹')
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('map')
                    ->label('MAP – breakfast and dinner')
                    ->prefix('₹')
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('ap')
                    ->label('AP – all meals')
                    ->prefix('₹')
                    ->numeric()
                    ->required(),

                Forms\Components\Section::make('Seasonal rates')
                    ->description('Leave empty to use the normal rate.')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('cp_seasonal')
                            ->label('CP – breakfast')
                            ->prefix('₹')
                            ->numeric(),
                        Forms\Components\TextInput::make('map_seasonal')
                            ->label('MAP – breakfast and dinner')
                            ->prefix('₹')
                            ->numeric(),
                        Forms\Components\TextInput::make('ap_seasonal')
                            ->label('AP – all meals')
                            ->prefix('₹')
                            ->numeric(),
                    ]),

                Hidden::make('user_id')
                    ->default(auth()->user()?->agencyId())
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                static::agencyColumn(),
                Tables\Columns\TextColumn::make('category')
                    ->label('Room type')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('hotel.hotelName')
                    ->label('Hotel')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('cp')->label('CP')->prefix('₹')->numeric(),
                Tables\Columns\TextColumn::make('map')->label('MAP')->prefix('₹')->numeric(),
                Tables\Columns\TextColumn::make('ap')->label('AP')->prefix('₹')->numeric(),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                static::agencyFilter(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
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
            'index' => Pages\ListRoomCategories::route('/'),
            'create' => Pages\CreateRoomCategory::route('/create'),
            'edit' => Pages\EditRoomCategory::route('/{record}/edit'),
        ];
    }
}
