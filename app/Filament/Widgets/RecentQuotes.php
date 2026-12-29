<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CustomPackageResource;
use App\Models\CustomPackage;
use App\Support\PackagePrice;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentQuotes extends TableWidget
{
    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent quotes')
            ->query(CustomPackageResource::getEloquentQuery()->with('customers')->latest())
            ->headerActions([
                Action::make('New custom package')->url(CustomPackageResource::getUrl('create'))
                    ->visible(fn () => CustomPackageResource::canCreate()),
            ])
            ->columns([
                CustomPackageResource::agencyColumn(),
                TextColumn::make('customers.customer')->label('Customer')->searchable()
                    ->description(fn (CustomPackage $record) => $record->name),
                TextColumn::make('total')
                    ->state(fn (CustomPackage $record) => '₹' . number_format(
                        PackagePrice::calculate($record->attributesToArray(), $record->customers)['total']
                    )),
                TextColumn::make('created_at')->label('Created')->since(),
                TextColumn::make('booking')->badge()
                    ->state(fn (CustomPackage $record) => $record->bookingStatus())
                    ->color(fn ($state) => ['Confirmed' => 'success', 'Accepted by customer' => 'info', 'Lost' => 'gray'][$state] ?? 'warning'),
                TextColumn::make('viewed_at')->label('Opened by customer')->since()->placeholder('Not yet'),
            ])
            ->recordUrl(fn (CustomPackage $record) => CustomPackageResource::getUrl('edit', ['record' => $record]))
            ->paginated([5, 10, 25])->defaultPaginationPageOption(5)
            ->emptyStateHeading('No custom packages yet');
    }
}
