<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TermsandconditionsResource\Pages;
use App\Filament\Resources\TermsandconditionsResource\RelationManagers;
use App\Models\Termsandconditions;
use Filament\Forms;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TermsandconditionsResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = Termsandconditions::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Policies';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Terms and conditions';

    protected static ?string $modelLabel = 'term';

    protected static ?string $pluralModelLabel = 'terms and conditions';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(1)->schema([
                Forms\Components\Textarea::make('point')
                    ->label('Terms')
                    ->required()
                    ->columns(1)
                    ->rows(5)
                    ->helperText('Write each point on its own line.')
                    ->visibleOn('create'),
                Forms\Components\Textarea::make('point')
                    ->label('Term')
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
                    ->label('Term')
                    ->wrap()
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
            'index' => Pages\ListTermsandconditions::route('/'),
            'create' => Pages\CreateTermsandconditions::route('/create'),
            'edit' => Pages\EditTermsandconditions::route('/{record}/edit'),
        ];
    }
}
