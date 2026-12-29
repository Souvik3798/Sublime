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
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class CustomerResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    public const DELETE_WARNING = 'This also deletes all their custom packages and quotations. It cannot be undone.';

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
                    ->required()
                    ->rule(fn (Get $get, ?Model $record) => function ($attribute, $value, $fail) use ($get, $record) {
                        $saved = Customers::where('user_id', $record?->user_id ?? auth()->user()?->agencyId())->where('customer', trim((string) $get('customer')))
                            ->whereKeyNot($record instanceof Customers ? $record->id : null)->get();
                        if ($saved->contains(fn (Customers $customer) => $customer->hasNumber((string) $value))) {
                            $fail('This customer is already saved. Choose them from the list and add the new trip in a custom package.');
                        }
                    }),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255),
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
                TextColumn::make('email')
                    ->searchable()
                    ->placeholder('Not added'),
                TextColumn::make('custompackage_count')
                    ->counts('custompackage')
                    ->sortable()
                    ->label('Packages'),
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
                    Tables\Actions\DeleteBulkAction::make()
                        ->modalDescription(self::DELETE_WARNING),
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
