<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Filament\Resources\CustomerResource\RelationManagers;
use App\Models\Customers;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class CustomerResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = Customers::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Bookings';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Customers';

    protected static ?string $modelLabel = 'customer';

    protected static ?string $pluralModelLabel = 'customers';

    protected static ?string $recordTitleAttribute = 'customer';

    public static function getGloballySearchableAttributes(): array
    {
        return ['customer', 'number', 'cid'];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(2)->schema([
                TextInput::make('cid')
                    ->label('Customer ID')
                    ->disabled()
                    ->dehydrated()
                    ->default(Str::random(10)),
                TextInput::make('customer')
                    ->label('Full name')
                    ->required(),
                TextInput::make('number')
                    ->label('Mobile number')
                    ->prefix('+91')
                    ->required(),
                TextInput::make('adults')
                    ->label('Adults')
                    ->required()
                    ->numeric()
                    ->minValue(1),
                TextInput::make('childgreaterthan5')
                    ->label('Children (5–12 years)')
                    ->required()
                    ->default(0)
                    ->numeric(),
                TextInput::make('childlessthan5')
                    ->label('Children (2–5 years)')
                    ->required()
                    ->default(0)
                    ->numeric(),
                DatePicker::make('dateofarrival')
                    ->label('Arrival date')
                    ->required(),
                DatePicker::make('dateofdeparture')
                    ->label('Departure date')
                    ->required()
                    ->afterOrEqual('dateofarrival'),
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
                TextColumn::make('cid')
                    ->searchable()
                    ->sortable()
                    ->label('Customer ID'),
                TextColumn::make('customer')
                    ->searchable()
                    ->sortable()
                    ->label('Customer'),
                TextColumn::make('number')
                    ->searchable()
                    ->sortable()
                    ->prefix('+91')
                    ->label('Mobile number'),
                TextColumn::make('dateofarrival')
                    ->searchable()
                    ->sortable()
                    ->date()
                    ->label('Arrival date'),
                TextColumn::make('dateofdeparture')
                    ->searchable()
                    ->date()
                    ->sortable()
                    ->label('Departure date')


            ])->defaultSort('updated_at', 'desc')
            ->filters([
                static::agencyFilter(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                ViewAction::make()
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
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
