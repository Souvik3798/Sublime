<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HotelImageResource\Pages;
use App\Filament\Resources\HotelImageResource\RelationManagers;
use App\Models\Hotel;
use App\Models\HotelImage;
use Filament\Forms;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Storage;

class HotelImageResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = HotelImage::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Hotels';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Hotel photos';

    protected static ?string $modelLabel = 'hotel photos';

    protected static ?string $pluralModelLabel = 'hotel photos';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\Select::make('hotel_id')
                    ->label('Hotel')
                    ->relationship('hotel', 'hotelName', fn ($query) => HotelResource::own($query))
                    // One set of photos per hotel for each agency.
                    ->unique(table: HotelImage::class, ignoreRecord: true, modifyRuleUsing: fn ($rule, ?HotelImage $record) => $rule
                        ->where('user_id', $record?->user_id ?? auth()->user()?->agencyId()))
                    ->required(),
                Forms\Components\FileUpload::make('images')
                    ->label('Photos')
                    ->image()
                    ->imageCropAspectRatio('16:9')
                    ->directory('uploads/Hotel')
                    ->uploadingMessage('Uploading photos...')
                    ->multiple()
                    ->reorderable()
                    ->maxFiles(40)
                    ->helperText('Customers see the first four. Drag to change the order.')
                    ->appendFiles()
                    ->required(),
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
                Tables\Columns\TextColumn::make('hotel.hotelName')
                    ->label('Hotel')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\ImageColumn::make('images')
                    ->label('Photos')
                    ->stacked()
                    ->height(56),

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
            'index' => Pages\ListHotelImages::route('/'),
            'create' => Pages\CreateHotelImage::route('/create'),
            'edit' => Pages\EditHotelImage::route('/{record}/edit'),
        ];
    }
}
