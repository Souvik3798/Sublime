<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AddonResource\Pages;
use App\Filament\Resources\AddonResource\RelationManagers;
use App\Models\Addon;
use Filament\Forms;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AddonResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = Addon::class;

    protected static ?string $navigationIcon = 'heroicon-o-plus-circle';

    protected static ?string $navigationGroup = 'Extras';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Add-ons';

    protected static ?string $modelLabel = 'add-on';

    protected static ?string $pluralModelLabel = 'add-ons';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(2)->schema([
                TextInput::make('name')
                    ->label('Name')
                    ->required(),
                TextInput::make('price')
                    ->numeric()
                    ->required()
                    ->label('Price')
                    ->prefix('₹'),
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
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Price')
                    ->prefix('₹')
                    ->searchable()
                    ->sortable(),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                static::agencyFilter(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                DeleteAction::make()
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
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
            'index' => Pages\ListAddons::route('/'),
            'create' => Pages\CreateAddon::route('/create'),
            'edit' => Pages\EditAddon::route('/{record}/edit'),
        ];
    }
}
