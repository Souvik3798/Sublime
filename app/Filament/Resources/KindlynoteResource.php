<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KindlynoteResource\Pages;
use App\Filament\Resources\KindlynoteResource\RelationManagers;
use App\Models\Kindlynote;
use Filament\Forms;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class KindlynoteResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = Kindlynote::class;

    protected static ?string $navigationIcon = 'heroicon-o-information-circle';

    protected static ?string $navigationGroup = 'Policies';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Important notes';

    protected static ?string $modelLabel = 'important note';

    protected static ?string $pluralModelLabel = 'important notes';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\Textarea::make('point')
                    ->label('Notes')
                    ->required()
                    ->columnSpanFull()
                    ->rows(5)
                    ->helperText('Write each point on its own line.')
                    ->visibleOn('create'),
                Forms\Components\Textarea::make('point')
                    ->label('Note')
                    ->required()
                    ->visibleOn('edit')
                    ->rows(5),
                Hidden::make('user_id')
                    ->default(auth()->user()?->agencyId())
                    ->required(),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                static::agencyColumn(),
                Tables\Columns\TextColumn::make('point')
                    ->description(fn ($record) => \App\Support\AgencyOrigin::note($record))
                    ->label('Note')
                    ->wrap()
                    ->searchable(),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                static::agencyFilter(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListKindlynotes::route('/'),
            'create' => Pages\CreateKindlynote::route('/create'),
            'edit' => Pages\EditKindlynote::route('/{record}/edit'),
        ];
    }
}
