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

    protected static ?string $navigationIcon = 'heroicon-s-currency-rupee';

    protected static ?string $navigationGroup = 'Packages';

    protected static ?int $navigationSort = 13;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('customers_id')
                    ->relationship('customers', 'customer', fn ($query) => $query->where('user_id', auth()->id()))
                    ->live()
                    ->searchable()
                    ->required(),
                Select::make('custom_package')
                    ->options(function (callable $get) {
                        $package = CustomPackage::where('user_id', auth()->id())->where('customers_id', $get('customers_id'))->get();
                        if (!$package) {
                            return;
                        }
                        return $package->pluck('name', 'id');
                    })
                    ->live()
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
                    ->label('Total Amount')
                    ->prefix('₹')
                    ->numeric()
                    ->required(),
                TextInput::make('amount_paid')
                    ->prefix('₹')
                    ->numeric()
                    ->required(),
                Textarea::make('bank')
                    ->label('Transaction details')
                    ->required(),
                DatePicker::make('payment_date')
                    ->required(),
                Textarea::make('reference')
                    ->label('Refence (If Any)'),
                Hidden::make('user_id')
                    ->default(auth()->id())

            ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('customers.customer')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('total_amount')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('amount_paid')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('payment_date')
                    ->since()
                    ->sortable()
                    ->searchable(),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                //
            ])
            ->actions([
                ActionGroup::make([
                    Action::make('View Doc')
                        ->icon('heroicon-o-eye')
                        ->url(fn(payment $record) => route('voucher.pdf.voucher', $record))
                        ->openUrlInNewTab()
                        ->color('info'),
                    Tables\Actions\EditAction::make(),
                    DeleteAction::make(),
                    Action::make('Download Pdf')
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
            ])
            ->modifyQueryUsing(function ($query) {
                return $query->where('user_id', auth()->id());
            });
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
