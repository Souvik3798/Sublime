<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CustomPackageResource;
use App\Models\Customers;
use App\Models\CustomPackage;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingArrivals extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Upcoming arrivals')
            ->query(CustomPackageResource::getEloquentQuery()->with('customers')->whereNull('lost_at')
                ->whereHas('customers', fn ($query) => $query->whereDate('dateofarrival', '>=', today('Asia/Kolkata')))
                ->orderBy(Customers::select('dateofarrival')->whereColumn('customers.id', 'custom_packages.customers_id')))
            ->columns([
                CustomPackageResource::agencyColumn(),
                TextColumn::make('customers.dateofarrival')->label('Arrives')->date('D, d M Y'),
                TextColumn::make('customers.customer')->label('Customer')->searchable(),
                TextColumn::make('customers.number')->label('Contact')->prefix('+91-'),
                TextColumn::make('name')->label('Custom package'),
                TextColumn::make('nights')->suffix(' nights'),
                TextColumn::make('voucher')->label('Booking')->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Confirmed' : 'Not confirmed')
                    ->color(fn ($state) => $state ? 'success' : 'warning'),
            ])
            ->recordUrl(fn (CustomPackage $record) => CustomPackageResource::getUrl('edit', ['record' => $record]))
            ->paginated([5, 10, 25])->defaultPaginationPageOption(5)
            ->emptyStateHeading('No upcoming arrivals');
    }
}
