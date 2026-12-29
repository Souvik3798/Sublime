<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PaymentResource;
use App\Models\CustomPackage;
use App\Models\payment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class BalancesDue extends TableWidget
{
    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Balances due')
            ->description('Part-paid packages, earliest arrival first')
            ->query(PaymentResource::getEloquentQuery()->withBalanceDue()->with(['customers', 'package'])
                ->orderBy(CustomPackage::select('dateofarrival')->whereColumn('custom_packages.id', 'payments.custom_package')))
            ->columns([
                PaymentResource::agencyColumn(),
                TextColumn::make('customers.customer')->label('Customer')->searchable()
                    ->description(fn (payment $record) => $record->package?->name),
                TextColumn::make('package.dateofarrival')->label('Arrives')->date('d M Y'),
                TextColumn::make('balance')
                    ->state(fn (payment $record) => '₹' . number_format($record->total_amount - $record->paid_to_date))
                    ->description(fn (payment $record) => 'of ₹' . number_format($record->total_amount)),
            ])
            ->recordUrl(fn (payment $record) => PaymentResource::getUrl('edit', ['record' => $record]))
            ->paginated([5, 10, 25])->defaultPaginationPageOption(5)
            ->emptyStateHeading('No balances due')
            ->emptyStateDescription('Packages appear here once a part payment is recorded.');
    }
}
