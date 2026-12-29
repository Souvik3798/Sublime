<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CabResource\Pages;
use App\Filament\Resources\CabResource\RelationManagers;
use App\Models\Cab;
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

class CabResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = Cab::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Transport';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Cabs';

    protected static ?string $modelLabel = 'cab service';

    protected static ?string $pluralModelLabel = 'cab services';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('Title')
                    ->label('Cab service')
                    ->required(),

                Repeater::make('price')
                    ->label('Price by vehicle size')
                    ->schema([
                        Select::make('vehicle_type')
                            ->label('Vehicle size')
                            ->options([
                                '7' => '7-seater',
                                '13' => '13-seater',
                                '17' => '17-seater',
                                '26' => '26-seater',
                            ])
                            ->required(),
                        TextInput::make('price')
                            ->label('Price')
                            ->numeric()
                            ->prefix('₹')
                            ->required(),
                    ])
                    ->columns(2),

                Hidden::make('user_id')
                    ->default(auth()->user()?->agencyId()),
                ]),
            ]);
    }


    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                static::agencyColumn(),
                Tables\Columns\TextColumn::make('Title')
                    ->label('Cab service')
                    ->sortable()
                    ->searchable(),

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
            'index' => Pages\ListCabs::route('/'),
            'create' => Pages\CreateCab::route('/create'),
            'edit' => Pages\EditCab::route('/{record}/edit'),
        ];
    }
}
