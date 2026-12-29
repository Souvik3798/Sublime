<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages;
use App\Filament\Resources\PaymentResource\RelationManagers;
use App\Models\CustomPackage;
use App\Models\HotelCategory;
use App\Models\payment;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use App\Models\Customers;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class PaymentResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-rupee';

    protected static ?string $navigationGroup = 'Bookings';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Payments';

    protected static ?string $modelLabel = 'payment';

    protected static ?string $pluralModelLabel = 'payments';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(3)->schema([
                Select::make('customers_id')
                    ->relationship('customers', 'customer', fn ($query) => static::own($query))
                    ->live()
                    ->afterStateUpdated(function ($state, Set $set) {
                        $set('custom_package', null);
                        $set('hotel_type', null);
                        // A payment belongs to its customer's agency, also when an admin adds it.
                        if (static::seesAllAgencies() && $state) {
                            $set('user_id', Customers::find($state)?->user_id);
                        }
                    })
                    ->searchable()
                    ->required(),
                Select::make('custom_package')
                    ->options(function (callable $get) {
                        $package = static::own(CustomPackage::query())->where('customers_id', $get('customers_id'))->get();
                        if (!$package) {
                            return;
                        }
                        // The same customer can take the same package twice, so the dates tell them apart.
                        return $package->mapWithKeys(fn (CustomPackage $package) => [$package->id => $package->name
                            . ($package->dateofarrival ? ', ' . $package->dateofarrival->format('d M Y') : '')]);
                    })
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('hotel_type', null))
                    ->required(),
                Select::make('hotel_type')
                    ->options(function (callable $get) {
                        $package = CustomPackage::find($get('custom_package'));

                        return HotelCategory::whereIn('id', collect($package?->rooms)->pluck('hotel_type'))
                            ->pluck('category', 'id');
                    })
                    // Packages without rooms have no hotel type, and the column is not nullable.
                    ->required(fn (callable $get) => filled(CustomPackage::find($get('custom_package'))?->rooms))
                    ->dehydrateStateUsing(fn ($state) => $state ?? '')
                    ->live(),
                TextInput::make('total_amount')
                    ->label('Package total')
                    ->prefix('₹')
                    ->numeric()
                    ->required(),
                TextInput::make('amount_paid')
                    ->prefix('₹')
                    ->numeric()
                    ->required(),
                Textarea::make('bank')
                    ->maxLength(255)
                    ->label('Transaction details')
                    ->required(),
                DatePicker::make('payment_date')
                    ->required(),
                Textarea::make('reference')
                    ->maxLength(255)
                    ->label('Reference (optional)'),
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
                TextColumn::make('customers.customer')
                    ->label('Customer')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('package.name')
                    ->label('Custom package'),
                TextColumn::make('total_amount')
                    ->label('Package total')
                    ->prefix('₹')
                    ->numeric()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('amount_paid')
                    ->label('Received')
                    ->prefix('₹')
                    ->numeric()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('payment_date')
                    ->label('Paid on')
                    ->date('d M Y')
                    ->sortable()
                    ->searchable(),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                static::agencyFilter(),
            ])
            ->actions([
                ActionGroup::make([
                    Action::make('View Doc')
                        ->label('Open voucher')
                        ->icon('heroicon-o-eye')
                        ->url(fn(payment $record) => route('voucher.pdf.voucher', $record))
                        ->openUrlInNewTab()
                        ->color('info'),
                    Tables\Actions\EditAction::make(),
                    DeleteAction::make(),
                    Action::make('Download Pdf')
                        ->label('Download PDF')
                        ->icon('heroicon-o-arrow-down-on-square-stack')
                        ->url(fn(payment $record) => route('voucher.pdf.download', $record))
                        ->openUrlInNewTab(),
                ])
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
            'index' => Pages\ListPayments::route('/'),
            'create' => Pages\CreatePayment::route('/create'),
            'edit' => Pages\EditPayment::route('/{record}/edit'),
        ];
    }
}
