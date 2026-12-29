<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FerryResource\Pages;
use App\Filament\Resources\FerryResource\RelationManagers;
use App\Models\Ferry;
use Filament\Forms;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class FerryResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = Ferry::class;

    protected static ?string $navigationIcon = 'heroicon-o-lifebuoy';

    protected static ?string $navigationGroup = 'Transport';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Ferries';

    protected static ?string $modelLabel = 'ferry';

    protected static ?string $pluralModelLabel = 'ferries';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('Title')
                    ->label('Ferry')
                    ->required(),

                Repeater::make('price')
                    ->label('Price by route and class')
                    ->schema([
                        Select::make('location')
                            ->label('Route')
                            ->options([
                                'PB-HL' => 'PB-HL',
                                'HL-NL' => 'HL-NL',
                                'NL-PB' => 'NL-PB',
                                'HL-PB' => 'HL-PB'
                            ])
                            ->required(),
                        Select::make('class')
                            ->label('Class')
                            ->options([
                                'Economy' => 'Economy',
                                'Premium' => 'Premium',
                                'Royal' => 'Royal',
                                'Luxury' => 'Luxury',
                                'Deluxe' => 'Deluxe',
                                'Silver' => 'Silver',
                                'Magesty' => 'Majesty',
                            ])
                            ->required(),
                        TextInput::make('price')
                            ->label('Price')
                            ->numeric()
                            ->prefix('₹')
                            ->required(),
                    ])
                    ->columns(3),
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
                Tables\Columns\TextColumn::make('Title')
                    ->label('Ferry')
                    ->sortable()
                    ->searchable(),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                static::agencyFilter(),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListFerries::route('/'),
            'create' => Pages\CreateFerry::route('/create'),
            'edit' => Pages\EditFerry::route('/{record}/edit'),
        ];
    }
}
