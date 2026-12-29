<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RefundResource\Pages;
use App\Filament\Resources\RefundResource\RelationManagers;
use App\Models\Refund;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;

class RefundResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = Refund::class;

    protected static ?string $navigationIcon = 'heroicon-o-receipt-refund';

    protected static ?string $navigationGroup = 'Policies';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Refund policy';

    protected static ?string $modelLabel = 'refund policy point';

    protected static ?string $pluralModelLabel = 'refund policy';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(1)->schema([
                Forms\Components\Textarea::make('point')
                    ->label('Policy points')
                    ->required()
                    ->columns(1)
                    ->rows(5)
                    ->helperText('Write each point on its own line.')
                    ->visibleOn('create'),
                Forms\Components\Textarea::make('point')
                    ->label('Policy point')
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
                    ->label('Policy point')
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
            'index' => Pages\ListRefunds::route('/'),
            'create' => Pages\CreateRefund::route('/create'),
            'edit' => Pages\EditRefund::route('/{record}/edit'),
        ];
    }
}
